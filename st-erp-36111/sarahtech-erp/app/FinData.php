<?php
namespace App;

use Illuminate\Database\Connection;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class FinData
{
    public const TRANSFERS=['operating'=>'التدفقات التشغيلية','investing'=>'التدفقات الاستثمارية','financing'=>'التدفقات التمويلية'];
    public const ELIM=self::TRANSFERS+['interAR'=>'مستحق من المجموعة','interAP'=>'مستحق للمجموعة','investments'=>'الاستثمارات طويلة الأجل','interest'=>'تكلفة التمويل','invest'=>'إيراد الاستثمار']+['sales'=>'المبيعات','other'=>'الإيرادات الأخرى','cost'=>'تكلفة المبيعات','expense'=>'المصروفات','inv'=>'المخزون','ar'=>'المدينون','ap'=>'الدائنون','fixed'=>'الأصول الثابتة','depr'=>'مصروف الإهلاك','accum'=>'مجمع الإهلاك','capital'=>'حقوق الملكية'];
    public const KINDS=['allocation'=>'تخصيص سند','loss'=>'تقدير خسائر الائتمان','adjust'=>'قيد تسوية','note'=>'إيضاح مالي','nrv'=>'صافي قيمة المخزون','scope'=>'نطاق التجميع','rate'=>'سعر صرف','stock'=>'تكلفة إدخال','asset'=>'أصل ثابت','elim'=>'استبعاد تجميع','class'=>'تصنيف تدفق'];
    public const FLOWS=['operating'=>'التشغيل','investing'=>'الاستثمار','financing'=>'التمويل','initial'=>'رصيد افتتاحي'];

    public static function require(bool $pass,string $message):void{
        if(!$pass)throw ValidationException::withMessages(['finance'=>$message]);
    }
    public static function exists(Connection $db):bool{
        return $db->table('sqlite_master')->where(['type'=>'table','name'=>'fin_inputs'])->exists();
    }
    public static function data(Connection $db):array{
        $items=[];
        if(self::exists($db)){
            foreach($db->table('fin_inputs')->orderBy('id')->cursor() as $row){
                $items[$row->kind][$row->ref]=json_decode($row->payload,true,512,JSON_THROW_ON_ERROR)+['id'=>$row->id,'actor'=>$row->actor];
            }
        }
        foreach($items['asset']??[] as $key=>$a)if(!empty($a['cancelled']))unset($items['asset'][$key]);
        return $items;
    }
    public static function revision(Connection $db,string $slug):string{
        return hash('sha256',$slug.':'.(self::exists($db)?(int)$db->table('fin_inputs')->max('id'):0));
    }
    public static function install(Connection $db):void{
        if(self::exists($db))return;
        $dir=Branches::backup();
        $manifest=json_decode(file_get_contents($dir.'/manifest.json'),true,512,JSON_THROW_ON_ERROR);
        foreach($manifest as $file=>$digest)self::require(hash_file('sha256',"$dir/$file.sqlite")===$digest,'تعذر التحقق من النسخ الاحتياطية.');
        $db->statement('CREATE TABLE IF NOT EXISTS fin_inputs(id INTEGER PRIMARY KEY, kind TEXT NOT NULL, ref TEXT NOT NULL, payload TEXT NOT NULL, actor TEXT NOT NULL, created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP)');
    }
    public static function save(Request $r,Connection $db,object $branch,object $user,string $base){
        $kind=$r->input('kind');
        $group=$kind==='elim';
        if($group){abort_unless($user->owner,403);$db=DB::connection();}
        $slug=$group?'master':$branch->slug;
        $v=$r->validate(['kind'=>'required|in:rate,stock,asset,elim,class','book'=>'required|string','rev'=>'required|string|size:64',
            'date'=>'nullable|date_format:Y-m-d|before_or_equal:today','memo'=>'required|string|max:150',
            'doc'=>'nullable|integer|min:1','line'=>'nullable|integer|min:1','amount'=>'nullable|string|max:24',
            'rate'=>'nullable|string|regex:/^[0-9]{1,9}(\.[0-9]{1,8})?$/D',
            'name'=>'nullable|string|max:80','code'=>'nullable|string|regex:/^[a-zA-Z0-9_-]{1,30}$/D',
            'months'=>'nullable|integer|min:1|max:1200','residual'=>'nullable|string|max:20',
            'debit'=>'nullable|string','credit'=>'nullable|string','src'=>'nullable|string','dst'=>'nullable|string','category'=>'nullable|string']);
        self::require($v['book']===$slug && $v['rev']===self::revision($db,$slug),'تغيّر الفرع أو المدخلات. حدّث الصفحة.');
        $payload=['memo'=>$v['memo']];
        $date=$v['date']??null;
        $ref='';
        if($kind==='rate'){
            self::require($date && !empty($v['rate']) && preg_match('/[1-9]/',$v['rate']) && $branch->currency!=='USD','أدخل سعرًا موجبًا وتاريخ السعر.');
            $ref=$date;$payload['rate']=$v['rate'];
        }elseif($kind==='stock'){
            $line=$db->table('lines as l')->join('documents as d','d.id','=','l.doc')->where('l.id',$v['line']??0)->where('d.type','stock')->select('l.id','d.date')->first();
            self::require((bool)$line,'اختر بند إدخال مخزني.');
            $ref=(string)$line->id;$date=$line->date;
            $payload['unit']=Ledger::cents($v['amount']??null);
            self::require($payload['unit']>0,'أدخل تكلفة وحدة موجبة.');
        }elseif($kind==='class'){
            $doc=$db->table('documents')->find($v['doc']??0);
            self::require($doc && in_array($doc->type,['expense','income','payment','receipt','deposit','sale','rep','purchase','send','receive','manual'],true) &&
                isset(self::FLOWS[$v['category']??'']) && ($doc->type==='deposit'||$v['category']!=='initial') &&
                $db->table('entries')->where('doc',$doc->id)->where(fn($q)=>$q->where('account','cash')->orWhere('account','like','cash:%'))->sum('amount')!=0,'راجع نوع التدفق ورقم المستند النقدي.');
            $ref=(string)$doc->id;$date=$doc->date;$payload['category']=$v['category'];
        }elseif($kind==='asset' && $r->boolean('cancel')){
            $ref=strtoupper($v['code']??'');
            $prev=self::data($db)['asset'][$ref]??null;
            self::require((bool)$prev,'المرجع غير مسجّل.');
            $date=$prev['date'];
            $payload+=['name'=>'إلغاء ربط · '.$prev['name'],'cancelled'=>true];
        }elseif($kind==='asset'){
            self::require($date && isset($v['code'],$v['name'],$v['months']),'أكمل بيانات الأصل.');
            $ref=strtoupper($v['code']); $doc=(int)($v['doc']??0);
            $cost=$doc?0:Ledger::cents($v['amount']??null);
            $residual=Ledger::cents($v['residual']??'0');
            if($doc){
                $row=$db->table('documents')->find($doc);
                self::require($row && ($row->type==='expense' || ($row->type==='payment' &&
                    $db->table('entries')->where('doc',$doc)->whereIn('account',['cc:120101','cc:120102','cc:120103','cc:120104','cc:120105'])
                       ->where('amount',$row->total)->where('amount','>',0)->exists())) && $row->date<=$date && !$db->table('documents')->where('original',$doc)->exists(),'اختر مصروفًا أو إذن صرف لشراء أصل غير معكوس يسبق التشغيل أو يوافقه.');
                if($row->currency===$branch->currency)self::require($residual<=$row->total,'تتجاوز الخردة تكلفة الأصل.');
                self::require(empty($v['amount']),'تُحسب التكلفة من مستند المصروف. اترك مبلغ الأصل الافتتاحي فارغًا.');
                foreach(self::data($db)['asset']??[] as $code=>$a)self::require((string)$code===$ref || $a['doc']!==$doc,'سبق ربط المستند بأصل آخر.');
            }else self::require($cost>0 && $residual<=$cost,'راجع تكلفة الأصل وقيمة الخردة.');
            $payload+=compact('cost','residual','doc')+['name'=>$v['name'],'months'=>(int)$v['months']];
        }else{
            $amount=Ledger::cents($v['amount']??null);
            self::require($date && $amount>0 && isset(self::ELIM[$v['debit']??''],self::ELIM[$v['credit']??'']) && $v['debit']!==$v['credit'] && isset($v['code'],$v['src'],$v['dst'])
                && $v['src']!==$v['dst'] && DB::table('branches')->whereIn('slug',[$v['src'],$v['dst']])->count()===2,'راجع تاريخ الاستبعاد ومرجعه وطرفيه وحسابيه.');
            self::require(isset(self::TRANSFERS[$v['debit']])===isset(self::TRANSFERS[$v['credit']]),'تسوية التدفقات تتطلب اختيار فئتين من التدفقات.');
            $ref=strtoupper($v['code']);
            $payload+=array_intersect_key($v,array_flip(['src','dst','debit','credit']))+compact('amount');
        }
        $payload['date']=$date;
        $old=self::data($db)[$kind][$ref]??null;
        self::require(!$old || in_array($kind,['rate','class','stock'],true) || $r->boolean('replace'),'المرجع مستخدم. لتصحيحه حدّد تأكيد الاستبدال.');
        $supplement=!$group && $branch->closed && $date<=$branch->closed && $kind==='rate' && !$old && $user->owner && $r->boolean('supplement');
        if($supplement){
            $payload['supplement']=true;
            $payload['memo']='استكمال سعر مفقود · '.$payload['memo'];
        }
        if(!$group && $branch->closed && !$supplement){
            if(!empty($old['doc']))self::require($db->table('documents')->where('id',$old['doc'])->value('date')>$branch->closed,'المستند مرتبط بفترة مقفلة.');
            self::require($date>$branch->closed && (!$old||$old['date']>$branch->closed) && (empty($row)||$row->date>$branch->closed),'لا يمكن تعديل فترة مقفلة.');
        }
        self::install($db);
        $db->transaction(function()use($db,$v,$slug,$user,$kind,$ref,$payload,$group){
            self::require(self::revision($db,$slug)===$v['rev'],'تغيّرت المدخلات. حدّث الصفحة.');
            $actor=$user->login;
            $db->table('fin_inputs')->insert(compact('kind','ref','actor')+['payload'=>json_encode($payload,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE)]);
            $db->table($group?'admin_log':'history')->insert(compact('actor')+['event'=>self::KINDS[$kind],'details'=>$ref.' · '.$payload['memo']]);
        });
        return redirect($base.'/'.($group?'consolidated':($kind==='asset'?'assets':'finsetup')))->with('ok','حُفظ المدخل للتقارير فقط. بقيت القيود الأصلية كما هي.');
    }
}

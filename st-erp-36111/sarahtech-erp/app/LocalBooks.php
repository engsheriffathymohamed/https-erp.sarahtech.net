<?php
namespace App;

use Illuminate\Database\Connection;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

final class LocalBooks
{
    public const ALLOCATABLE=['send','receive','manual','sale','rep','purchase','income','expense','discount','receipt','payment','cash_transfer','opening','deposit'];
    public static function check(bool $valid,string $message):void {
        if(!$valid) throw ValidationException::withMessages(['accounting'=>$message]);
    }
    public static function ready(Connection $db):bool {
        $n=$db->table('sqlite_master')->where('type','table')->whereIn('name',['work_centers','entry_allocations'])->count();
        if($n!==0 && $n!==2)throw new \RuntimeException('Incomplete local accounts schema.');
        return $n===2;
    }

    // Only a deliberate local setup action (never a report or a normal login) runs DDL.
    public static function prepare(Connection $db,string $slug):void {
        if(self::ready($db))return;
        Hosted::verify($slug);
        $root=Branches::root();
        if($db->getDatabaseName()!==$root."/$slug.sqlite" || is_link("$root/pre-local"))throw new \RuntimeException('Unexpected branch location');
        $dir="$root/pre-local/".$slug.'-'.gmdate('YmdHis').'-'.bin2hex(random_bytes(5));
        if(!mkdir($dir,0700,true))throw new \RuntimeException('Snapshot not available');
        $path="$dir/$slug.sqlite";
        $db->statement('VACUUM INTO ?',[$path]);
        $copy=new \PDO('sqlite:'.$path,null,null,[\PDO::SQLITE_ATTR_OPEN_FLAGS=>\PDO::SQLITE_OPEN_READONLY]);
        if($copy->query('PRAGMA integrity_check')->fetchColumn()!=='ok' || $copy->query('PRAGMA foreign_key_check')->fetch()
            || $copy->query('SELECT tag FROM erp_identity')->fetchColumn()!==$db->table('erp_identity')->value('tag'))
            throw new \RuntimeException('Branch snapshot failed verification');
        $digest=hash_file('sha256',$path);
        if(!$digest || file_put_contents($dir.'/sha256.txt',$digest)!==64)throw new \RuntimeException('Cannot save snapshot digest');
        $db->transaction(function()use($db){
            if(self::ready($db))return;
            $db->statement('CREATE TABLE work_centers(code TEXT PRIMARY KEY, name TEXT NOT NULL UNIQUE COLLATE NOCASE, active INTEGER NOT NULL CHECK(active IN (0,1)))');
            $db->statement('CREATE TABLE entry_allocations(entry_id INTEGER NOT NULL REFERENCES entries(id), center TEXT NOT NULL REFERENCES work_centers(code), bp INTEGER NOT NULL CHECK(bp BETWEEN 1 AND 10000), amount INTEGER NOT NULL, PRIMARY KEY(entry_id,center))');
            $db->statement('CREATE INDEX allocation_center ON entry_allocations(center,entry_id)');
        });
    }
    private static function category(string $code):?string {
        return match(substr($code,0,2)){
            '41'=>'sales','42'=>'income','43','44'=>'discount','51'=>'purchases',
            default=>str_starts_with($code,'5')?'expense':null
        };
    }

    // Both displays use the same allocated journal lines and the same signed classification.
    public static function summary(Connection $db,string $currency,string $from,string $to,CenterSystem $flow):array {
        $empty=['sales'=>0,'discount'=>0,'income'=>0,'purchases'=>0,'expense'=>0];
        $rows=['unassigned'=>$empty];
        $centers=self::centers($db);
        foreach($centers as $code=>$c)$rows[$code]=$empty;
        $centerUsd=$rows+['total'=>$empty];
        $query=$db->table('entries as e')->join('documents as d','d.id','=','e.doc')
            ->where('d.currency',$currency)->whereBetween('d.date',[$from,$to]);
        if(self::ready($db)){
            $query->leftJoin('entry_allocations as a','a.entry_id','=','e.id')
                ->selectRaw('a.center as cc,e.doc,e.account,coalesce(a.amount,e.amount) as amount');
        }else $query->selectRaw('NULL as cc,e.doc,e.account,e.amount');
        $totals=$empty;
        foreach($query->cursor() as $line){
            if($line->account==='party')continue;
            $key=self::category($flow->chart->code($line->account));
            if($key===null)continue;
            $id=$line->cc??'unassigned';
            $amount=(int)$line->amount*(in_array($key,['sales','income'],true)?-1:1);
            $rows[$id][$key]+=$amount;
            $totals[$key]+=$amount;
            $usd=$flow->inDollars($line->doc,$amount,$currency);
            foreach([$id,'total'] as $bucket){
                if($usd===null)$centerUsd[$bucket][$key]=null;
                elseif($centerUsd[$bucket][$key]!==null)$centerUsd[$bucket][$key]+=$usd;
            }
        }
        return compact('centers','rows','totals','centerUsd');
    }

    public static function centers(Connection $db):array {
        if(!self::ready($db))return [];
        return $db->table('work_centers')->orderBy('code')->get()->keyBy('code')->all();
    }
    public static function revision(array $rows,string $slug):string{
        return hash('sha256',$slug.json_encode($rows,JSON_THROW_ON_ERROR));
    }
    public static function changeCenter(Request $r,Connection $db,string $slug,object $user,string $base){
        $v=$r->validate(['code'=>'required|string|regex:/^[1-9][0-9]{0,8}$/D','name'=>'required|string|max:80','active'=>'required|in:0,1','mode'=>'required|in:add,edit','rev'=>'required|string|size:64'],
            ['code.regex'=>'استخدم من رقم إلى تسعة أرقام إنجليزية دون صفر بادئ.','name.required'=>'أدخل اسم المركز.']);
        self::check(!preg_match('/[\p{Cc}\p{Cf}]|^[=+@-]/u',$v['name']),'أدخل اسمًا صالحًا.');
        $validate=function()use($v,$db,$slug){
            $items=self::centers($db);
            self::check(self::revision($items,$slug)===$v['rev'],'تغيّر الدليل. أعد تحميل مراكز المنشأة.');
            $old=$items[$v['code']]??null;
            self::check($v['mode']==='add'?!$old && $v['active']==='1':!!$old,'رقم المركز غير متاح.');
            foreach($items as $item)if($item->code!==$v['code'])self::check(mb_strtolower($item->name)!==mb_strtolower($v['name']),'الاسم مستخدم في هذه المنشأة.');
            return $old;
        };
        $validate();
        self::prepare($db,$slug);
        $db->transaction(function()use($db,$validate,$v,$user){
            $old=$validate();
            $data=['name'=>$v['name'],'active'=>(int)$v['active']];
            if($old)$db->table('work_centers')->where('code',$v['code'])->update($data);
            else $db->table('work_centers')->insert($data+['code'=>$v['code']]);
            $db->table('history')->insert(['actor'=>$user->login,'event'=>'مراكز التكلفة','details'=>$v['code'].' · '.($old?$old->name.' ← ':'إضافة ').$v['name'].($v['active']?' · نشط':' · موقوف')]);
        });
        return redirect($base.'/centers')->with('ok','حُفظ المركز في هذه المنشأة فقط.');
    }

    public static function split(Connection $db,int $doc):array {
        if(!self::ready($db))return [];
        return $db->table('entry_allocations as a')->join('entries as e','e.id','=','a.entry_id')
            ->where('e.doc',$doc)->distinct()->orderBy('a.center')->pluck('a.bp','a.center')->all();
    }
    public static function distribute(Connection $db,string $type,array $data,?int $original,array $lines,int $doc,string $slug):void {
        $input=$data['split']??[];
        self::check(is_array($input) && count($input)<=200,'راجع توزيع المراكز.');
        $parts=[];
        foreach($input as $code=>$value){
            if($value===null || $value==='')continue;
            self::check(is_string($value) && preg_match('/^[0-9]{1,3}(\.[0-9]{1,2})?$/D',$value)===1,'أدخل النسبة بمنزلتين عشريتين كحد أقصى.');
            $bp=Ledger::cents($value);
            if($bp>0)$parts[$code]=$bp;
        }
        if(in_array($type,['return','void'],true)){
            self::check(!$parts,'عكس المستند يرث توزيع الأصل تلقائيًا.');
            $parts=self::split($db,$original);
        }elseif($parts){
            self::check(in_array($type,self::ALLOCATABLE,true) && ($data['split_branch']??null)===$slug,'التوزيع غير متاح لهذه الحركة أو المنشأة.');
            $centers=self::centers($db);
            foreach($parts as $code=>$bp)self::check(!empty($centers[$code]->active),'اختر مركزًا نشطًا من هذه المنشأة.');
        }
        if(!$parts)return;
        self::check($lines && array_sum($parts)===10000,'يجب أن يساوي مجموع نسب التوزيع 100٪ بالضبط.');
        ksort($parts,SORT_STRING);
        $net=array_fill_keys(array_keys($parts),0);
        foreach($lines as $id=>$amount){
            // Integer basis points. Pair each debit and credit with identical tie-breaking.
            $left=abs($amount); $amounts=$remainders=[];
            foreach($parts as $key=>$weight){
                $product=abs($amount)*$weight;
                $amounts[$key]=intdiv($product,10000);
                $remainders[$key]=$product%10000;
                $left-=$amounts[$key];
            }
            arsort($remainders,SORT_NUMERIC);
            foreach($remainders as $key=>$rest){
                if(!$left)break;
                ++$amounts[$key];--$left;
            }
            $batch=[];
            foreach($parts as $code=>$weight){
                $share=$amounts[$code]*($amount<0?-1:1);
                $net[$code]+=$share;
                $batch[]=['entry_id'=>$id,'center'=>(string)$code,'bp'=>$weight,'amount'=>$share];
            }
            foreach(array_chunk($batch,100) as $chunk)$db->table('entry_allocations')->insert($chunk);
        }
        foreach($net as $n)self::check($n===0,'لم يتوازن توزيع المستند على المراكز.');
    }
    public static function entries(Connection $db,string $center){
        if($center==='')return $db->table('entries as e');
        $ready=self::ready($db);
        if($center==='unassigned'){
            $q=$db->table('entries as e');
            if($ready)$q->whereNotExists(fn($q)=>$q->selectRaw('1')->from('entry_allocations as a')->whereColumn('a.entry_id','e.id'));
            return $q;
        }
        $visible=self::centers($db);
        $group=str_starts_with($center,'g')?((new Organization)->local($db,$visible)[$center]??null):null;
        self::check($ready && ($group||isset($visible[$center])),'مركز التكلفة غير موجود في المنشأة.');
        $rows=$db->table('entries as z')->join('entry_allocations as a','a.entry_id','=','z.id')->whereIn('a.center',$group?$group->ids:[$center])->where('a.amount','<>',0)
            ->select(['z.id','z.doc','z.account','z.entity'])->selectRaw('SUM(a.amount) AS amount')->groupBy('z.id','z.doc','z.account','z.entity');
        return $db->query()->fromSub($rows,'e');
    }
}

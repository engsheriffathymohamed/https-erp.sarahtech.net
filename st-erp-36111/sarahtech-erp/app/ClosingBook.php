<?php
namespace App;

use Illuminate\Database\Connection;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

// A separate non-cash reporting ledger. Sub-ledger balances can only be changed at source.
final class ClosingBook
{
    public const STATUS=['parent'=>'الشركة الأم','unit'=>'فرع تابع مباشرة','controlled'=>'شركة تابعة تحت السيطرة','associate'=>'شركة زميلة أو مشروع مشترك','outside'=>'خارج نطاق السيطرة'];
    public static function scope(Request $r,object $user,string $base){
        abort_unless($user->owner,403);
        $db=DB::connection();
        $v=$r->validate(['rev'=>'required|string|size:64','book'=>'required|in:master','entity'=>'required|string|max:40',
            'date'=>'required|date_format:Y-m-d|before_or_equal:today','status'=>'required|in:parent,unit,controlled,associate,outside',
            'share'=>'nullable|string|max:6','memo'=>'required|string|max:500']);
        $entity=$v['entity'];$date=$v['date'];$status=$v['status'];
        FinData::require(DB::table('branches')->where('slug',$entity)->exists(),'اختر منشأة مسجلة.');
        $share=null;
        if(in_array($status,['parent','unit'],true)){
            FinData::require(!isset($v['share']),'اترك النسبة فارغة للشركة الأم وفروعها المباشرة.');
        }else{
            $share=Ledger::cents($v['share']??null);
            FinData::require($share<=10000,'أقصى نسبة ملكية 100٪.');
        }
        $ref=$entity.'/'.$date;
        FinData::require(FinData::revision($db,'master')===$v['rev'],'أعد تحميل نطاق التجميع.');
        FinData::require(!isset(FinData::data($db)['scope'][$ref]) || $r->boolean('replace'),'أكد تصحيح التصنيف في التاريخ نفسه.');
        FinData::install($db);
        $db->transaction(function()use($db,$v,$entity,$share,$date,$status,$user,$ref){
            FinData::require(FinData::revision($db,'master')===$v['rev'],'حدّث الصفحة.');
            $actor=$user->login;$memo=$v['memo'];
            $db->table('fin_inputs')->insert(compact('actor','ref')+['kind'=>'scope','payload'=>json_encode(compact('entity','date','status','share','memo'),JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE)]);
            $db->table('admin_log')->insert(compact('actor')+['event'=>'نطاق التجميع','details'=>$ref.' · '.$memo]);
        });
        return redirect($base.'/consolidated')->with('ok','سُجّل تقييم السيطرة والملكية. راجع النطاق في تاريخ التقرير.');
    }
    public const TOPICS=[
        'basis'=>'أساس الإعداد والاستمرارية والعملة الوظيفية',
        'policies'=>'السياسات المهمة والتقديرات والتغييرات والأخطاء',
        'revenue'=>'العقود وتوقيت انتقال السيطرة والتزامات الأداء',
        'stock'=>'جرد المخزون وصافي القيمة القابلة للتحقق',
        'credit'=>'مخاطر الائتمان وخسائر الائتمان المتوقعة والسيولة',
        'ppe'=>'الأصول والأعمار والقيم المتبقية والانخفاض والإيجارات',
        'tax'=>'الضرائب الجارية والمؤجلة',
        'related'=>'الأطراف ذات العلاقة والأرصدة البينية',
        'events'=>'الالتزامات المحتملة والأحداث اللاحقة وتاريخ الاعتماد',
        'oci'=>'الدخل الشامل الآخر وأثره الضريبي',
        'cash'=>'مكونات النقد وما في حكمه والتمويل غير النقدي',
    ];
    public const MAP=[
        '110203'=>'otherCurrent','110206'=>'otherCurrent','110401'=>'otherCurrent',
        '110402'=>'otherCurrent','110403'=>'otherCurrent','110404'=>'otherCurrent','110405'=>'otherCurrent',
        '110407'=>'otherCurrent','110409'=>'otherCurrent','110501'=>'interAR','110502'=>'interAR','110503'=>'interAR',
        '120110'=>'leaseAsset','120208'=>'leaseAcc','120301'=>'intangible','120401'=>'intangible',
        '120501'=>'investments','120502'=>'investments','120601'=>'longAsset','120602'=>'longAsset','120603'=>'taxAsset',
        '210102'=>'otherDue','210106'=>'otherDue','210201'=>'otherDue','210202'=>'otherDue','210203'=>'taxDue',
        '210204'=>'loans','210205'=>'otherDue','210206'=>'otherDue','210207'=>'otherDue','210208'=>'otherDue',
        '210210'=>'otherDue','210303'=>'loans','210304'=>'leaseDue','210401'=>'interAP','210402'=>'interAP',
        '210403'=>'interAP','210501'=>'deferred','210504'=>'otherDue','2201'=>'longLoans','2202'=>'leaseLong',
        '2203'=>'provisions','2204'=>'deferredTax','2205'=>'provisions','2206'=>'provisions','2207'=>'longLoans',
        '3101'=>'capital','3102'=>'draw','3103'=>'capital','3104'=>'capital','3304'=>'draw','3901'=>'capital',
        '3205'=>'oci','5604'=>'expense','5608'=>'creditLoss','5612'=>'serviceCost',
        '4205'=>'fx','5603'=>'fx','120302'=>'intangible','120303'=>'intangible','120402'=>'intangible','120403'=>'intangible',
        '120503'=>'investments','210104'=>'otherDue','210105'=>'otherDue','210209'=>'otherDue',
        '210302'=>'loans','210502'=>'otherDue','210503'=>'otherDue','110205'=>'otherCurrent','110408'=>'otherCurrent',
        '5901'=>'currentTax','5902'=>'futureTax','4207'=>'invest','4208'=>'invest','5502'=>'interest','5505'=>'interest'
    ];
    public static function bucket(string $code):?string {
        return self::MAP[$code]??match(substr($code,0,2)){
            '41'=>'sales','42'=>'other','43','44'=>'discount','52','53','54','55'=>'expense',default=>null
        };
    }
    public static function accounts():array{
        $choices=[];
        foreach((new Chart)->nodes as $code=>$n){
            if(!$n['active']||$n['group']||!self::bucket((string)$code))continue;
            if(isset(self::MAP[$code])&&!$n['system'])continue;
            $choices[$code]=$n['name'];
        }
        return $choices;
    }
    public static function input(Request $r,Connection $db,object $branch,object $user,string $base){
        abort_unless($user->owner,403);
        $v=$r->validate(['mode'=>'required|in:adjust,nrv,note,reverse,loss','party'=>'nullable|integer|min:1','percent'=>'nullable|string|max:6','book'=>'required|string','rev'=>'required|string|size:64',
            'date'=>'required|date_format:Y-m-d|before_or_equal:today','memo'=>'required|string|max:500',
            'code'=>'nullable|string|regex:/^[A-Za-z0-9_-]{1,30}$/D','source'=>'nullable|string|max:30',
            'lines'=>'nullable|array|max:24','lines.*'=>'array','lines.*.gl'=>'nullable|string|max:10',
            'lines.*.dr'=>'nullable|string|max:15','lines.*.cr'=>'nullable|string|max:15',
            'topic'=>'nullable|string|max:20','body'=>'nullable|string|max:6000',
            'item'=>'nullable|integer|min:1','store'=>'nullable|integer|min:1','unit'=>'nullable|string|max:15']);
        $slug=$branch->slug;$kind=$v['mode'];$date=$v['date'];
        FinData::require($v['book']===$slug && $v['rev']===FinData::revision($db,$slug),'تغيّرت المدخلات أو الفرع. حدّث الصفحة.');
        FinData::require(!$branch->closed||$date>$branch->closed,'هذه الفترة مقفلة.');
        $data=['date'=>$date,'memo'=>$v['memo']];
        $facts=FinData::data($db);
        if($kind==='note'){
            FinData::require(isset(self::TOPICS[$v['topic']??'']) && !empty($v['body']),'اختر موضوع الإيضاح واكتب تفاصيله.');
            $ref=$date.'/'.$v['topic'];$data+=['topic'=>$v['topic'],'body'=>$v['body']];
        }elseif($kind==='loss'){
            $party=(int)($v['party']??0);
            $bp=Ledger::cents($v['percent']??null);
            FinData::require($bp<=10000 && $db->table('entities')->whereIn('kind',['customer','rep'])->where('id',$party)->exists(),'اختر طرفًا ونسبة تتراوح بين صفر و100.');
            $ref="$date/$party";$data+=compact('party','bp');
        }elseif($kind==='nrv'){
            $item=(int)($v['item']??0);$store=(int)($v['store']??0);
            $unit=Ledger::cents($v['unit']??null);
            $qty=$db->table('stock as s')->join('documents as d','d.id','=','s.doc')->where(['s.item'=>$item,'s.store'=>$store])->where('d.date','<=',$date)->sum('s.qty');
            FinData::require($qty>0,'لا يوجد رصيد لهذا الصنف في المخزن في تاريخ التقييم.');
            $ref="$date/$item/$store";$data+=compact('unit','item','store');
        }else{
            $ref=strtoupper($v['code']??'');
            FinData::require($ref!=='' && !isset($facts['adjust'][$ref]),'استخدم مرجعًا جديدًا وفريدًا للقيد.');
            $lines=[];
            if($kind==='reverse'){
                $source=$v['source']??'';
                $orig=$facts['adjust'][$source]??null;
                FinData::require($orig && empty($orig['source']) && $orig['date']<=$date && !in_array($source,array_column($facts['adjust'],'source'),true),'تعذر عكس القيد. راجع المرجع وتاريخ العكس.');
                foreach($orig['lines'] as $gl=>$net)$lines[$gl]=-$net;
                $data['source']=$source;$kind='adjust';
            }else{
                $accounts=self::accounts();
                foreach($v['lines']??[] as $line){
                    $gl=$line['gl']??'';
                    $dr=Ledger::cents($line['dr']??'0');$cr=Ledger::cents($line['cr']??'0');
                    if($gl===''&&!$dr&&!$cr)continue;
                    FinData::require(isset($accounts[$gl]) && !isset($lines[$gl]) && (($dr>0)!==($cr>0)),'اختر حسابًا تفصيليًا مختلفًا لكل سطر ومبلغًا واحدًا مدينًا أو دائنًا.');
                    $lines[$gl]=$dr-$cr;
                }
            }
            FinData::require(count($lines)>=2 && array_sum($lines)===0,'القيد غير متوازن. يجب تساوي المدين والدائن.');
            $data['lines']=$lines;
        }
        FinData::require(!isset($facts[$kind][$ref])||$r->boolean('replace'),'المدخل موجود. أكّد التصحيح للاحتفاظ بالإصدار السابق في السجل.');
        FinData::install($db);
        $db->transaction(function()use($db,$user,$slug,$kind,$ref,$data,$v){
            FinData::require(FinData::revision($db,$slug)===$v['rev'],'أعد تحميل الصفحة قبل الحفظ.');
            $actor=$user->login;
            $db->table('fin_inputs')->insert(compact('actor','kind','ref')+['payload'=>json_encode($data,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE)]);
            $db->table('history')->insert(compact('actor')+['event'=>FinData::KINDS[$kind],'details'=>$ref.' · '.$data['memo']]);
        });
        return redirect($base.'/closing?to='.$date)->with('ok','حُفظ التعديل في سجل التقارير المستقل.');
    }
    // Serialize financial writes with the period cutoff, including the branch settings read.
    public static function locked(string $slug,callable $save){
        abort_unless(preg_match('/^[a-z][a-z0-9_]{1,39}$/D',$slug) && DB::table('branches')->where('slug',$slug)->exists(),403);
        $path=Branches::root().'/period-'.$slug.'.lock';
        if(is_link($path)||!($file=fopen($path,'c')))abort(503);
        try{
            FinData::require(flock($file,LOCK_EX|LOCK_NB),'توجد عملية حفظ أخرى في المنشأة. أعد المحاولة بعد لحظات.');
            return $save();
        }finally{fclose($file);}
    }
}

<?php
namespace App;

final class Statements
{
    public const HEAD=['income_statement'=>'الربح أو الخسارة','comprehensive'=>'الدخل الشامل','position'=>'المركز المالي','equity'=>'التغيرات في حقوق الملكية','cashflows'=>'التدفقات النقدية'];
    public static function make(array $b,array $p,array $f,?Financials $source,array $openingGroup=[]):array{
        $profit=array_sum($p);
        $beforeTax=$profit-$p['currentTax']-$p['futureTax'];
        $beforeFinance=$beforeTax-$p['interest'];
        $services=$p['serviceCost']??0;
        $pl=['المبيعات'=>$p['sales'],'الخصومات'=>$p['discount'],'صافي المبيعات'=>$p['sales']+$p['discount'],
            'تكلفة البضاعة المباعة'=>$p['cost'],'تكلفة الخدمات المقدمة'=>$services,'مجمل الربح'=>$p['sales']+$p['discount']+$p['cost']+$services,
            'الإيرادات الأخرى'=>$p['other'],'المصروفات بعد الرسملة'=>$p['expense'],'مصروف الإهلاك'=>$p['depr'],
            'انخفاض المخزون وعكسه'=>$p['nrv'],'خسائر الائتمان والشطب وعكسهما'=>$p['creditLoss'],'صافي فروق العملات'=>$p['fx'],
            'ربح التشغيل وفق التصنيف الأولي'=>$beforeFinance-$p['invest'],'إيرادات الاستثمار والفوائد'=>$p['invest'],
            'الربح قبل التمويل والضرائب'=>$beforeFinance,'تكلفة التمويل'=>$p['interest'],'الربح قبل ضريبة الدخل'=>$beforeTax,
            'ضريبة الدخل الجارية'=>$p['currentTax'],'الضريبة المؤجلة'=>$p['futureTax'],'صافي نتيجة الفترة'=>$profit];
        $pos=[];$running=0;
        foreach(Financials::ASSETS as $key=>$label){
            $pos[$label]=$b[$key];$running+=$b[$key];
            if($key==='reserve'){
                $pos['صافي المخزون']=$b['inv']+$b['reserve'];
                $current=$running;$pos['إجمالي الأصول المتداولة']=$current;
            }
        }
        $pos['إجمالي الأصول غير المتداولة']=$running-$current;
        $pos['إجمالي الأصول']=$running;
        $liab=0;$total=0;
        foreach(Financials::FUND as $key=>$label){
            if(($key==='translation'&&$source)||($key==='boundary'&&empty($b[$key])))continue;
            $pos[$label]=$b[$key];$total+=$b[$key];
            if($key==='deferred')$pos['إجمالي الالتزامات المتداولة']=$total;
            if($key==='provisions'){
                $liab=$total;
                $pos['إجمالي الالتزامات غير المتداولة']=$total-$pos['إجمالي الالتزامات المتداولة'];
                $pos['إجمالي الالتزامات']=$liab;
            }
        }
        $equity=$total-$liab;
        $pos['إجمالي حقوق الملكية']=$equity;
        $pos['إجمالي الالتزامات وحقوق الملكية']=$total;
        FinData::require($running===$total && $profit===$b['result'],'تعذر ربط القوائم المالية.');
        $flow=[];
        foreach(Financials::FLOW as $key=>$label){
            if($key==='scope' && empty($f[$key]))continue;
            if($source && in_array($key,['operating','investing','financing'],true)){
                $name=FinData::FLOWS[$key];
                $flow["مقبوضات $name"]=$source->gross[$key]['in']??0;
                $flow["مدفوعات $name"]=$source->gross[$key]['out']??0;
            }
            $flow[$label]=$f[$key];
        }
        $result=['income_statement'=>$pl,'position'=>$pos,'cashflows'=>$flow];
        if($source){
            $m=$source->movements;
            $opening=$b['capital']-$m['capital']+$b['prior']+$b['draw']-$m['draw']+$b['oci']-$m['oci'];
            FinData::require($opening+array_sum($m)+$profit===$equity,'تعذّر ربط حركة حقوق الملكية بالمركز المالي.');
            $result['comprehensive']=['نتيجة الفترة بعد الضريبة'=>$profit,'فائض إعادة التقييم بعد أثر الضريبة المسجل'=>$m['oci'],'إجمالي الدخل الشامل'=>$profit+$m['oci']];
            $result['equity']=['رأس المال والتأسيس أول الفترة'=>$b['capital']-$m['capital'],'المسحوبات والتوزيعات السابقة'=>$b['draw']-$m['draw'],'النتائج المتراكمة أول الفترة'=>$b['prior'],'الاحتياطي أول الفترة'=>$b['oci']-$m['oci'],'رصيد أول الفترة'=>$opening,'حركة رأس المال وأرصدة التأسيس'=>$m['capital'],'توزيعات ومسحوبات الفترة'=>$m['draw'],'الربح أو الخسارة'=>$profit,'حركة الدخل الشامل الآخر'=>$m['oci'],'رأس المال والتأسيس آخر الفترة'=>$b['capital'],'رصيد المسحوبات والتوزيعات'=>$b['draw'],'نتائج متراكمة آخر الفترة'=>$b['prior']+$profit,'الاحتياطي آخر الفترة'=>$b['oci'],'حقوق الملكية آخر الفترة'=>$equity];
        }else{
            // Opening balances are translated at the previous cutoff, not at today's closing rate.
            $o=$openingGroup+array_fill_keys(array_keys(Financials::FUND),0);
            $keys=['capital','draw','oci','translation','boundary','prior','result'];
            $start=array_sum(array_intersect_key($o,array_flip($keys)));
            $oci=$b['oci']-$o['oci'];
            $translation=$b['translation']-$o['translation'];
            $comprehensive=$profit+$oci+$translation;
            $contributions=$b['capital']-$o['capital'];
            $draw=$b['draw']-$o['draw'];
            $scope=$b['boundary']-$o['boundary']+$b['prior']-$o['prior']-$o['result'];
            FinData::require($start+$contributions+$draw+$comprehensive+$scope===$equity,'تعذّر ربط حركة حقوق ملكية المجموعة.');
            $result['comprehensive']=['نتيجة الفترة بعد الضريبة'=>$profit,'حركة احتياطي إعادة التقييم'=>$oci,'حركة احتياطي ترجمة العملات'=>$translation,'إجمالي الدخل الشامل'=>$comprehensive];
            $result['equity']=['حقوق الملكية أول الفترة'=>$start,'تغير رأس المال والتأسيس'=>$contributions,'تغير التوزيعات والمسحوبات'=>$draw,'نتيجة الفترة'=>$profit,'الدخل الشامل الآخر'=>$oci+$translation,'أثر النطاق وتسويات النتائج السابقة للمراجعة'=>$scope,'حقوق الملكية آخر الفترة'=>$equity];
        }
        return $result;
    }
    public static function adjustedTrial(Financials $calc):array{
        $rows=[];$b=$calc->b;
        foreach(Financials::ASSETS as $key=>$label)$rows[$label]=$b[$key];
        foreach(Financials::FUND as $key=>$label)if(!in_array($key,['result','translation'],true))$rows[$label]=-$b[$key];
        foreach(Financials::PNL as $key=>$label)$rows[$label]=-$calc->p[$key];
        FinData::require(array_sum($rows)===0,'ميزان العرض المعدّل غير متزن.');
        return array_filter($rows);
    }
    public static function movements(Financials $x):array{
        $b=$x->b;
        $depr=-$x->p['depr'];
        $fixed=$b['fixed']+$b['accum'];
        return [
            'انخفاض المخزون · IAS 2'=>[
                'رصيد الانخفاض أول الفترة'=>$x->openingReserve,
                'انخفاض محمّل على النتيجة'=>$x->writeDown,
                'عكس الانخفاض'=>-$x->reversal,
                'تحرير الانخفاض عند البيع بالصافي من المرتجعات'=>-$x->soldReserve,
                'رصيد الانخفاض آخر الفترة'=>-$b['reserve']
            ],
            'مخصص الذمم التجارية · IFRS 9'=>[
                'المخصص أول الفترة'=>$x->lossBefore,
                'صافي تغير التقدير'=>$x->lossEnd-$x->lossBefore,
                'المخصص آخر الفترة'=>$x->lossEnd,
                'صافي الذمم التجارية بعد المخصص'=>$b['ar']+$b['ecl']
            ],
            'الأصول الثابتة · IAS 16'=>[
                'صافي الدفترية أول الفترة'=>$fixed-$x->assetAdditions+$depr,
                'الإضافات والتأسيس'=>$x->assetAdditions,
                'إهلاك الفترة'=>-$depr,
                'صافي الدفترية آخر الفترة'=>$fixed,
                'من التكلفة أصول بانتظار الربط أو بدء التشغيل'=>$b['fixed']-array_sum(array_column($x->assets,'cost'))
            ]
        ];
    }
    public static function review(Financials $x,string $from,string $to):array{
        $b=$x->b;$flags=$x->reviewFlags;$rows=[];
        if(!$x->historyAvailable)$rows['السجل']='لم يُعثر على مستندات أو أرصدة أصول أو قيود تسوية حتى تاريخ القطع. لا تفترض أن الرصيد صفر.';
        if($x->p['sales']||$x->p['other']||$b['deferred']||$b['deposits'])$rows['IFRS 15']='طابق توقيت الإيراد مع انتقال السيطرة وشروط العقود والمرتجعات والتمويل في التقسيط. راجع دفعات العملاء قبل الاعتراف بها.';
        if($b['inv']||$x->p['cost'])$rows['IAS 2']='طابق الكميات بالجرد، وراجع تكاليف الشراء والتحويل والإنتاج والقيمة القابلة للتحقق وأسباب عكس الانخفاض.';
        if($b['ar']||$b['interAR']||$b['investments'])$rows['IFRS 9']='وثّق الخسائر المتوقعة والسيناريوهات المستقبلية. تقدير العملاء وحده لا يغطي كل الأدوات المالية.';
        if($b['fixed'])$rows['IAS 16 · IAS 36']='راجع تاريخ الجاهزية للاستخدام والمكونات والعمر والخردة ومؤشرات الانخفاض والاستبعادات. القسط الشهري يتبع سياسة المنشأة الحالية.';
        if(!empty($flags['foreignAdvances']))$rows['IAS 21 · IFRIC 22']='توجد دفعات بعملة أجنبية عوملت كنقدية. افحص ما يُسوّى بسلع أو خدمات قبل اعتماد فروق الصرف.';
        if($b['cash']<0 || !empty($flags['uncategorized']) || $x->flow['initial']){
            $count=$flags['uncategorized']??0;
            $rows['IAS 7']="عدد الحركات النقدية الأخرى ذات التصنيف الافتراضي $count. طابق الخزائن والبنوك وافصل أرصدة التأسيس عن التدفقات وراجع أي سحب على المكشوف.";
        }
        if($b['leaseAsset']||$b['leaseDue']||$b['leaseLong'])$rows['IFRS 16']='طابق أصل حق الاستخدام ومجمع إهلاكه مع جدول القيمة الحالية والفائدة وسداد الالتزام.';
        if($b['interAR']||$b['interAP'])$rows['IAS 24']='طابق الطرف المقابل والشروط والأرصدة والمعاملات مع الأطراف ذات العلاقة.';
        if($b['longLoans']||$b['loans']||$b['provisions'])$rows['IAS 1 · IAS 37']='افحص آجال السداد والحق في التأجيل وشروط القروض وتصنيف المخصصات وتقديرها.';
        if($x->historyAvailable)$rows['IAS 12']='طابق الربح الخاضع للضريبة والفروق المؤقتة والمعدلات المقررة للمنشأة. لا يُفترض أي معدل تلقائيًا.';
        if($from>='2027-01-01'||(!$from && $to>='2027-01-01'))$rows['IFRS 18']='تحقق من تاريخ بداية السنة ومن تصنيف النشاط والاستثمار والتمويل ومقاييس الأداء والمقارنات المعاد عرضها قبل الإصدار.';
        return $rows;
    }
    public static function notes(array $facts,string $until):array{
        $out=[];
        foreach($facts['note']??[] as $a)if($a['date']===$until)$out[$a['topic']]=$a['body'];
        return $out;
    }
}

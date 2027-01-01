@php
$party=$entities->get($doc->party);
$cashId=$entries->firstWhere('account','cash')->entity??$entries->first(fn($line)=>str_starts_with($line->account,'cash:'))->entity??null;
$printData=isset($info)?\App\CenterSystem::decode($info->body):[];
$cashId=$printData['cash']??$cashId;
if(!$party&&!empty($printData['party']))$party=$entities->get($printData['party']);
$printGL=isset($printData['gl'])?($flow->chart->nodes[$printData['gl']]['name']??null):null;
$storeId=$stock->first()->store??null;
$isReceipt=$doc->type==='receipt';
$rep=$doc->type==='rep';
$voidedBy=$links->firstWhere('type','void');
$label=$reversed?($voidedBy?'ملغى بقيد عكسي':'مرتجع بالكامل'):($invoice?($doc->paid===$doc->total?'نقدي':($doc->paid?'دفعة جزئية عند الإصدار':'آجل عند الإصدار')):'نقدًا');
$serial=str_pad((string)$doc->id,6,'0',STR_PAD_LEFT);
$signatures=$invoice?['مسؤول المبيعات','أمين المخزن',$rep?'توقيع المندوب':'توقيع العميل']:($isReceipt?['المسلّم','أمين الخزنة','المراجعة']:['اعتماد الصرف','أمين الخزنة','المستلم']);
$cashText=static function(int $minor):string{
    $ones=['','واحد','اثنان','ثلاثة','أربعة','خمسة','ستة','سبعة','ثمانية','تسعة','عشرة','أحد عشر','اثنا عشر','ثلاثة عشر','أربعة عشر','خمسة عشر','ستة عشر','سبعة عشر','ثمانية عشر','تسعة عشر'];
    $tens=['','','عشرون','ثلاثون','أربعون','خمسون','ستون','سبعون','ثمانون','تسعون'];
    $hundreds=['','مائة','مائتان','ثلاثمائة','أربعمائة','خمسمائة','ستمائة','سبعمائة','ثمانمائة','تسعمائة'];
    $scales=[[],['ألف','ألفان','آلاف'],['مليون','مليونان','ملايين'],['مليار','ملياران','مليارات'],['تريليون','تريليونان','تريليونات'],['كوادريليون','كوادريليونان','كوادريليونات']];
    $triad=static function($n)use($ones,$tens,$hundreds){
        $part=$n%100;
        $rest=$part<20?$ones[$part]:($part%10?$ones[$part%10].' و':'').$tens[intdiv($part,10)];
        return implode(' و',array_filter([$hundreds[intdiv($n,100)],$rest]));
    };
    $parts=[];
    for($n=intdiv($minor,100),$i=0;$n>0;$n=intdiv($n,1000),$i++){
        $v=$n%1000;
        if(!$v)continue;
        if(!$i){$parts[]=$triad($v);continue;}
        [$one,$two,$many]=$scales[$i];
        $rest=$v%100;
        if($rest===1||$rest===2){
            $parts[]=($v>=100?$triad($v-$rest).' و':'').($rest===1?$one:$two);
        }else{
            $parts[]=($v===200?'مائتا':$triad($v)).' '.($rest>=3&&$rest<=10?$many:$one);
        }
    }
    $whole=$parts?implode(' و',array_reverse($parts)):'صفر';
    return $whole.($minor%100?' و'.$triad($minor%100).' من مائة':'');
};
@endphp
<style>
.trade-paper{--accent:#16488d;--tint:#edf4ff;--border:#d8e2ef;background:white;border:1px solid var(--border);border-top:5px solid var(--accent);border-radius:16px;padding:clamp(14px,3vw,36px);margin:0 0 20px;overflow-wrap:anywhere;color:#162b46;font-variant-numeric:tabular-nums}
.trade-paper.rep{--accent:#5c419d;--tint:#f3effe}
.trade-paper.receipt{--accent:#086853;--tint:#e6f7f2}
.trade-paper.payment{--accent:#974511;--tint:#fff3e7}
.trade-paper.reversed{--accent:#9e2636;--tint:#fff1f3}
.tp-head,.tp-amount,.tp-foot,.tp-note,.tp-sum>div{display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap}
.tp-head{border-bottom:1px solid var(--border);padding-bottom:18px}
.tp-head>div{min-width:0}
.tp-head h2{font-size:clamp(21px,2.1vw,29px);color:var(--accent);font-weight:800}
.tp-head .logo{color:#142b49;justify-content:flex-end}
.tp-head .logo small{display:none}
.tp-head .logo svg,.tp-head .logo b span{color:var(--accent)}
.tp-head .logo .fold{fill:#36afaa}
.tp-head p{margin-top:6px;color:#415670}
.tp-badge{display:inline-block;background:var(--tint);color:var(--accent);padding:2px 12px;border:1px solid currentColor;border-radius:7px;margin-inline-start:8px;font-weight:700;font-size:14px}
.tp-party{display:grid;grid-template-columns:2fr 1fr 1fr;gap:10px;margin:18px 0}
.tp-party>div{border:1px solid var(--border);padding:10px 14px;border-radius:10px;min-width:0}
.tp-party b,.tp-party small,.tp-sign span{display:block}
.tp-party b{font-size:17px}
.trade-paper table{white-space:normal;margin:10px 0 16px;width:100%;table-layout:fixed}
.trade-paper th,.trade-paper td{padding:10px 9px;border:1px solid var(--border);overflow-wrap:anywhere}
.trade-paper th{color:var(--accent);background:var(--tint)}
.trade-paper td.amount,.trade-paper th.amount{text-align:left}
.tp-total{display:grid;grid-template-columns:minmax(0,1fr) minmax(320px,42%);align-items:start;gap:18px}
.tp-sum{border-radius:10px;background:var(--tint);color:var(--accent);padding:6px 14px}
.tp-sum>div{padding:7px 0}
.tp-sum>div+div{border-top:1px solid var(--border)}
.tp-sum bdi{font-weight:700;font-size:17px}
.tp-amount{background:var(--tint);padding:14px 18px;border-radius:12px;color:var(--accent);margin-bottom:18px;font-weight:700;font-size:18px}
.tp-amount bdi{font-size:clamp(23px,3vw,34px);font-weight:800}
.tp-caption{margin-bottom:4px;font-weight:700;color:var(--accent)}
.tp-text{font-size:17px;line-height:1.9}
.tp-memo{margin-top:13px;white-space:pre-wrap}
.tp-note{background:#fff1f3;border:2px solid var(--accent);color:var(--accent);padding:10px 16px;margin:14px 0;font-weight:800}
.tp-sign{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:6%;text-align:center;margin:34px 0 22px;font-weight:600}
.tp-sign span{padding-bottom:46px;border-bottom:1px dashed #8a9bb3}
.tp-foot{padding-top:10px;color:#536681;border-top:1px solid var(--border);font-size:13px}
.tp-schedule{margin-top:14px}
.tp-schedule strong{color:var(--accent)}
@media screen and (max-width:760px){
.tp-total{grid-template-columns:1fr}
.tp-party{grid-template-columns:1fr 1fr;gap:7px}
.tp-party>div:first-child{grid-column:1/-1}
.tp-head .logo{font-size:18px}
.tp-head .logo svg{width:28px;height:28px}
.tp-head{align-items:flex-start;gap:9px}
.tp-party>div{padding:8px}
.tp-party b{font-size:15px}
.tp-sign{font-size:13px;gap:4%}
.tp-text{font-size:15px}
}
@media screen and (max-width:660px){
.trade-paper table.labeled{table-layout:auto}
.trade-paper .labeled tr{border:1px solid var(--border);border-radius:10px;margin-bottom:8px;padding:7px 10px}
.trade-paper .labeled td{border:none;padding:4px 0}
.trade-paper .labeled td:last-child{color:var(--accent);font-weight:700}
.tp-head>div:last-child{display:flex;align-items:center;justify-content:space-between;gap:8px;width:100%;flex-wrap:wrap}
.tp-amount{gap:2px}
}
@media print{
@page{size:A4;margin:13mm}
body[data-page=detail] #main>:not(.trade-paper),body[data-page=detail] .trade-private,body[data-page=detail] .skip{display:none!important}
body[data-page=detail] .shell,body[data-page=detail] #main{display:block!important;margin:0!important;padding:0!important;width:100%!important}
.trade-paper{border:0;border-top:3px solid var(--accent);border-radius:0;padding:4mm 0 0;margin:0;font-size:11pt;print-color-adjust:exact;-webkit-print-color-adjust:exact}
.trade-paper table{font-size:10pt}
.trade-paper thead{display:table-header-group}
.trade-paper th,.trade-paper td{padding:2mm}
.tp-head,.tp-note,.tp-party,.tp-total,.tp-sign,.tp-amount,.tp-foot,.tp-sum,.trade-paper tr{break-inside:avoid}
.tp-schedule strong,.tp-caption{break-after:avoid}
.tp-head h2{font-size:19pt}
.tp-sign span{padding-bottom:14mm}
.tp-total{grid-template-columns:minmax(0,1fr) 46%}
.tp-text,.tp-party b,.tp-sum bdi{font-size:11pt}
.tp-foot{font-size:9pt}
}
</style>
<article class="trade-paper {{$doc->type}} {{$reversed?'reversed':''}}" aria-label="{{$paperTitles[$doc->type]}}">
<div class="tp-head">
<div><h2>{{$paperTitles[$doc->type]}}</h2>
<p>رقم المستند <bdi dir="ltr">#{{$serial}}</bdi> <span class="tp-badge">{{$label}}</span></p></div>
<div>@include('brand')<p>فرع {{$branch->name}} · <bdi>{{$doc->date}}</bdi></p></div>
</div>
@if($reversed)
<div class="tp-note">{{$label}} · هذا المستند معكوس ولا يُستخدم للتحصيل أو الصرف</div>
@endif
@if(isset($info))<p>{{$info->ref}} · {{$flow->allowed[$info->center]['name']??''}} · {{$info->created}} UTC · المراجع {{$info->review_name}}</p>@endif
<div class="tp-party">
<div><small>{{$invoice?($rep?'المندوب':'العميل'):($isReceipt?'استلمنا من':'صرفنا إلى')}}</small>
<b>{{$party->name??$printGL??'غير مسجل'}}</b>
@if(isset($party->code)&&$party->code!=='')<bdi>{{$party->code}}</bdi>@endif
</div>
<div><small>{{$invoice?'مخزن التسليم':'الخزنة'}}</small><b>{{$entities->get($invoice?$storeId:$cashId)->name??'—'}}</b></div>
<div><small>{{$invoice?'عملة الفاتورة':'الربط عند الإصدار'}}</small><bdi>{{$invoice?$doc->currency:($doc->original?'#'.$doc->original:'على الحساب')}}</bdi></div>
</div>
@if($invoice)
<table><thead><tr><th style="width:7%">م</th><th>الصنف والرمز</th><th style="width:13%">الكمية</th><th style="width:21%" class="amount">سعر الوحدة</th><th style="width:22%" class="amount">القيمة</th></tr></thead><tbody>
@foreach($lines->sortBy('id') as $line)
@php($item=$entities->get($line->item))
<tr><td>{{$loop->iteration}}</td><td><b>{{$item->name??'—'}}</b> <bdi>{{$item->code??''}}</bdi></td><td>{{$line->units}}</td><td class="amount"><bdi>{{$money($line->price)}}</bdi></td><td class="amount"><bdi>{{$money($line->price*$line->units)}}</bdi></td></tr>
@endforeach
</tbody></table>
@else
<div class="tp-amount"><span>{{$isReceipt?'المبلغ المستلَم':'المبلغ المنصرف'}}</span><bdi dir="ltr">{{$money($doc->total)}} {{$doc->currency}}</bdi></div>
@endif
<div @class(['tp-total'=>$invoice])>
<div>
<div class="tp-caption">{{$invoice?'إجمالي الفاتورة بالحروف':'المبلغ بالحروف'}}</div>
<div class="tp-text">فقط {{$cashText((int)$doc->total)}} <bdi>{{$doc->currency}}</bdi> لا غير</div>
@if($doc->memo!==null && $doc->memo!=='')<div class="tp-memo"><b>{{$invoice?'ملاحظات':'وذلك عن'}}</b> · {{$doc->memo}}</div>
@elseif(!$invoice)<p class="tp-memo">وذلك عن · {{$doc->original?'دفعة تخص الفاتورة رقم '.$doc->original:'دفعة على الحساب'}}</p>@endif
@if($invoice && $doc->paid>0)<p class="tp-memo">خزنة التحصيل · {{$entities->get($cashId)->name??'—'}}</p>@endif
</div>
@if($invoice)
<div class="tp-sum">
<div><strong>الإجمالي</strong><bdi dir="ltr">{{$money($doc->total)}} {{$doc->currency}}</bdi></div>
<div><span>المدفوع عند الإصدار</span><bdi>{{$money($doc->paid)}}</bdi></div>
<div><strong>{{$reversed?'المتبقي بعد العكس':'المتبقي عند الإصدار'}}</strong><bdi dir="ltr">{{$money($reversed?0:$doc->total-$doc->paid)}} {{$doc->currency}}</bdi></div>
</div>
@endif
</div>
@if($invoice && $dues->count() && !$reversed)
<div class="tp-schedule"><strong>جدول الأقساط عند الإصدار · {{$doc->currency}}</strong>
<table><thead><tr><th>القسط</th><th>تاريخ الاستحقاق</th><th class="amount">المبلغ</th></tr></thead><tbody>
@foreach($dues->sortBy('due_date') as $due)
<tr><td>{{$loop->iteration}}</td><td><bdi>{{$due->due_date}}</bdi></td><td class="amount"><bdi>{{$money($due->amount)}}</bdi></td></tr>
@endforeach
</tbody></table></div>
@endif
@if(!$reversed)<div class="tp-sign">@foreach($signatures as $sign)<span>{{$sign}}</span>@endforeach</div>@endif
<div class="tp-foot"><span>سارة تك · {{$branch->name}}</span><span>{{$paperTitles[$doc->type]}} · <bdi dir="ltr">#{{$serial}}</bdi> · <bdi>{{$doc->date}}</bdi></span></div>
</article>
<div class="actions" style="margin-bottom:16px"><button type="button" data-print><svg aria-hidden="true" viewBox="0 0 24 24"><path d="{{$icons['print']}}"/></svg>{{$reversed?'طباعة النسخة المعكوسة':'طباعة نسخة التسليم'}}</button><small>تظهر ملاحظات المستند في النسخة المطبوعة. تبقى القيود والتخصيصات داخل النظام.</small></div>

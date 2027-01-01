@if($write && (!isset($flow)||$flow->active) && (!$stats->has('customer') || !$stats->has('item') || !$stats->has('store')))
<section class="welcome"><div><h2>جهّز فرع {{$branch->name}} لأول فاتورة</h2><p>أضف البيانات الأساسية ثم سجّل الكمية المتاحة في المخزن.</p></div><div class="actions">
@foreach(['customer'=>'عميل','item'=>'صنف','store'=>'مخزن','cash'=>'خزنة'] as $k=>$name)
<a class="btn quiet" href="{{$base}}/catalog?kind={{$k}}">{{$stats->has($k)?'✓':'＋'}} {{$name}}</a>@endforeach
<a class="btn" href="{{$base}}/new?type=stock">إدخال مخزني</a></div></section>
@endif
<section class="summary-band" aria-labelledby="summary-title">
<div class="band-intro"><div><h2 id="summary-title">ملخص الفرع</h2><p>إجمالي الحركات المرحّلة منذ البداية · كل عملة على حدة</p></div>
<div class="currency-pick" role="group" aria-label="عرض الأرصدة حسب عملة المستند" hidden>
<button type="button" aria-pressed="true" data-unit="">الكل</button>
@foreach($currencies as $c)<button type="button" aria-pressed="false" data-unit="{{$c}}">{{$c}}</button>@endforeach</div></div>
<div class="cards">
@foreach(['sales'=>'صافي المبيعات','purchases'=>'صافي المشتريات','cash'=>'الخزائن والبنوك','due'=>'رصيد العملاء والمندوبين'] as $key=>$name)
<section class="metric metric-{{$key}}"><div class="metric-label"><i><svg viewBox="0 0 24 24"><path d="{{$icons[$key]}}"/></svg></i><span>{{$name}}</span></div>
@foreach($currencies as $c)<div dir="ltr" data-balance="{{$c}}" class="{{$loop->first?'value':'subvalue'}}">{{$money($summary->get($c)->$key??0)}} <small>{{$c}}</small>@if($c!=='USD'&&$summary->has($c))<small> · {{isset($summary->get($c)->{'usd_'.$key})?$money($summary->get($c)->{'usd_'.$key}):'—'}} USD</small>@endif</div>@endforeach
</section>@endforeach</div></section>
@if(empty($queueOnly) && (!isset($flow)||$flow->active))@include('shortcuts')@endif
<div class="split">
<section class="panel chart">
<div class="section-head"><h2>المبيعات اليومية</h2><small>آخر ٧ أيام</small></div>
<div class="chart-choices" role="group" aria-label="عملة المبيعات">
@foreach($currencies as $c)
<button type="button" data-currency="{{$c}}" aria-pressed="{{$loop->first?'true':'false'}}">{{$c}}</button>
@endforeach
</div>
@foreach($currencies as $c)
@php
$series=collect($trend)->where('currency',$c)->pluck('total','date');
$days=collect(range(6,0))->map(function($i)use($series){
    $day=now()->subDays($i);
    return [$day,(int)$series->get($day->format('Y-m-d'),0)];
});
$high=max(0,$days->max(1));
$low=min(0,$days->min(1));
$range=max(1,$high-$low);
$zero=round($high/$range*100,3);
@endphp
<div class="series" data-series="{{$c}}" @if(!$loop->first) hidden @endif>
<div class="chart-total"><bdi>{{$money($days->sum(1))}} <small>{{$c}}</small></bdi><span>صافي الأسبوع</span></div>
@if($high===$low)
<div class="empty-chart"><span>لا توجد مبيعات صافية بهذه العملة خلال الأسبوع.</span>
<div class="flat-week" dir="ltr" aria-hidden="true">@foreach($days as [$day,$amount])<time>{{$day->format('d/m')}}</time>@endforeach</div></div>
@else
<div class="plot" dir="ltr" style="--zero:{{$zero}}%">
@foreach($days as [$day,$amount])
<div class="column">
<button type="button" @class(['bar','negative'=>$amount<0]) style="--size:{{round(abs($amount)/$range*100,3)}}%" aria-label="{{$day->format('d/m')}} · {{$money($amount)}} {{$c}}">
<span class="tip">{{$money($amount)}} {{$c}}</span></button>
<time datetime="{{$day->toDateString()}}">{{$day->format('d/m')}}</time>
</div>
@endforeach
</div>
@endif
</div>
@endforeach
</section>
<section class="panel counts"><h2>بيانات الفرع</h2>
@foreach(['customer','supplier','rep','item','store','cash'] as $k)
<a class="row" href="{{$base}}/catalog?kind={{$k}}"><span>{{$kinds[$k]}}</span><b>{{$stats->get($k,0)}}</b><svg viewBox="0 0 24 24"><path d="m15 6-6 6 6 6"/></svg></a>
@endforeach
</section></div>
<section class="panel recent"><div class="section-head"><h2>أحدث المستندات المرحّلة</h2><a href="{{$base}}/documents">عرض الكل ←</a></div>
<div class="scroll"><table><thead><tr><th>رقم</th><th>التاريخ</th><th>الحركة</th><th>الطرف</th><th>القيمة</th><th>المستخدم</th><th>التقييم USD</th></tr></thead><tbody>
@forelse($recent as $x)<tr><td><a href="{{$base}}/detail?id={{$x->id}}">#{{$x->id}}</a></td><td>{{$x->date}}</td><td>{{$types[$x->type]}}</td><td>{{$entities->get($x->party)->name??'—'}}</td><td><bdi>{{$money($x->total)}} {{$x->currency}}</bdi></td><td>{{$x->actor}}</td>@php($recentUsd=$flow->inDollars($x->id,$x->total,$x->currency))<td>{{$recentUsd===null?'—':$money($recentUsd)}}</td></tr>
@empty<tr><td colspan="7" class="empty">لا توجد مستندات بعد في هذا الفرع.</td></tr>@endforelse
</tbody></table></div></section>
@php
$pending=$page==='journal';
$queue=$db->table('cc_queue')->whereIn('center',array_keys($flow->allowed));
if($pending)$queue->where('status','pending');
if(request()->filled('ticket'))$queue->where('id',(int)request('ticket'));
if(request()->filled('from'))$queue->where('day','>=',(string)request('from'));
if(request()->filled('to'))$queue->where('day','<=',(string)request('to'));
if(!empty($queueOnly)||!$financial){
    $reviews=array_keys(array_filter($flow->duties,fn($d)=>in_array($d,['review','both'])));
    $queue->where(fn($q)=>$q->where('author',$user->id)->orWhereIn('center',$reviews));
}
$countQ=$queue->count();
$pageQ=max(1,(int)request('batch',1));
$list=$queue->orderByDesc('id')->forPage($pageQ,50)->get();
@endphp
<section class="cc panel">
<div class="section-head"><h2>{{$pending?'قيود بانتظار المراجعة':'سجل الأداء والمراجعة'}} · {{$countQ}}</h2>
<a class="btn quiet" href="{{$base}}/{{$pending?'performance':'journal'}}">{{$pending?'سجل الأداء':'المراجعة'}}</a></div>
<p>تاريخ العملية يحدد فترة التقرير. التوقيت العالمي UTC يوضح التسجيل الأول والتعديل والاعتماد. المراجع يختلف عن المدخل وآخر معدّل.</p>
<form method="get" class="cc-row no-paper"><label>رقم اليومية<input type="number" name="ticket" min="1" value="{{request('ticket')}}"></label>
<label>من<input type="date" name="from" value="{{request('from')}}"></label>
<label>إلى<input type="date" name="to" value="{{request('to')}}"></label>
<button>تصفية</button><a href="{{$base}}/{{$page}}">الكل</a></form>
<div class="scroll"><table><thead><tr><th>الحركة</th><th>تاريخ العملية</th><th class="pair">مدين</th><th class="pair">دائن</th><th>التسجيل</th><th>المراجعة</th><th>القيمة USD</th></tr></thead><tbody>
@forelse($list as $ticket)
@php
$dataQ=\App\CenterSystem::decode($ticket->body);
$entryQ=\App\CenterSystem::decode($ticket->preview);
$fxQ=\App\CenterSystem::decode($ticket->rates);
$revQ=$flow->can($ticket->center,'review');
$selfQ=in_array($user->id,[$ticket->author,$ticket->editor],true);
@endphp
<tr><td><strong>J-{{$ticket->id}} · {{$flow->allowed[$ticket->center]['name']}}</strong><br>{{config('erp.types')[$ticket->kind]??'تسوية تقارير'}}<br>{{$ticket->ref}}
@if($ticket->doc)<a href="{{$base}}/detail?id={{$ticket->doc}}"> #{{$ticket->doc}}</a>@endif
<details><summary>التفاصيل</summary>
{{$dataQ['memo']??''}} {{$dataQ['paymonth']??''}} {{$dataQ['nature']??''}}<br>
@if(!empty($dataQ['original']))مرجع المستند #{{$dataQ['original']}}@endif
@foreach($entryQ['stock'] as $movement)<p>{{implode(' · ',$movement)}}</p>@endforeach
@foreach($fxQ as $iso=>$rr)<div>{{$iso}} · {{$rr['rate']}} · {{$rr['ref']??'ثابت'}}</div>@endforeach
@foreach($db->table('cc_events')->where('ticket',$ticket->id)->get() as $evt)<p>{{$evt->event}} · {{$evt->actor}} · {{$evt->created}}
@php($logPart=\App\CenterSystem::decode($evt->details))
{{$logPart['why']??''}}
@if(isset($logPart['preview']))@foreach(\App\CenterSystem::decode($logPart['preview'])['rows'] as $part)<br>{{$part[0]}} · {{$money($part[3])}}@endforeach @endif</p>@endforeach
</details></td>
<td>{{$ticket->day}}<br><small>{{\Carbon\CarbonImmutable::parse($ticket->day)->diffInDays(\Carbon\CarbonImmutable::parse($ticket->created)->startOfDay())}} يوم</small></td>
@foreach([1,-1] as $sign)<td>@foreach($entryQ['rows'] as $idxQ=>[$numQ,$accQ,$whoQ,$amtQ])@continue($sign*$amtQ<=0)
<div>{{$numQ}} · {{$accQ}} {{$whoQ}}<br><bdi>{{$money(abs($entryQ['values'][$idxQ]['native']??$amtQ))}} {{$entryQ['values'][$idxQ]['unit']??$entryQ['currency']}}</bdi><br><small><bdi>{{$money(\App\CenterSystem::convert(abs($amtQ),$fxQ,$entryQ['currency']))}} USD</bdi></small></div>
@endforeach
@foreach($entryQ['stock'] as $movement)@if($movement[2]*$sign>0)<div>{{$movement[0]}} · {{$movement[1]}} · {{abs($movement[2])}} وحدة</div>@endif @endforeach</td>@endforeach
<td>{{$ticket->actor}}<br>{{$ticket->created}}<br>@if($ticket->modified)تعديل {{$ticket->modified}}@endif @if(!empty($dataQ['arrived']))وصول {{$dataQ['arrived']}}@endif</td>
<td><span class="cc-pill {{$ticket->status==='pending'?'wait':''}}">{{['pending'=>'معلّق','posted'=>'مُعتمد','cancelled'=>'مردود'][$ticket->status]}}</span><br>{{$ticket->review_name}} {{$ticket->approved}}
@if($pending)
@if($ticket->kind!=='adjust'&&($revQ||$user->id===$ticket->author)&&$write)<a href="{{$base}}/new?edit={{$ticket->id}}" class="btn quiet cc-micro">تعديل</a>@endif
@if($revQ)
<form method="post" action="{{$base}}/cc-review" class="no-paper">@csrf
<input type="hidden" name="ticket" value="{{$ticket->id}}"><input type="hidden" name="version" value="{{$ticket->version}}">
@if(!$selfQ)<button class="cc-micro">تمت المراجعة</button>@else<small>يلزم مراجع آخر</small>@endif
<details><summary>ردّ</summary><input name="why" placeholder="السبب"><button name="cancel" value="1" class="quiet cc-micro">ردّ دون ترحيل</button></details>
</form>@endif @endif</td>
<td><bdi>{{$money(\App\CenterSystem::convert($entryQ['total'],$fxQ,$entryQ['currency']))}}</bdi></td></tr>
@empty<tr><td colspan="7">لا توجد حركات مطابقة.</td></tr>@endforelse
</tbody></table></div>
@if($pageQ>1)<a href="{{request()->fullUrlWithQuery(['batch'=>$pageQ-1])}}">السابق</a>@endif
@if($countQ>$pageQ*50)<a href="{{request()->fullUrlWithQuery(['batch'=>$pageQ+1])}}">التالي</a>@endif
</section>
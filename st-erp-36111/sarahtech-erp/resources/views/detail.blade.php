@php
$reversed=$links->whereIn('type',['void','return'])->isNotEmpty();
$invoice=in_array($doc->type,['sale','purchase','rep']);
$state=$doc->party?new \App\Settlements($db,date('Y-m-d'),$doc->party):null;
$remaining=$invoice?$state->due($doc->id):0;
$fund=$state->funds[$doc->id]??null;
$available=$fund?$state->available($doc->id):0;
$chart=new \App\Chart;
$paperTitles=['sale'=>'فاتورة مبيعات للعميل','rep'=>'فاتورة مبيعات للمندوب','receipt'=>'إذن استلام نقدية','payment'=>'إذن صرف نقدية'];
$trade=isset($paperTitles[$doc->type]);
@endphp
@if($trade)
@include('trade-paper')
<div class="trade-private">
<section class="panel">
<div class="section-head"><h2>متابعة المستند داخل النظام</h2><small>سجّله {{$doc->actor}}</small></div>
@if($invoice && !$reversed)
<div class="row"><span>الدفعات والخصومات المخصّصة بعد الإصدار</span><bdi>{{$money($doc->total-$doc->paid-$remaining)}} {{$doc->currency}}</bdi></div>
<div class="row"><strong>المتبقي الحالي على الفاتورة</strong><strong><bdi>{{$money($remaining)}} {{$doc->currency}}</bdi></strong></div>
@endif
@if($doc->original)<a href="?id={{$doc->original}}">فتح الفاتورة #{{$doc->original}}</a>@endif
@if($dues->count()&&!$reversed)<a href="{{$base}}/dues?entity={{$doc->party}}">متابعة المتبقي على الأقساط</a>@endif
@foreach($links as $link)<a class="row" href="?id={{$link->id}}">{{$types[$link->type]}} #{{$link->id}} · {{$money($link->total)}}</a>@endforeach
</section>
@else
<section class="panel"><div class="row"><h2>{{$types[$doc->type]}} #{{$doc->id}} {{$reversed?' · معكوس':''}}</h2><bdi>{{$doc->date}} · {{$doc->actor}}</bdi></div>
<p>{{$entities->get($doc->party)->name??''}} {{$doc->memo}}</p>
@if($doc->original)<a href="?id={{$doc->original}}">المستند الأصلي #{{$doc->original}}</a>@endif
@if($lines->count())<div class="scroll"><table><thead><tr><th>الصنف</th><th>الكمية</th><th>السعر</th><th>الإجمالي</th></tr></thead><tbody>
@foreach($lines as $x)<tr><td>{{$entities[$x->item]->name}}</td><td>{{$x->units}}</td><td>{{$money($x->price)}}</td><td>{{$money($x->price*$x->units)}}</td></tr>@endforeach
</tbody></table></div>@endif
@if($doc->total)<div class="row totals"><strong>قيمة المستند <bdi>{{$money($doc->total)}} {{$doc->currency}}</bdi></strong>
@if($invoice)<span>المدفوع عند الفوترة {{$money($doc->paid)}}</span><b>المتبقي على الفاتورة {{$money($reversed?0:$remaining)}}</b>@endif</div>@endif
@foreach($links as $link)<a class="row" href="?id={{$link->id}}">{{$types[$link->type]}} #{{$link->id}} · {{$money($link->total)}}</a>@endforeach
@if($dues->count() && !$reversed)<h2>جدول الأقساط الأصلي</h2>@foreach($dues as $x)<div class="row">{{$x->due_date}}<bdi>{{$money($x->amount)}} {{$doc->currency}}</bdi></div>@endforeach<a href="{{$base}}/dues?entity={{$doc->party}}">متابعة المتبقي على الأقساط</a>@endif
</section>
@endif
@if($stock->count())<section class="panel"><h2>أثر المستند على المخزون</h2>@foreach($stock as $x)<div class="row">{{$entities[$x->store]->name}} · {{$entities[$x->item]->name}}<bdi>{{$x->qty}}</bdi></div>@endforeach</section>@endif
@php($valuesFx=\App\FxLines::forDoc($db,$doc->id))
@if($entries->count())<section class="panel"><h2>القيود المالية · {{$doc->currency}}</h2>@foreach($entries as $x)<div class="row">{{$chart->label($x->account,$entities->get($x->entity)->kind??null)}} {{$entities->get($x->entity)->name??''}}<b>{{$x->amount>0?'مدين':'دائن'}} {{$money(abs($x->amount))}}</b>
@if(isset($valuesFx[$x->id]))
@php($nativeFx=$valuesFx[$x->id])
<small><bdi>{{$money(abs($nativeFx->native))}} {{$nativeFx->unit}}</bdi> · معامل {{$nativeFx->rate}} · <bdi>{{$money(abs($nativeFx->usd))}} USD</bdi></small>
@endif</div>@endforeach</section>@endif
@if($entries->count())
@php($shares=\App\LocalBooks::split($db,$doc->id))
@php($localCenters=\App\LocalBooks::centers($db))
<section class="panel"><h2>توزيع مراكز التكلفة</h2>
@forelse($shares as $cc=>$bp)
<div class="row"><a href="{{$base}}/ledger?center={{$cc}}&currency={{$doc->currency}}&from={{$doc->date}}&to={{$doc->date}}">{{$cc}} · {{$localCenters[$cc]->name}}</a><bdi>{{$money($bp)}}%</bdi></div>
@empty<p>غير موزّع</p>@endforelse
</section>
@endif
@if($state && !$reversed && ($invoice||$fund))
@include('settlement')
@endif
<div class="actions">
@if($write && $invoice && $remaining>0 && !$reversed)<a class="btn" href="{{$base}}/new?{{http_build_query(['type'=>$doc->type==='purchase'?'payment':'receipt','currency'=>$doc->currency,'original'=>$doc->id,'party'=>$doc->party,'amount'=>$money($remaining)])}}">تسجيل دفعة</a>@endif
@if($write && $invoice && $doc->type!=='purchase' && $remaining>0 && !$reversed)<a class="btn quiet" href="{{$base}}/new?{{http_build_query(['type'=>'discount','currency'=>$doc->currency,'original'=>$doc->id,'party'=>$doc->party])}}">خصم على الفاتورة</a>@endif
@if($manage && \App\Settlements::canReverse($db,$doc,date('Y-m-d')))
@if($invoice)<a class="btn quiet" href="{{$base}}/new?type=return&original={{$doc->id}}">مرتجع كامل</a>@endif
<a class="btn quiet" href="{{$base}}/new?type=void&original={{$doc->id}}">إلغاء بقيد عكسي</a>
@endif</div>
@if($trade)</div>@endif
@php
$pool=$state->pending[\App\Settlements::key($doc)]??[];
$allocRev=\App\FinData::revision($db,$slug);
@endphp
<section class="panel">
<h2>{{$invoice?'تسوية الفاتورة':'تخصيص السند'}} · {{$doc->currency}}</h2>
@if($fund)
<div class="row"><span>متاح للتخصيص</span><bdi>{{$money($available)}}</bdi></div>
@if($doc->original)<a href="?id={{$doc->original}}">مرتبط بالفاتورة #{{$doc->original}}</a>
@else
@foreach($state->bills as $bill)
@continue(\App\Settlements::key($bill)!==\App\Settlements::key($doc))
@php($part=$state->items[$bill->id][$doc->id]??0)
@if($part || ($available && $state->due($bill->id)))
<a href="?id={{$bill->id}}" class="row"><span>فاتورة #{{$bill->id}} · مخصص {{$money($part)}}</span><span>المتبقي {{$money($state->due($bill->id))}}</span></a>
@endif
@endforeach
@endif
@else
@foreach($state->items[$doc->id]??[] as $n=>$share)
@continue(!$share)
@php($source=$state->funds[$n])
<a href="?id={{$n}}" class="row"><span>{{$types[$source->type]}} #{{$n}} · {{$source->date}}</span><bdi>{{$money($share)}}</bdi></a>
@if(($manage || $role==='accountant') && !$source->original)
<details><summary>فك تخصيص السند #{{$n}}</summary>
<form method="post" class="grid" action="{{$base}}/allocate">@csrf
<input type="hidden" name="release" value="1"><input type="hidden" name="fund" value="{{$n}}">
<input type="hidden" name="bill" value="{{$doc->id}}"><input type="hidden" name="rev" value="{{$allocRev}}"><input type="hidden" name="book" value="{{$slug}}">
<label>تاريخ فك الربط<input name="date" type="date" required value="{{date('Y-m-d')}}" max="{{date('Y-m-d')}}"></label>
<label>المبلغ<input name="amount" required type="number" step=".01" min=".01" max="{{$money($share)}}" value="{{$money($share)}}"></label>
<label>السبب<input name="memo" required maxlength="200"></label><button>تأكيد فك التخصيص</button></form></details>
@endif
@endforeach
@if($remaining && $pool)
<p class="error">للطرف سندات غير مخصصة. راجعها قبل مطالبته بالسداد. لا ينشئ التخصيص قيدًا نقديًا جديدًا.</p>
@foreach($pool as $n=>$left)
<a class="row" href="?id={{$n}}"><span>{{$types[$state->funds[$n]->type]}} #{{$n}} · {{$state->funds[$n]->date}}</span><bdi>{{$money($left)}}</bdi></a>
@endforeach
@if($manage || $role==='accountant')
<form class="grid" action="{{$base}}/allocate" method="post">@csrf
<input type="hidden" name="bill" value="{{$doc->id}}"><input type="hidden" name="rev" value="{{$allocRev}}"><input type="hidden" name="book" value="{{$slug}}">
<label>السند<select required name="fund"><option value="">اختر السند</option>
@foreach($pool as $n=>$left)<option value="{{$n}}">#{{$n}} · {{$money($left)}}</option>@endforeach</select></label>
<label>تاريخ التخصيص<input type="date" name="date" required max="{{date('Y-m-d')}}" value="{{date('Y-m-d')}}"></label>
<label>مبلغ التخصيص<input type="number" step="0.01" min="0.01" max="{{$money($remaining)}}" required name="amount"></label>
<label>المرجع أو السبب<input name="memo" required maxlength="200"></label>
<button>تخصيص للفاتورة</button></form>
@endif
@endif
@endif
</section>
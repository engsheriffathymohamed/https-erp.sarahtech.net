@php
$period=compact('currency','from','to');
$periodLink=fn($key)=>http_build_query($period+['center'=>$key]);
$current=$edit?$centers[$edit]:null;
@endphp
<section class="panel">
<div class="section-head"><h2>مراكز {{$branch->name}}</h2><a href="{{$base}}/trial?{{http_build_query($period)}}">ميزان المراجعة</a></div>
<p>تنفرد هذه المنشأة بمراكزها. المبالغ تخص الفترة المختارة بعملة واحدة. تظهر المبيعات والمشتريات بعد عكس المرتجعات وتُعرض الخصومات منفصلة.</p>
<form class="grid" action="{{$base}}/centers" method="get">
<label>من تاريخ<input type="date" name="from" value="{{$from}}"></label>
<label>حتى تاريخ<input type="date" name="to" required value="{{$to}}"></label>
<label>العملة<select name="currency">@foreach($currencies as $cur)<option @selected($cur===$currency)>{{$cur}}</option>@endforeach</select></label>
<label><input type="checkbox" name="usd_only" value="1" @checked(request()->boolean('usd_only'))> عرض المقابل بالدولار فقط</label>
<button>عرض التقرير</button>
</form>
<div class="row"><span>الفترة من <bdi>{{$from?:'بداية التسجيل'}}</bdi> حتى <bdi>{{$to}}</bdi></span><bdi>{{$currency}}</bdi></div>
<small>تحدد العملة مستندات الفترة. تُعرض القيود متعددة العملات ضمن USD. للمقارنة عبر العملات افتح «تقارير المراكز بالدولار». تعني الشرطة أن المعامل غير متاح.</small>
@if(request()->boolean('usd_only'))
<style>#center-summary tr > :nth-child(n+2):nth-child(-n+6){display:none}</style>
@endif
<div class="scroll"><table id="center-summary">
<thead><tr><th>مركز التكلفة</th><th>المبيعات</th><th>الخصومات</th><th>الإيرادات الأخرى</th><th>المشتريات</th><th>المصروفات</th><th>التفاصيل</th><th>مبيعات USD</th><th>خصومات USD</th><th>إيرادات أخرى USD</th><th>مشتريات USD</th><th>مصروفات USD</th></tr></thead>
<tbody>
@php

$displayCenter=fn($id,$kind)=>array_key_exists($kind,$centerUsd[$id]??[])&&$centerUsd[$id][$kind]===null?'—':$money($centerUsd[$id][$kind]??0);
@endphp
@foreach($rows as $key=>$values)
<tr><td><span>@if($key==='unassigned')غير موزّع @else<b>{{$key}} · {{$centers[$key]->name}}</b> {{$centers[$key]->active?'':'(موقوف)'}}@endif</span></td>
@foreach($values as $value)<td><bdi>{{$money($value)}}</bdi></td>@endforeach
<td><span><a href="{{$base}}/ledger?{{$periodLink($key)}}">الأستاذ</a> · <a href="{{$base}}/trial?{{$periodLink($key)}}">الميزان</a>
@if($user->owner && $key!=='unassigned') · <a href="{{$base}}/workshops?card={{$key}}#card-edit">البطاقة</a>@endif</span></td>@foreach($values as $name=>$v)<td>{{$displayCenter($key,$name)}}</td>@endforeach</tr>
@endforeach
<tr><td><strong>الإجمالي</strong></td>@foreach($totals as $value)<td><strong><bdi>{{$money($value)}}</bdi></strong></td>@endforeach<td>—</td>@foreach($totals as $name=>$v)<td>{{$displayCenter('total',$name)}}</td>@endforeach</tr>
</tbody></table></div>
<small>«غير موزّع» يشمل الحركات السابقة وأي مستند حُفظ دون نسب. هذه مقارنة لحركة الحسابات ولا تحسب صافي الربح.</small>
</section>
@if($user->owner)<p><a href="{{$base}}/workshops" class="btn">إدارة البطاقات والمعاملات</a></p>@endif
@if(false)
<section class="panel cc-edit" id="edit-center">
<div class="section-head"><h2>{{$current?'تعديل مركز التكلفة':'مركز تكلفة جديد'}}</h2>@if($edit)<a href="{{$base}}/centers">إلغاء التعديل</a>@endif</div>
<p>أمثلة للمراكز داخل الورشة تشمل الإنتاج والنقل والإدارة. يبقى الرقم ثابتًا عند التعديل. يحفظ الإيقاف الحركات السابقة ويمنع تخصيص حركات جديدة.</p>
<form class="grid" method="post" action="{{$base}}/center">@csrf
<input type="hidden" name="rev" value="{{\App\LocalBooks::revision($centers,$slug)}}">
<input type="hidden" name="mode" value="{{$edit?'edit':'add'}}">
<label>رقم المركز<input name="code" inputmode="numeric" pattern="[1-9][0-9]{0,8}" placeholder="200" required @readonly($edit) value="{{$current->code??old('code')}}"></label>
<label>اسم المركز<input name="name" required maxlength="80" placeholder="الورشة والإنتاج" value="{{old('name',$current->name??'')}}"></label>
@if($edit)<label>الحالة<select name="active"><option value="1">نشط</option><option value="0" @selected(!$current->active)>موقوف</option></select></label>
@else<input type="hidden" value="1" name="active">@endif
<button>{{$edit?'حفظ التعديل':'إضافة للمنشأة'}}</button>
</form>
</section><style>@media print{.cc-edit{display:none}}</style>
@endif
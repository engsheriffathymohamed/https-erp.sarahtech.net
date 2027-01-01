<section class="panel"><h2>أسعار الصرف مقابل الدولار</h2>
<p>المعامل هو عدد وحدات العملة مقابل دولار واحد. يطبّق أحدث إصدار يغطي تاريخ الحركة، ويُحفظ السعر الأصلي مع القيد. الدولار ثابت عند 1.</p>
@php($permittedRates=array_filter($flow->allowed,fn($c)=>$c['active']&&$flow->rateRight($c['center'])))
@if($permittedRates)
<form method="post" action="{{$base}}/cc-config">@csrf<input type="hidden" name="op" value="rate">
<div class="cc-grid"><label>المركز<select required name="center"><option value="">اختر</option>@foreach($permittedRates as $cid=>$card)<option value="{{$cid}}">{{$card['name']}}</option>@endforeach</select></label>
<label>العملة<select name="unit" required>@foreach($flow->currencies as $unit)@if($unit!=='USD')<option>{{$unit}}</option>@endif @endforeach</select></label>
<label>وحدات مقابل دولار<input required name="rate" inputmode="decimal"></label><label>مرجع التقرير<input name="ref" required maxlength="80"></label>
@foreach(['start'=>'بداية الفترة','finish'=>'نهاية الفترة','effective'=>'تاريخ السريان'] as $key=>$caption)<label>{{$caption}}<input name="{{$key}}" required type="date"></label>@endforeach
<label>سبب التصحيح عند التداخل<input name="reason"></label></div><button>حفظ إصدار المعامل</button></form>
@else<p>للاطلاع فقط. يمنح المالك صلاحية إدارة الأسعار من بطاقة المركز.</p>@endif
@php($todayRates=[])
<div class="scroll"><table><thead><tr><th>المركز</th><th>التقرير</th><th>المعامل</th><th>الفترة</th><th>السريان</th><th>الحالة اليوم</th><th>المستخدم والوقت UTC</th></tr></thead><tbody>
@foreach($db->table('cc_rates')->whereIn('center',array_keys($flow->allowed))->orderByDesc('id')->get() as $rate)
@php($todayRates[$rate->center]??=\App\CenterSystem::rates($db,$rate->center,$flow->allowed[$rate->center],date('Y-m-d')))
<tr><td>{{$flow->allowed[$rate->center]['name']}}</td><td>#{{$rate->id}} · {{$rate->ref}}<br>{{$rate->reason}}</td><td>{{$rate->rate}} {{$rate->unit}}</td><td>{{$rate->start}} ← {{$rate->finish}}</td><td>{{$rate->effective}}</td><td>{{($todayRates[$rate->center][$rate->unit]['id']??null)===$rate->id?'فعّال':($rate->effective>date('Y-m-d')?'مستقبلي':'تاريخي')}}</td><td>{{$rate->actor}} · {{$rate->created}}</td></tr>
@endforeach</tbody></table></div></section>


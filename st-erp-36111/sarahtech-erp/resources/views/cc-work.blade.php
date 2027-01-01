<div class="cc">
@if($page==='performance')
@include('cc-journal')
@elseif($page==='valuation_usd')
@include('cc-report')
@elseif($page==='matching')
<section class="panel">
<div class="section-head"><h2>الإرسال وتأكيد الاستلام</h2>@if($write)<a href="{{$base}}/new?type=send" class="btn">إرسال جديد</a>@endif</div>
<p>اعتماد الإرسال يتيح تأكيد المبلغ الفعلي للطرف الآخر. يُراجع قيد الاستلام مستقلًا. سجّل الرسوم بإذن منفصل يحمل مرجعًا مرتبطًا بالتحويل.</p>
<div class="scroll"><table><thead><tr><th>المرجع</th><th>من ← إلى</th><th>الحركة</th><th>إرسال</th><th>استلام</th><th>الحالة</th><th>فرق USD</th></tr></thead><tbody>
@forelse($flow->transfers() as $tr)
<tr><td>{{$tr['send']->ref}}<br>{{$tr['send']->day}}</td><td>{{$tr['source']}} ← {{$tr['send']->peer}}</td><td>{{['goods'=>'بضاعة','cash'=>'نقدية','custody'=>'عهدة'][$tr['a']['medium']]}} {{$tr['a']['sku']??''}} {{$tr['a']['qty']??''}}</td>
<td>{{$tr['a']['amount']}} {{$tr['a']['currency']}}<br>{{$money($tr['sent'])}} USD</td><td>{{$tr['received']->day??'—'}}<br>{{$tr['bdy']['qty']??''}} {{$tr['bdy']['amount']??''}} {{$tr['bdy']['currency']??''}}</td>
<td>{{$tr['state']}}
@if(!$tr['received']&&$tr['to']===$slug&&$flow->can($tr['id'],'enter','receive'))
<a class="btn quiet" href="{{$base}}/new?{{http_build_query(['type'=>'receive','center'=>$tr['id'],'ref'=>$tr['send']->ref,'peer'=>$tr['source'],'medium'=>$tr['a']['medium'],'sku'=>$tr['a']['sku']??null])}}">تأكيد الاستلام</a>@endif</td>
<td>{{$tr['actual']===null?'—':$money($tr['actual']-$tr['sent'])}}</td></tr>
@empty<tr><td colspan="7">لا توجد تحويلات مرحّلة.</td></tr>@endforelse
</tbody></table></div></section>
@else
@php
$prepared=\App\CenterSystem::exists($db);
$centers=\App\LocalBooks::centers($db);
$owner=$user->owner;
$pick=(string)(int)request('card',0);
$editCard=$flow->cards[$pick]??[];
$chart=$flow->chart;
@endphp
<div class="cc-head"><h2>{{$branch->name}} · {{$branch->currency}} / USD</h2>
<p>{{!$prepared?'١ · مراجعة البيانات والنسخ الاحتياطي':($flow->active?'المراجعة قبل الترحيل مفعّلة':'٢ · راجع البطاقات والتبعية ثم فعّل المراجعة')}}</p></div>
@if($owner)
<section class="panel">
<div class="cc-row">@foreach(['documents'=>'مستند','entries'=>'سطر قيد','entities'=>'سجل أساسي'] as $tab=>$txt)<span class="cc-pill">{{$db->table($tab)->count()}} {{$txt}}</span>@endforeach
<span class="cc-pill">{{count($centers)}} مركز</span><span class="cc-pill">{{count($chart->nodes)}} حساب ومجموعة</span>
@foreach($db->table('documents')->distinct()->pluck('currency') as $cur)<bdi>{{$cur}}</bdi>@endforeach</div>
<p>تحتفظ الحركة القديمة بتاريخها وأرقامها وتوزيعها. ربط سجل أساسي لا يغيّر فترات سابقة ولا يضيف معاملًا افتراضيًا.</p>
@if(!$prepared)
<form action="{{$base}}/cc-config" method="post">@csrf<input type="hidden" name="op" value="prepare">
<label class="cc-check"><input type="checkbox" required name="confirm" value="1">راجعت المنشأة وأريد إنشاء نسخة متحقق منها قبل التجهيز.</label><button>حفظ النسخة وتجهيز المراكز</button></form>
@else
<small>نسخة الأمان <bdi>{{$db->table('cc_state')->value('snapshot')}}</bdi></small>
@endif</section>
@endif
@if($prepared)
@if($owner)
@include('organization')
@include('fund-routes')
@endif
<section class="panel"><div class="section-head"><h2>دليل المراكز</h2>@if($owner)<a class="btn quiet" href="?card=0#card-edit">إضافة مركز</a>@endif</div>
<div class="scroll"><table><thead><tr><th>الرمز</th><th>المركز</th><th>المسؤول</th><th>المحلية</th><th>معامل اليوم</th><th>عملات الحركة</th><th>الرئيسية</th></tr></thead><tbody>
@foreach($centers as $cid=>$row)
@php($card=$flow->allowed[$cid]??null)
@continue(!$owner&&!$card)
<tr><td><bdi>{{\App\CenterSystem::name($cid)}}</bdi></td><td>@if($owner)<a href="?card={{$cid}}#card-edit">{{$row->name}}</a>@else {{$row->name}} @endif<br>{{!$card?'بحاجة إلى بطاقة':($row->active?'نشط':'متوقف')}}</td>
<td>{{$card['lead']??'—'}}<br>{{$card['site']??''}}</td><td>{{$card['local']??'—'}}</td><td>{{$card?(\App\CenterSystem::rates($db,$cid,$card,date('Y-m-d'))[$card['local']]['rate']??'يُستكمل'):'—'}}</td><td>{{implode(' · ',$card['units']??[])}}</td><td>USD</td></tr>
@endforeach
</tbody></table></div></section>
@if($owner)
<details class="panel" id="card-edit" @if(request()->has('card')||!$flow->cards) open @endif><summary>{{$pick?'تعديل بطاقة المركز · '.\App\CenterSystem::name($pick):'إنشاء بطاقة برمز تلقائي'}}</summary>
<form method="post" action="{{$base}}/cc-config">@csrf<input type="hidden" name="op" value="card">
<input type="hidden" name="stamp" value="{{hash('sha256',\App\CenterSystem::json([$flow->cards,$centers]))}}">
<input type="hidden" name="center" value="{{$pick?:''}}">
<div class="cc-grid">
<label>اسم المركز<input required name="name" maxlength="80" value="{{old('name',$centers[$pick]->name??'')}}"></label>
<label>النوع<select name="kind">@foreach(['workshop'=>'ورشة','pos'=>'نقطة بيع','hq'=>'الإدارة العليا · EGP'] as $k=>$v)<option value="{{$k}}" @selected(($editCard['kind']??'')===$k)>{{$v}}</option>@endforeach</select></label>
<label>الموقع<input required name="site" value="{{old('site',$editCard['site']??'')}}"></label>
<label>المسؤول<input required name="lead" value="{{old('lead',$editCard['lead']??'')}}"></label>
<label>تاريخ بدء العمل<input required type="date" name="start" value="{{old('start',$editCard['start']??'')}}"></label>
<label>الحالة<select name="active"><option value="1">نشط</option><option value="0" @selected(($editCard['active']??'1')==='0')>موقوف</option></select></label>
</div>
<h3>عملات المركز · التقييم بالدولار دائمًا</h3>
<div class="cc-row"><span class="cc-pill">USD × 1</span>
@if($branch->currency!=='USD')<label class="cc-check"><input type="checkbox" name="local" value="1" @checked(!$editCard||in_array($branch->currency,$editCard['units']))>المحلية {{$branch->currency}}</label>@endif
@if($branch->currency!=='EGP')<label class="cc-check"><input type="checkbox" name="egypt" value="1" @checked(in_array('EGP',$editCard['units']??[]))>جنيه مصري EGP</label>@endif
<label>عملة مستقبلية اختيارية<input dir="ltr" placeholder="EUR" name="future" maxlength="3" pattern="[A-Z]{3}" value="{{$editCard['future']??''}}"></label></div>
<h3>تفويض العاملين</h3>
<p>المالك مخوّل تلقائيًا. اختر مستخدمًا ثانيًا على الأقل. صلاحية القوائم الكاملة تكشف بيانات المنشأة التاريخية وجميع مراكزها عند منحها في كل البطاقات.</p>
@foreach(\Illuminate\Support\Facades\DB::table('grants as g')->join('staff as s','s.id','=','g.staff_id')->where('g.branch',$slug)->get(['s.id','s.login','g.role','s.active']) as $person)
<div class="cc-row"><label>{{$person->login}} · {{config('erp.roles')[$person->role]}}<select name="people[{{$person->id}}]"><option value="">دون وصول</option>
@foreach(\App\CenterSystem::DUTIES as $key=>$cap)@continue($person->role==='viewer'&&$key!=='read')
<option value="{{$key}}" @selected(($editCard['people'][$person->id]??null)===$key)>{{$cap}}</option>@endforeach</select></label>
<label class="cc-check"><input type="checkbox" name="whole[]" value="{{$person->id}}" @checked(in_array($person->id,$editCard['whole']??[]))>قوائم المنشأة الكاملة</label></div>
@endforeach
<a href="{{$base}}/admin">إدارة المستخدمين</a>
<h3>الحسابات التفصيلية المسموحة</h3><p>حدّد طرفي الحركة بما فيهما النقدية وحسابات العملاء أو الموردين والمخزون عند الحاجة.</p>
<div class="cc-row"><input type="search" placeholder="ابحث بالاسم أو الرقم" oninput="document.querySelectorAll('#gls label').forEach(el=>el.hidden=!el.textContent.includes(this.value))">
<button type="button" class="quiet" onclick="document.querySelectorAll('#gls label:not([hidden]) input').forEach(i=>i.checked=true)">تحديد الظاهر</button><button type="button" class="quiet" onclick="document.querySelectorAll('#gls label:not([hidden]) input').forEach(i=>i.checked=false)">مسح الظاهر</button></div>
<div class="cc-list" id="gls">
@foreach($chart->nodes as $gl=>$node)@continue(!$node['active']||$node['group']||$node['archive'])
<label class="cc-check"><input type="checkbox" name="accounts[]" value="{{$gl}}" @checked(in_array($gl,old('accounts',$editCard['accounts']??[])))>{{$gl}} · {{$node['name']}}</label>
@endforeach</div><button>حفظ البطاقة</button></form></details>
@php($orphans=$db->table('entities')->whereNotIn('id',$db->table('cc_links')->select('entity'))->orderBy('kind')->orderBy('id'))
<details class="panel"><summary>مراجعة التبعية · {{$orphans->count()}} سجل بانتظار الربط</summary>
<form method="post" action="{{$base}}/cc-config">@csrf<input type="hidden" name="op" value="assign">
<label>المركز<select name="center" required><option value="">اختر المركز</option>@foreach($flow->cards as $cid=>$card)<option value="{{$cid}}">{{$card['name']}}</option>@endforeach</select></label>
<p>حدّد السجلات بعد التأكد من تبعيتها. تبقى السجلات غير المحسومة خارج خيارات الإدخال.</p>
<div class="cc-list">@foreach($orphans->limit(500)->get() as $e)<label class="cc-check"><input type="checkbox" name="ids[]" value="{{$e->id}}">{{config('erp.kinds')[$e->kind]??$e->kind}} · {{$e->name}} · {{$e->code}}</label>@endforeach</div>
<button>اعتماد التبعية للمحدد</button></form></details>
@endif
<section class="panel"><h2>تقرير الورشة · سجل المعاملات</h2>
<form method="post" action="{{$base}}/cc-config">@csrf<input type="hidden" name="op" value="rate">
<div class="cc-grid"><label>المركز<select required name="center"><option value="">اختر</option>@foreach($flow->allowed as $cid=>$card)<option value="{{$cid}}">{{$card['name']}}</option>@endforeach</select></label>
<label>العملة<select name="unit" required>@foreach($flow->currencies as $unit)@if($unit!=='USD')<option>{{$unit}}</option>@endif @endforeach</select></label>
<label>وحدات مقابل دولار<input required name="rate" inputmode="decimal"></label><label>مرجع التقرير<input name="ref" required maxlength="80"></label>
@foreach(['start'=>'بداية الفترة','finish'=>'نهاية الفترة','effective'=>'تاريخ السريان'] as $key=>$caption)<label>{{$caption}}<input name="{{$key}}" required type="date"></label>@endforeach
<label>سبب التصحيح عند التداخل<input name="reason"></label></div><button>حفظ إصدار المعامل</button></form>
<div class="scroll"><table><thead><tr><th>المركز</th><th>التقرير</th><th>المعامل</th><th>الفترة</th><th>السريان</th><th>المستخدم والوقت UTC</th></tr></thead><tbody>
@foreach($db->table('cc_rates')->whereIn('center',array_keys($flow->allowed))->orderByDesc('id')->get() as $rate)
<tr><td>{{$flow->allowed[$rate->center]['name']}}</td><td>#{{$rate->id}} · {{$rate->ref}}<br>{{$rate->reason}}</td><td>{{$rate->rate}} {{$rate->unit}}</td><td>{{$rate->start}} ← {{$rate->finish}}</td><td>{{$rate->effective}}</td><td>{{$rate->actor}} · {{$rate->created}}</td></tr>
@endforeach</tbody></table></div></section>
@if(!$flow->active&&$owner)
<form class="panel" method="post" action="{{$base}}/cc-config">@csrf<input type="hidden" name="op" value="enable">
<label class="cc-check"><input required name="confirm" value="1" type="checkbox">راجعت البطاقات والصلاحيات والحسابات. تظل البيانات غير المرتبطة محجوبة عن الإدخال.</label><button>نسخ احتياطي وتفعيل المراجعة للمنشأة</button></form>
@endif
@endif
@endif
</div>

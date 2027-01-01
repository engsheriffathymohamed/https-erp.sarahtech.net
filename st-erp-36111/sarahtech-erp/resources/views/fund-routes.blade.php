@php
$routes=\App\TreasuryRoutes::list($flow->slug);
$routeStamp=hash('sha256',\App\CenterSystem::json([$routes,$chart->revision]));
$routeCard=(string)(int)request('routing',array_key_first($flow->cards)??0);
$routeProfile=$flow->cards[$routeCard]??null;
$funds=$db->table('entities')->whereIn('kind',['cash','bank'])->orderBy('name')->get()->filter(fn($e)=>($flow->links[$e->id]??null)===$routeCard);
$history=\App\FxLines::history($db);
$mapped=[];
foreach($routes as $route)$mapped[$route->entity][$route->unit]=$route->gl;
@endphp
<details id="fund-routes" class="panel" @if(request()->has('routing')||session('ok')||$errors->any()) open @endif>
<summary>توجيه الخزائن والبنوك · {{count($routes)}} رابط في المنشأة</summary>
<p>لكل عهدة عملة واحدة تثبت بعد أول ترحيل. إذا رغبت في حسابات منفصلة فبعد تحويل الخزائن أو البنوك إلى مجموعة، أضف حسابًا تفصيليًا لكل عملة في <a href="{{$base}}/chart">شجرة الحسابات</a> ثم فعّله في بطاقة المركز. يتوقف ترحيل العهدة بهذه العملة حتى يكتمل الربط.</p>
<div class="cc-row">@foreach($flow->cards as $cid=>$c)<a class="cc-pill" href="?routing={{$cid}}#fund-routes" @if($routeCard==$cid) aria-current="true" @endif>{{$routeCard==$cid?'✓ ':''}}{{$c['name']}}</a>@endforeach</div>
@if(!$routeProfile || !$funds->count())<p>أنشئ البطاقة واربط بها خزينة أو حسابًا بنكيًا أولًا.</p>
@else
<h3>{{$routeProfile['name']}} · <a href="?card={{$routeCard}}#card-edit">تعديل البطاقة</a></h3>
@foreach($funds as $fund)
@php
$rootCode=$fund->kind==='cash'?'110101':'110102';
$choices=array_filter($routeProfile['accounts'],fn($gl)=>strlen($gl)>=6 && str_starts_with($gl,$rootCode) && !empty($chart->nodes[$gl]['active']) && !$chart->nodes[$gl]['group'] && !$chart->nodes[$gl]['archive']);
@endphp
<h4>{{$fund->name}} · {{$chart->nodes[$rootCode]['name']}}</h4>
@php($used=array_keys($history[$fund->id]??[]))
@if(count($used)>1)
<p>عهدة تاريخية متعددة العملات ({{implode(' · ',$used)}}). أنشئ عهدة مستقلة لكل عملة قبل أي حركة جديدة وراجع أرصدة الافتتاح دون تكرارها.</p>
@continue
@endif
@if(!$chart->nodes[$rootCode]['group'])
<p>الحساب الحالي <bdi>{{$rootCode}}</bdi> تفصيلي، ويستمر استخدامه مباشرة. <a href="{{$base}}/chart?edit={{$rootCode}}#account-editor">مراجعة نوع الحساب</a></p>
@endif
@if(!$choices)
<p>لا توجد حسابات تفصيلية مفعلة لهذه العهدة. <a href="{{$base}}/chart?parent={{$rootCode}}#account-editor">إضافة حساب</a></p>
@else
@foreach($routeProfile['units'] as $unit)
@php($assigned=$mapped[$fund->id][$unit]??'')
@continue(!$assigned&&(($used&&$unit!==$used[0])||!empty($mapped[$fund->id])))
<form class="cc-row" method="post" action="{{$base}}/fund-route">@csrf
<input type="hidden" name="stamp" value="{{$routeStamp}}"><input type="hidden" name="center" value="{{$routeCard}}">
<input type="hidden" name="entity" value="{{$fund->id}}"><input type="hidden" name="unit" value="{{$unit}}">
<label style="min-width:0;flex:1 1 240px">{{$unit}} · {{$assigned?'مرتبط':'بانتظار التوجيه'}}
<select name="gl" required style="width:100%"><option value="">اختر حساب الترحيل</option>
@foreach($choices as $gl)<option value="{{$gl}}" @selected($assigned===$gl)>{{$gl}} · {{$chart->nodes[$gl]['name']}}</option>@endforeach
@if($assigned)<option value="remove">إلغاء الربط وإيقاف الترحيل بهذه العملة</option>@endif
</select></label><button>حفظ توجيه {{$unit}}</button></form>
@endforeach
@endif
@endforeach
@endif
</details>

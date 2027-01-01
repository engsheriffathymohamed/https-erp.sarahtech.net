@include('head')
@php
$money=fn($n)=>App\Reports::money((int)$n);
$currencies=$flow->currencies??array_unique([$branch->currency,'USD']);
$icons=[
'workshops'=>'M3 11V5l9-3 9 3v16H3zM7 21V10h10v11M7 14h10M7 17h10',
'performance'=>'M3 19h18M6 15v-4m6 4V5m6 10V8M3 19V4',
'matching'=>'M3 7h17l-4-4m4 14H3l4 4M16 12l4-5M7 12l-4 5',
'valuation_usd'=>'M20 12a8 8 0 1 1-16 0 8 8 0 0 1 16 0M15 8h-4a2 2 0 0 0 0 4h2a2 2 0 1 1 0 4H9M12 6v2m0 8v2',
'guide'=>'M4 3h13a3 3 0 0 1 3 3v15H6a2 2 0 0 1-2-2V3z M4 18h16 M9 8h6 M9 12h4',
'dashboard'=>'M3 3h7v7H3z M14 3h7v7h-7z M3 14h7v7H3z M14 14h7v7h-7z',
'catalog'=>'M4 4h16v16H4z M4 9h16 M10 9v11',
'new'=>'M12 4v16 M4 12h16',
'documents'=>'M5 3h10l4 4v14H5z M9 11h6 M9 15h6 M14 3v5h5',
'inventory'=>'M3 7l9-4 9 4v10l-9 4-9-4z M3 7l9 5 9-5 M12 12v9 M8 5l9 4',
'accounts'=>'M4 18h16 M5 14V8 M12 14V3 M19 14v-4',
'cash'=>'M3 6h18v13H3z M3 10h18 M7 15h3',
'journal'=>'M4 4h16v16H4z M8 4v16 M12 9h4 M12 13h4',
'dues'=>'M3 5h18v16H3z M3 10h18 M8 3v4 M16 3v4 M8 15h3',
'settings'=>'M3 7h18 M3 17h18 M7 4v6 M17 14v6',
'income_statement'=>'M3 19h18M4 15l5-6 4 4 7-9M15 4h5v5',
'position'=>'M3 9l9-6 9 6zM5 12v6M12 12v6M19 12v6M3 21h18',
'cashflows'=>'M4 7h16l-4-4M20 17H4l4 4M5 12h14',
'valuation'=>'M3 7l9-4 9 4v10l-9 4-9-4zM3 7l9 5 9-5M12 12v9',
'assets'=>'M3 21h18M5 21V5l10-2v18M15 10h4v11M8 8h3M8 13h3',
'exchange'=>'M4 8h16l-3-4M20 16H4l3 4',
'centers'=>'M3 4h18v5H3zM3 15h7v5H3zM14 15h7v5h-7zM12 9v3M6 15v-3h12v3',
'consolidated'=>'M3 20V9h4v11zM10 20V3h4v17zM17 20v-6h4v6z',
'closing'=>'M4 4h16v16H4zM8 9h8M8 13h8M8 17h5',
'annual'=>'M4 20V5h16v15zM9 5v15M15 5v15M4 10h16',
'finsetup'=>'M3 7h18 M3 17h18 M7 4v6 M17 14v6',
'trial'=>'M4 20h16M12 4v16M3 7h18M3 7l-2 7h6L3 7M21 7l-4 7h6l-2-7',
'ledger'=>'M12 6Q7 3 2 5V19Q7 17 12 20Q17 17 22 19V5Q17 3 12 6V20 M5 9H9 M15 9H19 M5 13H9 M15 13H19',
'chart'=>'M8 3h8v5H8z M12 8v5 M5 17v-4h14v4 M2 17h6v4H2z M16 17h6v4h-6z',
'backups'=>'M4 6c0-5 16-5 16 0s-16 5-16 0v12c0 5 16 5 16 0V6M4 12c0 5 16 5 16 0',
'owner'=>'M12 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8z M4 21v-1a8 6 0 0 1 16 0v1',
'admin'=>'M12 2l8 4v6q0 6-8 10-8-4-8-10V6z M9 12l2 2 4-5',
'history'=>'M3 12a9 9 0 1 0 2-6 M3 3v5h5 M12 7v6l3 2',
'print'=>'M6 8V3h12v5 M6 17H3V9h18v8h-3 M6 14h12v7H6z M17 11h1',
'logout'=>'M10 4H4v16h6 M9 12h12 M16 7l5 5-5 5',
'branch'=>'M3 21h18 M5 21V5l10-2v18 M15 10h4v11 M9 8h2 M9 12h2 M9 16h2',
'sales'=>'M3 17l7-7 4 4 7-9 M15 5h6v6',
'purchases'=>'M2 3h3l3 13h11l2-9H6 M10 20h.01 M18 20h.01',
'due'=>'M15 21a7 7 0 0 0-14 0 M8 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8 M16 4a4 4 0 0 1 0 8 M17 15q5 0 5 6',
'filter'=>'M3 5h18l-7 8v6l-4 2v-8z',
'overview'=>'M3 20V9h4v11z M10 20V3h4v17z M17 20v-8h4v8z'];
$branchList=$range->group;
$allBranches=$range->group;
$custom=isset($combined)||isset($notice);
$reportMeta=null;
if(!$custom){
if(in_array($page,['trial','ledger'],true)){
    $reportMeta=$page==='trial'?$trial->period:$book->filters;
    $reportMeta['basis']='قيود مرحّلة';
}elseif($page==='chart'){
    $reportMeta=['from'=>'','to'=>$until,'currency'=>$currency,'basis'=>'أرصدة الدليل'];
}elseif($page==='centers'){
    $reportMeta=compact('from','to','currency')+['basis'=>'توزيع الحركات على المراكز'];
}elseif(in_array($page,['documents','cash','accounts','inventory'],true) && isset($rows)){
    $reportMeta=['from'=>request('from'),'to'=>request('to')?:'آخر حركة','currency'=>$page==='inventory'?'':(request('currency')?:'كل عملة على حدة'),'basis'=>$page==='inventory'?'كميات المخزون':'حركات مرحّلة'];
}elseif(in_array($page,['income_statement','position','cashflows','valuation','assets','exchange','annual','consolidated'],true)){
    $reportMeta=['from'=>$from,'to'=>$to,'currency'=>$unit,'basis'=>$page==='consolidated'?'تجميع أولي للمراجعة':'مسودة بعد تسويات العرض'];
}
}
@endphp
<body data-page="{{$page}}">
<a href="#main" class="skip">انتقل إلى المحتوى</a>
<div id="shade" hidden></div>
<aside id="side" aria-label="قائمة النظام">
<button id="close-menu" type="button" aria-label="إغلاق القائمة">×</button>
@include('brand')
<div class="menu-search" hidden>
<svg aria-hidden="true" viewBox="0 0 24 24"><circle cx="10" cy="10" r="7"/><path d="M15 15l6 6"/></svg>
<input type="search" placeholder="ابحث عن شاشة" aria-label="البحث في الشاشات المتاحة" aria-controls="app-links" autocomplete="off">
<small hidden role="status">لا توجد شاشة بهذا الاسم</small>
</div>
@php($activeSection='المستندات')
@php($visiblePages=[])
<nav id="app-links" aria-label="جميع الشاشات">
@foreach(['العمل اليومي'=>['dashboard','new','documents','catalog','workshops','currency_rates','matching','journal','performance','guide'],'التقارير'=>['inventory','accounts','cash','ledger','chart','valuation_usd','trial','dues'],'القوائم المالية'=>['income_statement','position','cashflows','valuation','assets','exchange','centers','annual','closing','finsetup','consolidated'],'الإدارة'=>['history','settings','overview','admin','backups','owner']] as $section=>$pages)
@continue($section==='القوائم المالية' && (!($financial??true)||!empty($queueOnly)))
@if($section!=='الإدارة'||$manage)<small>{{$section}}</small>@endif
@foreach($pages as $p)
@continue((!($financial??true)||!empty($queueOnly)) && in_array($p,['chart','ledger','trial','valuation_usd']))
@continue($p==='journal'&&!$financial&&empty($flow->active))
@continue($p==='currency_rates'&&(!isset($flow)||!\App\CenterSystem::exists($db)))
@continue($p==='workshops'&&(!$user->owner&&$role!=='manager'||!isset($flow)))
@continue(in_array($p,['performance','matching','valuation_usd'])&&empty($flow->active))
@continue(!empty($flow->limited)&&(!$flow->whole()&&isset(\App\FinancePages::PAGES[$p])||in_array($p,['settings','history'])))
@continue(!empty($queueOnly)&&in_array($p,['chart','ledger','trial','valuation_usd']))
@continue(($p==='new'&&!$write)||(in_array($p,['history','settings','finsetup'])&&!$manage)||(in_array($p,['admin','overview','backups','owner','consolidated'])&&!$user->owner))
@php($visiblePages[$p]=$titles[$p])
@if($page===$p)@php($activeSection=$section)@endif
<a @if($page===$p) aria-current="page" @endif class="{{$page===$p?'on':''}}" href="{{$base}}/{{$p}}"><svg viewBox="0 0 24 24"><path d="{{$icons[$p]??$icons['documents']}}"/></svg>{{$titles[$p]}}</a>
@endforeach
@endforeach
</nav>
<div class="status"><i></i> نظام الفروع الموحد</div>
</aside>
<div class="shell"><header>
<button class="quiet menu" type="button" aria-label="القائمة" id="menu" aria-controls="side" aria-expanded="false"><svg viewBox="0 0 24 24"><path d="M3 5h18M3 12h18M3 19h18"/></svg></button>
<label class="switch" title="نطاق العمل الحالي"><svg viewBox="0 0 24 24"><path d="{{$icons['branch']}}"/></svg><select id="branch" aria-label="نطاق العمل الحالي">
@php($category='')
@foreach($range->options as $key=>[$sectionName,$caption,$targetBranch])
@if($key==='all')
<option value="{{$range->url($key,$page)}}" @selected($key===$range->key)>{{$caption}}</option>
@else
@if($category!==$sectionName)
@if($category!=='')</optgroup>@endif
<optgroup label="{{$sectionName}}">
@php($category=$sectionName)
@endif
<option value="{{$range->url($key,$page)}}" @selected($key===$range->key)>{{$caption}}</option>
@endif
@endforeach
@if($category!=='')</optgroup>@endif
</select></label>
<button hidden type="button" id="jump-open" aria-haspopup="dialog"><svg aria-hidden="true" viewBox="0 0 24 24"><circle cx="10" cy="10" r="6.5"/><path d="m15 15 6 6"/></svg><span>انتقل إلى شاشة</span><kbd dir="ltr">Ctrl K</kbd></button><span class="grow"></span><a href="{{$base}}/guide" aria-label="دليل الاستخدام" title="دليل الاستخدام" style="display:grid;place-items:center;min-width:38px;min-height:44px"><svg aria-hidden="true" viewBox="0 0 24 24"><path d="{{$icons['guide']}}"/></svg></a><div class="avatar" aria-hidden="true">{{mb_substr($user->login,0,1)}}</div><div class="identity"><strong>{{$user->login}}</strong><small>{{$user->owner?'مالك النظام':config('erp.roles')[$role]}}</small></div>
<form action="{{url('/logout')}}" method="post">@csrf<button type="submit" class="quiet logout" aria-label="تسجيل الخروج"><svg viewBox="0 0 24 24"><path d="{{$icons['logout']}}"/></svg><span>خروج</span></button></form>
</header>
<dialog id="jump" aria-labelledby="jump-title" dir="rtl">
<div class="jump-head"><strong id="jump-title">الانتقال السريع</strong><button type="button" aria-label="إغلاق" class="quiet">×</button></div>
<input type="search" placeholder="ابحث باسم الشاشة" aria-label="اسم الشاشة" autocomplete="off" autofocus>
<nav aria-label="نتائج البحث"></nav><p role="status" hidden>لا توجد شاشة مطابقة.</p>
</dialog>
<main id="main" tabindex="-1">
<div class="title"><div class="page-lead">
<span class="page-icon"><svg aria-hidden="true" viewBox="0 0 24 24"><path d="{{$icons[$page]??$icons['documents']}}"/></svg></span>
<div><p class="eyebrow">{{$activeSection}}<span> / </span>{{$range->label}}</p><h1>{{$title}}</h1></div></div>
<div class="actions">
<time class="page-date" datetime="{{now()->toDateString()}}"><svg aria-hidden="true" viewBox="0 0 24 24"><path d="M4 6h16v15H4z M8 3v5 M16 3v5 M4 11h16"/></svg>{{now()->locale('ar')->translatedFormat('j F Y')}}</time>
@if(!$branchList && $write && $page==='dashboard' && !empty($flow->active))<a class="btn primary-create" href="{{$base}}/new"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="{{$icons['new']}}"/></svg>تسجيل حركة</a>@endif
@if(!$custom&&in_array($page,['chart','ledger']))
<a class="btn quiet" href="{{$base}}/trial?{{http_build_query($page==='ledger'?array_intersect_key($book->filters,array_flip(['from','to','currency','center'])):$params)}}">ميزان المراجعة</a>
@endif
@if(!in_array($page,['admin','settings','new','catalog','backups','owner']))<button type="button" class="quiet print" data-print aria-label="طباعة"><svg viewBox="0 0 24 24"><path d="{{$icons['print']}}"/></svg><span>طباعة</span></button>@endif
@if(!$custom && $write && in_array($page,['documents','inventory','cash','accounts','dues','catalog']))
@php($primaryType=match($page){'inventory'=>'stock','cash','dues'=>'receipt',default=>'sale'})
<a class="btn" href="{{$base}}/new?type={{$primaryType}}"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="{{$icons['new']}}"/></svg>{{ $types[$primaryType] ?? 'فاتورة مبيعات' }}</a>
@endif
</div></div>
@if($reportMeta)
<div class="report-meta" role="group" aria-label="نطاق التقرير">
<strong>{{$reportMeta['basis']}}</strong>
<span>{{$page==='consolidated'?'المجموعة':$branch->name}}</span>
@if(!in_array($page,['position','valuation','chart'],true))<span>من <bdi>{{$reportMeta['from']?:'بداية السجل'}}</bdi></span>@endif
<span>حتى <bdi>{{$reportMeta['to']}}</bdi></span>
@if($reportMeta['currency'])<span>عملة العرض <bdi>{{$reportMeta['currency']}}</bdi></span>@endif
</div>
@endif
@include('messages')
@if($user->owner && in_array($page,['dashboard','backups','admin'],true) && ($vaultWarning=\App\BackupVault::warning()))
<p class="error" role="alert">{{$vaultWarning}} <a href="{{$base}}/backups">مراجعة النسخ الاحتياطي</a></p>
@endif
@if(session('rangeLost'))<p role="alert" class="error">تغيرت صلاحيات النطاق أو حالته. عُرضت المنشأة المصرّح بها.</p>@endif
@if($branchList||$range->center!==null)
<div class="report-meta" role="note"><strong>نطاق العمل · {{$range->label}}</strong>
@if(!$custom&&($branchList||!in_array($page,['catalog','new','detail','journal','performance','matching','dues','currency_rates'])))
<span>هذه الشاشة لا تدعم تجميع المراكز. تظل بياناتها وإعداداتها في نطاقها الأصلي · {{$branch->name}}. اختر منشأة للعمليات المالية.</span>
@endif
<a href="{{$range->url('b:'.$slug,$page)}}">العودة إلى نطاق المنشأة</a></div>
@endif
@if(!isset($combined))
@include('cc-banner')
@if(in_array($page,['workshops','new','dashboard'])&&($user->owner||$write))
@php($gaps=$range->issues())
@if($gaps)
<details class="panel" @if(!$flow->active||$page==='workshops') open @endif><summary>مراجعة التجهيز · {{count($gaps)}}</summary>
<ul>@foreach($gaps as $gap)<li>{{$gap}}</li>@endforeach</ul>
@if($user->owner)<a href="{{$base}}/workshops">بطاقات المراكز والتوجيه</a>@endif
</details>
@endif
@endif
@endif
@if(isset($combined))
@if($page==='journal'&&$range->center!==null)@include('cc-journal')<h2>القيود المرحّلة</h2>@endif
@include('scope-book')
@elseif(isset($notice))
<section class="panel"><p role="status">{{$notice}}</p><a href="{{$base}}/documents">المستندات</a></section>
@else
@if(empty($queueOnly) && $page!=='dashboard')@include('shortcuts')@endif
@if($branchList&&in_array($page,['new','journal','catalog','closing','finsetup','detail']))
<p class="hint">اختر منشأة أو بطاقة تشغيل لمتابعة الإدخال. التجميع للعرض فقط.</p>
<fieldset disabled style="border:0;margin:0;padding:0;min-width:0">
@endif
@if(isset($flow)&&isset(\App\CenterSystem::PAGES[$page]))
@include('cc-work')
@elseif(!empty($flow->active)&&$page==='new')
@include('cc-entry')
@elseif(!empty($queueOnly))
@include('cc-journal')
@elseif(isset(\App\FinancePages::PAGES[$page]))
@include('finance')
@elseif($page==='centers')
@include('centers')
@elseif($page==='trial')
@include('trial')
@elseif($page==='ledger')
@include('ledger')
@elseif($page==='chart')
@include('chart')
@elseif($page==='guide')
@include('guide')
@elseif($page==='backups')
@include('backups')
@elseif($page==='owner')
@include('owner')
@elseif($page==='dashboard')
@include('dashboard')
@elseif($page==='new')
@include('new')
@elseif($page==='catalog')
@isset($cat)
@include('catalog')
@else
<div class="tabs">@foreach($kinds as $k=>$label)<a href="?kind={{$k}}" class="{{$kind===$k?'on':''}}">{{$label}} ({{$entities->where('kind',$k)->count()}})</a>@endforeach</div>
@if($write)<form action="{{$base}}/entity" method="post" class="panel grid">@csrf<input type="hidden" name="kind" value="{{$kind}}">
<label>الاسم<input required name="name" maxlength="150" value="{{old('name')}}"></label><label>الرمز<input name="code" value="{{old('code')}}"></label><label>الهاتف<input type="tel" name="phone" value="{{old('phone')}}"></label><button>إضافة السجل</button></form>@endif
<div class="panel"><h2>{{$kinds[$kind]}}</h2><div class="scroll"><table><thead><tr><th>رقم</th><th>الاسم</th><th>الرمز</th><th>الهاتف</th><th>أضافه</th></tr></thead>
<tbody>@forelse($entities->where('kind',$kind) as $e)<tr><td>{{$e->id}}</td><td>{{$e->name}}</td><td>{{$e->code}}</td><td>{{$e->phone}}</td><td>{{$e->actor}}</td></tr>@empty<tr><td colspan="5" class="empty">لا توجد سجلات في هذه الفئة.</td></tr>@endforelse</tbody></table></div></div>
@endisset
@elseif($page==='detail')
@if(!empty($flow->active))
@php($info=$db->table('cc_queue')->where('doc',$doc->id)->first())
@endif
@include('detail')
@elseif(in_array($page,['settings','admin','overview']))
@include('manage')
@else
@if($page==='journal'&&!empty($flow->active))@include('cc-journal')<h2>القيود المرحّلة</h2>@endif
@if($page==='dues')<p class="panel">عند ظهور «راجع التخصيص» افتح رقم الفاتورة لربط السندات والخصومات قبل المطالبة. الرصيد غير المخصص معروض للطرف والعملة، ولا يُجمع عبر الأقساط.</p>@endif
<button class="quiet filter-toggle" type="button" aria-expanded="true" aria-controls="filters"><svg viewBox="0 0 24 24"><path d="{{$icons['filter']}}"/></svg>البحث والتصفية</button>
<form class="panel grid filter" id="filters" method="get">
@if($page==='journal')

<a class="btn quiet" href="{{$base}}/ledger?{{http_build_query(request()->only('from','to','gl','currency'))}}">فتح دفتر الأستاذ</a>
<label>الحساب المحاسبي<select name="gl"><option value="">كل الحسابات</option>
@foreach((new \App\Chart)->nodes as $gl)<option value="{{$gl['code']}}" @selected(request('gl')===$gl['code'])>{{$gl['code']}} · {{$gl['name']}}</option>@endforeach
</select></label>
@endif
<label>من تاريخ<input type="date" name="from" value="{{request('from')}}"></label>
<label>إلى تاريخ<input type="date" name="to" value="{{request('to')}}"></label>
@if(!in_array($page,['inventory','history']))<label>العملة<select name="currency"><option value="">الكل</option>@foreach($currencies as $c)<option @selected(request('currency')===$c)>{{$c}}</option>@endforeach</select></label>@endif
@if($page!=='history')<label>تحديد السجل<select name="entity"><option value="">الكل</option>
@foreach($entities as $e)
@continue(!in_array($e->kind,match($page){'inventory'=>['store','item'],'cash'=>['cash','bank'],'documents','dues'=>['customer','rep','supplier'],default=>['customer','rep','supplier','cash','bank','employee']}))
<option value="{{$e->id}}" @selected(request('entity')==$e->id)>{{$e->name}} · {{$kinds[$e->kind]}}{{$e->code!==null && $e->code!==''?' · '.$e->code:''}}</option>@endforeach</select></label>@endif
<label>بحث<input type="search" name="q" value="{{request('q')}}" placeholder="ابحث في النتائج"></label>
<div class="actions"><button>تطبيق</button><a class="btn quiet" href="{{$base}}/{{$page}}">مسح</a><button name="export" value="1" class="quiet">تصدير CSV</button></div></form>
<section class="panel records"><div class="section-head"><h2>{{$title}}</h2><span class="count-chip">{{count($rows)}} سجل</span></div><div class="scroll"><table><thead><tr>@foreach($headers as $head)<th scope="col">{{$head}}</th>@endforeach</tr></thead><tbody>
@forelse($rows as $row)<tr>@foreach($row as $cell)<td>@if($linked && $loop->first)<a href="{{$base}}/detail?id={{$cell}}">#{{$cell}}</a>@else<bdi>{{$cell}}</bdi>@endif</td>@endforeach</tr>
@empty<tr><td class="empty" colspan="{{count($headers)}}">لا توجد حركات مطابقة. راجع الفترة أو الفلاتر.</td></tr>@endforelse
</tbody></table></div></section>
@endif
@if($branchList&&in_array($page,['new','journal','catalog','closing','finsetup','detail']))</fieldset>@endif
@endif
<footer class="site-end"><span>سارة تك <bdi>ERP</bdi> · {{$range->label}}</span><a href="{{$base}}/guide">دليل الاستخدام</a><a href="#main">أعلى الصفحة ↑</a></footer>
</main>
<nav class="dock" aria-label="التنقل السريع">
@foreach(['dashboard'=>'الرئيسية','documents'=>'المستندات','new'=>'تسجيل','inventory'=>'المخزون','accounts'=>'الأرصدة'] as $key=>$label)
@continue($key==='new' && !$write)
<a href="{{$base}}/{{$key}}" @if($page===$key) aria-current="page" @endif @class(['create'=>$key==='new'])>
<svg viewBox="0 0 24 24"><path d="{{$icons[$key]}}"/></svg>{{$label}}
</a>
@endforeach
</nav></div>
</body></html>

@php
$p=$trial->params;
$t=$trial->totals;
$pairs=\App\TrialBalance::PAIRS;
$roots=$p['level']!=='detail';
$empty=$trial->activityCount===0;
$hasOpening=$p['from']!=='';
@endphp
<style>
.tb{overflow-wrap:anywhere;font-variant-numeric:tabular-nums}
.tb .inputs{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,154px),1fr));gap:12px;align-items:end}
.tb .inputs label,.tb input,.tb select{min-width:0;width:100%}
.tb .barline,.tb .cta{display:flex;gap:10px;align-items:center;flex-wrap:wrap}
.tb .barline{justify-content:space-between}
.tb .cta{margin-top:14px}
.tb .cta small{flex:1 1 260px}
.tb .report h2{font-size:19px;line-height:1.6;margin:0}
.tb .caption,.tb small{font-size:14px;color:var(--muted)}
.tb .caption{margin:6px 0}
.tb .flag{border-radius:8px;font-size:14px;font-weight:700;padding:6px 11px;background:var(--green-bg);color:var(--green)}
.tb .flag.idle{background:var(--soft);color:var(--muted)}
.tb .flag.issue{background:var(--red-bg);color:var(--red)}
.tb .checks{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:12px;margin:16px 0}
.tb .checks section{padding:14px;border:1px solid var(--line);border-radius:12px;background:#f8fafd}
.tb .checks section:last-child{background:#eff5ff;border-color:#d5e4ff}
.tb .checks h3{font-size:16px;margin:0 0 9px;color:var(--night)}
.tb .pair{display:flex;align-items:baseline;justify-content:space-between;flex-wrap:wrap;gap:4px 8px;margin-top:4px;font-size:15px}
.tb .pair bdi,.tb .num{font-family:var(--digits);font-weight:600;direction:ltr}
.tb .pair:last-child{border-top:1px solid var(--line);margin-top:10px;padding-top:8px;font-size:14px;color:var(--green)}
.tb .pair.diff{color:var(--red)}
.tb .tb-scroll{overflow-x:auto;overscroll-behavior-inline:contain}
.tb table{font-size:14px;border-collapse:separate;border-spacing:0}
.tb th,.tb td{padding:10px 8px;vertical-align:middle;text-align:center}
.tb thead th{background:#ecf2fb;text-align:center;color:var(--night)}
.tb thead tr:first-child th{background:var(--night);color:white;font-weight:600}
.tb thead tr:first-child th:first-child{border-start-start-radius:10px}
.tb thead tr:first-child th:last-child{border-start-end-radius:10px}
.tb thead tr:first-child th+th{border-inline-start:1px solid #41536b}
.tb tbody th,.tb tfoot th,.tb thead th:first-child[rowspan]{text-align:start;white-space:normal}
.tb tbody th{background:inherit;min-width:198px;max-width:315px}
.tb tbody a{display:flex;gap:8px;align-items:baseline;line-height:1.7;color:var(--ink);font-weight:600}
.tb tbody a:hover{color:var(--brand);text-decoration:underline}
.tb .code{font:600 14px var(--digits);color:var(--brand);direction:ltr}
.tb .meta{font-size:12px;display:block;color:var(--muted)}
.tb .meta.stopped{color:var(--red)}
.tb tbody td:nth-child(even),.tb tfoot td:nth-child(even),.tb thead tr:nth-child(2) th:nth-child(odd){border-inline-start:1px solid var(--line)}
.tb .zero{color:#7a8ba3;font-weight:400}
.tb .end{background:#edf4ff80}
.tb .total>*{font-weight:700;background:#e3edff;color:#173c83}
.tb .note{display:block;margin-top:12px;line-height:1.85}
.tb .no-moves{padding:16px;background:var(--soft);border-radius:9px;margin-top:12px}
@media screen and (max-width:920px){
 .tb .checks{gap:8px}.tb .checks section{padding:10px}
 .tb .pair{font-size:14px}
}
@media screen and (max-width:730px){
 .tb .checks{grid-template-columns:1fr}
 .tb .checks section{display:grid;grid-template-columns:1fr 1fr;gap:4px 8px;padding:12px}
 .tb .checks h3,.tb .pair:last-child{grid-column:1/-1;margin:0}
 .tb .pair:not(:last-child){display:block;margin:0}
 .tb .pair bdi{display:block;font-size:16px;text-align:right}
 .tb .pair:last-child{margin-top:4px;padding-top:6px}
 .tb .cta>*{flex:1 1 auto}
 .tb .tb-scroll{overflow:visible}
 .tb table,.tb tbody,.tb tfoot{display:block;white-space:normal}
 .tb thead{position:absolute;clip-path:inset(50%);height:1px;width:1px;overflow:hidden}
 .tb table tr{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));margin:10px 0;padding:0;border:1px solid var(--line);border-radius:12px;overflow:hidden}
 .tb table tr th{grid-column:1/-1;max-width:none;min-width:0;background:var(--soft);padding:10px 12px}
 .tb table td,.tb table.labeled td{display:block;text-align:start;white-space:normal;padding:7px 10px;min-width:0;border-bottom:1px solid var(--soft)}
 .tb table td[data-stage]::before,.tb table.labeled td[data-stage]::before{display:block;content:attr(data-stage);color:var(--muted);font-size:12px;max-width:none;text-align:right}
 .tb table tr td:nth-child(even){border-inline-start:0}
 .tb table tr td:nth-child(odd){border-inline-start:1px solid var(--line)}
 .tb .num{font-size:15px}
 .tb tbody a{min-height:36px;align-items:center}
 .tb .total th{background:var(--night);color:white}
}
@media print{
 @page{size:A4 landscape;margin:10mm}
 .tb .inputs-panel,.tb .btn,.tb .note{display:none!important}
 .tb .tb-scroll{overflow:visible}
 .tb thead{display:table-header-group}
 .tb tfoot{display:table-row-group}
 .tb .checks{margin:6px 0;break-inside:avoid}
 .tb .checks section{padding:6px}
 .tb table,.tb table th,.tb table td,.tb .code,.tb .pair,.tb .meta{font-size:11px}
 .tb table th,.tb table td{padding:5px 6px}
 .tb thead tr:first-child th{color:#142640;background:#e8edf4}
 .tb tbody th{min-width:115px;max-width:200px}
 .tb .total>*{border-top:2px solid #142640}
 .tb .num{white-space:nowrap}
}
</style>
<div class="tb">
<form class="panel inputs-panel" action="{{$base}}/trial" method="get">
<div class="inputs">
<label>من تاريخ<input type="date" name="from" value="{{$p['from']}}"></label>
<label>حتى تاريخ<input type="date" name="to" required value="{{$p['to']}}"></label>
<label>العملة<select name="currency">@foreach($currencies as $currency)<option @selected($currency===$p['currency'])>{{$currency}}</option>@endforeach</select></label>
<label>مركز التكلفة<select name="center"><option value="">جميع المراكز</option><option value="unassigned" @selected($p['center']==='unassigned')>غير موزّع</option>@foreach($trial->centers as $cc)<option value="{{$cc->code}}" @selected($p['center']===$cc->code)>{{$cc->code}} · {{$cc->name}}</option>@endforeach</select></label>
<label>مستوى العرض<select name="level">
<option value="detail" @selected(!$roots)>حسابات تفصيلية</option>
<option value="roots" @selected($p['level']==='roots')>مجموعات رئيسية</option>
@foreach(range(2,8) as $depth)<option value="depth{{$depth}}" @selected($p['level']==='depth'.$depth)>حتى المستوى {{$depth}}</option>@endforeach
</select></label>
<label>الحسابات<select name="scope">
<option value="used" @selected($p['scope']==='used')>برصيد أو حركة</option>
<option value="all" @selected($p['scope']==='all')>الكل حتى الصفرية</option>
</select></label>
</div>
<div class="cta">
<button>عرض الميزان</button><a class="btn quiet" href="{{$base}}/trial">مسح الفلاتر</a>
<small>اترك تاريخ البداية فارغًا لعرض الحركات من بداية التسجيل.</small>
</div>
</form>
<section class="panel report">
<div class="barline">
<div class="barline">
@if(!empty($flow->active))<small>للقيد متعدد العملات اختر USD. لمقارنة كل العملات معًا افتح «تقارير المراكز بالدولار».</small>@endif
<h2>{{$trial->branchName}} · <bdi>{{$p['currency']}}</bdi></h2>
@if($empty)<span class="flag idle">لا توجد أرصدة أو حركات</span>
@elseif($trial->balanced)<span class="flag">متوازن</span>
@else<span class="flag issue" role="alert">يوجد فرق يستدعي المراجعة</span>@endif
</div>
<a class="btn quiet" href="{{$base}}/trial?{{http_build_query($p+['export'=>1])}}">تصدير CSV</a>
</div>
<p class="caption">من <bdi>{{$p['from']?:'بداية التسجيل'}}</bdi> حتى <bdi>{{$p['to']}}</bdi> · {{$trial->caption}} · عدد الحسابات التفصيلية <bdi>{{$trial->leafCount}}</bdi></p>
<div class="checks">
@foreach($pairs as $i=>$label)
@php($diff=$trial->differences[$i])
<section>
<h3>{{$label}}</h3>
<div class="pair"><span>مدين</span><bdi>{{$money($t[2*$i])}}</bdi></div>
<div class="pair"><span>دائن</span><bdi>{{$money($t[2*$i+1])}}</bdi></div>
<div class="pair {{$diff?'diff':''}}"><span>{{$diff>0?'زيادة المدين':($diff<0?'زيادة الدائن':'الفرق')}}</span><bdi>{{$money(abs($diff))}}</bdi></div>
</section>
@endforeach
</div>
@if($empty && !$trial->rows)
<div class="no-moves">لا يوجد رصيد سابق أو حركة في الفترة والعملة المحددتين. <a href="{{$base}}/trial?{{http_build_query(['scope'=>'all']+$p)}}">عرض الحسابات الصفرية</a></div>
@else
@if($roots)<p class="caption">تجمع كل مجموعة أرصدة حساباتها المدينة والدائنة كلًّا على حدة، دون مقاصة بين الحسابات.</p>@endif
@if(!empty($flow->active))
<label><input type="checkbox" onchange="document.getElementById('trial-currency').classList.toggle('usd-only',this.checked)"> عرض صافي الختامي بالدولار فقط</label>
<style>
#trial-currency.usd-only thead tr:first-child th[colspan],
#trial-currency.usd-only thead tr:nth-child(2),
#trial-currency.usd-only td:not([data-stage="USD"]){display:none}
</style>
@endif
<div id="trial-currency" class="tb-scroll" role="region" tabindex="0" aria-label="أرصدة وحركات الحسابات">
<table aria-label="ميزان المراجعة">
@php($ccNet=!empty($flow->active)?$flow->netUSD($trial->period):[])
<thead><tr><th rowspan="2" scope="col">{{$roots?'المجموعة':'الحساب'}}</th>
@foreach($pairs as $label)<th colspan="2" scope="colgroup">{{$label}}</th>@endforeach
@if(!empty($flow->active))<th rowspan="2" scope="col">صافي الختامي USD</th>@endif</tr>
<tr>@foreach($pairs as $label)<th scope="col">مدين</th><th scope="col">دائن</th>@endforeach</tr></thead>
<tbody>
@foreach($trial->rows as $row)
@php($n=$row['node'])
<tr>
<th scope="row"><a href="{{$base}}/ledger?{{http_build_query(['gl'=>$n['code']]+$trial->period)}}" aria-label="دفتر الأستاذ · {{$n['name']}}">
<bdi class="code">{{$n['code']}}</bdi><span>{{$n['name']}}</span></a>
@if(!$n['active'])<span class="meta stopped">موقوف</span>@endif
@if($roots)<span class="meta">عدد الحسابات · {{$row['leaves']}}</span>@endif
</th>
@foreach($row['values'] as $idx=>$value)
<td class="{{$idx>=4?'end':''}}" data-stage="{{$pairs[intdiv($idx,2)]}} · {{$idx%2?'دائن':'مدين'}}"><bdi class="num {{$value?'':'zero'}}">{{$value?$money($value):'—'}}</bdi></td>
@endforeach
@if(!empty($flow->active))<td data-stage="USD"><bdi>{{array_key_exists($n['code'],$ccNet)&&$ccNet[$n['code']]===null?'—':$money($ccNet[$n['code']]??0)}}</bdi></td>@endif
</tr>
@endforeach
</tbody>
<tfoot><tr class="total"><th scope="row">الإجمالي</th>
@foreach($t as $idx=>$value)<td data-stage="{{$pairs[intdiv($idx,2)]}} · {{$idx%2?'دائن':'مدين'}}"><bdi class="num">{{$money($value)}}</bdi></td>@endforeach
@if(!empty($flow->active))<td data-stage="USD">{{in_array(null,$ccNet,true)?'غير مكتمل':$money(array_sum(array_intersect_key($ccNet,array_flip([1,2,3,4,5]))))}}</td>@endif
</tr></tfoot>
</table>
</div>
<small class="note">اضغط اسم الحساب لفتح دفتر الأستاذ لنفس الفترة والعملة. يشمل رصيد أول المدة القيود السابقة لتاريخ البداية، وتشمل الحركة يومَي البداية والنهاية. تساوي الطرفين لا يضمن صحة تصنيف كل قيد.</small>
@endif
</section>
</div>

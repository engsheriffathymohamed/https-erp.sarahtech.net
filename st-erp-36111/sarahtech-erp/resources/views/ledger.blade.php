@php
$f=$book->filters;
$code=$f['gl'];
$ledgerUrl=fn(array $over=[])=>$base.'/ledger?'.http_build_query($over+$f);
$balanceText=fn(int $n)=>$money(abs($n)).' '.\App\GeneralLedger::side($n);
$pages=$book->pages();
@endphp
<style>
.gl .gl-tools,.gl .gl-head,.gl .gl-pager,.gl .gl-tags,.gl .gl-summary{display:flex;gap:12px;flex-wrap:wrap;align-items:center}
.gl .gl-head,.gl .gl-pager{justify-content:space-between}
.gl .gl-head h2{margin:0;font-size:19px}
.gl .gl-head p,.gl small{color:var(--muted);margin:5px 0;overflow-wrap:anywhere}
.gl .gl-inputs{display:grid;grid-template-columns:minmax(210px,2fr) repeat(3,minmax(120px,1fr));gap:14px;align-items:end}
.gl .gl-inputs label,.gl .gl-inputs select,.gl .gl-inputs input{min-width:0;max-width:100%}
.gl .gl-tools{margin-top:16px}
.gl .gl-tags{gap:7px}
.gl .gl-tag{font-size:13px;padding:5px 10px;color:var(--brand);background:var(--brand-soft);border-radius:8px;font-weight:600}
.gl .gl-summary{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));margin:16px 0 4px}
.gl .gl-summary div{border-radius:12px;background:#f4f7fb;padding:12px;min-width:0}
.gl .gl-summary small,.gl .gl-summary strong{display:block}
.gl .gl-summary strong{color:var(--ink);overflow-wrap:anywhere;font-size:17px;line-height:1.7}
.gl .gl-summary div:last-child{background:#eaf1ff}
.gl .gl-summary div:last-child strong{color:#173f97}
.gl .gl-acct{border-top:3px solid var(--brand);scroll-margin-top:95px}
.gl .gl-code{direction:ltr;display:inline-block;color:var(--brand);font:600 16px var(--digits);margin-inline:3px}
.gl table{font-variant-numeric:tabular-nums;font-size:14px}
.gl td,.gl th{padding:12px 9px;vertical-align:top}
.gl td.gl-memo{white-space:normal;min-width:145px;max-width:350px;overflow-wrap:anywhere}
.gl td small{display:block;font-size:12px;white-space:normal}
.gl .gl-dr{color:#07634e}.gl .gl-cr{color:#943e18}
.gl .gl-total td{background:#f3f7fd;font-weight:700}
.gl .gl-pager{margin-bottom:18px}
.gl .gl-pager a{padding:10px 14px}
.gl .gl-end{display:flex;justify-content:space-between;gap:12px;flex-wrap:wrap;border-top:1px solid var(--line);margin-top:10px;padding-top:12px}
.gl [hidden]{display:none!important}
@media(max-width:1050px){.gl .gl-inputs{grid-template-columns:repeat(2,minmax(0,1fr))}}
@media screen and (max-width:760px){
 .gl .gl-summary{grid-template-columns:repeat(2,minmax(0,1fr));gap:8px}
 .gl .gl-summary div{padding:9px}.gl .gl-summary strong{font-size:15px}
 .gl .gl-inputs label:first-child{grid-column:1/-1}
 .gl .gl-tools .btn,.gl .gl-tools button{flex:1 1 auto}
 .gl td.gl-memo{max-width:none;min-width:0}
 .gl td[data-label]{padding:6px 0}
 .gl td[data-label]>span{min-width:0;overflow-wrap:anywhere}
}
@media print{
 @page{size:landscape;margin:11mm}
 .gl .gl-filter,.gl .gl-navigation,.gl .gl-pager,.gl .gl-tools{display:none!important}
 .gl .gl-summary{grid-template-columns:repeat(4,1fr)}
 .gl .gl-head,.gl .gl-summary{break-after:avoid}
 .gl table{font-size:10pt!important;white-space:normal}
 .gl th,.gl td{padding:6px}
 .gl .gl-acct{break-before:auto}
 .gl .panel{break-inside:auto}
 .gl thead{display:table-header-group}
}
</style>
<div class="gl">
<style>.scroll.usd-only tr > :nth-child(n+4):nth-child(-n+6),.scroll.usd-only td[data-label="USD"] small{display:none}</style>
<form class="panel gl-filter" method="get" action="{{$base}}/ledger">
<div class="gl-inputs">
<label>الحساب أو المجموعة<select name="gl" id="gl-code">
<option value="">جميع الحسابات</option>
@foreach($book->nodes() as $node)
<option value="{{$node['code']}}" @selected($code===$node['code'])>{{$node['code']}} · {{$node['name']}}{{$node['group']?' — مجموعة':''}}{{$node['active']?'':' (موقوف)'}}</option>
@endforeach
</select></label>
<label>من تاريخ<input type="date" name="from" value="{{$f['from']}}"></label>
<label>حتى تاريخ<input type="date" name="to" required value="{{$f['to']}}"></label>
<label>العملة<select name="currency">@foreach($currencies as $cur)<option @selected($cur===$f['currency'])>{{$cur}}</option>@endforeach</select></label>
<label>مركز التكلفة<select name="center">
<option value="">جميع المراكز</option><option value="unassigned" @selected($f['center']==='unassigned')>غير موزّع</option>
@foreach($book->centers as $cc)<option value="{{$cc->code}}" @selected($f['center']===$cc->code)>{{$cc->code}} · {{$cc->name}}{{$cc->active?'':' (موقوف)'}}</option>@endforeach
</select></label>
@if(isset($book->controls[$code]))
<label id="gl-sub-label">الطرف أو الخزنة<select name="entity" id="gl-sub">
<option value="">الكل</option>
@foreach($book->choices as $id=>$name)<option value="{{$id}}" @selected($id===$f['entity'])>{{$name}}</option>@endforeach
</select></label>
@endif
</div>
<div class="gl-tools"><button>عرض الأستاذ</button><a class="btn quiet" href="{{$base}}/ledger">مسح الفلاتر</a>
<a class="btn quiet" href="{{$ledgerUrl(['export'=>1])}}">تصدير التقرير كاملًا CSV</a>
@if($pages>1)
<a class="btn quiet" href="{{$ledgerUrl(['full'=>$full?0:1])}}">{{$full?'العرض بالصفحات':'عرض الكل للطباعة'}}</a>
@endif
</div>
</form>
<section class="panel">
<div class="gl-head">
<div>
@if(!empty($flow->active))<small>تظهر القيود متعددة العملات في دفتر USD. راجع «حركة الخزائن» لمطابقة أرصدة العهد بعملاتها الأصلية.</small>@endif
<h2>{{$book->heading}} @if($f['entity']) · {{$book->choices[$f['entity']]}} @endif</h2>
<p>{{$branch->name}} · {{$book->centerTitle}} · <bdi>{{$f['from']?:'من بداية التسجيل'}}</bdi> حتى <bdi>{{$f['to']}}</bdi></p></div>
<div class="gl-tags"><span class="gl-tag">{{$f['currency']}}</span><span class="gl-tag">{{count($book->accounts)}} حساب</span><span class="gl-tag">{{$book->movements}} حركة</span></div>
</div>
<div class="gl-end">
<span>إجمالي المدين <strong class="gl-dr"><bdi>{{$money($book->debits)}}</bdi></strong></span>
<span>إجمالي الدائن <strong class="gl-cr"><bdi>{{$money($book->credits)}}</bdi></strong></span>
<a class="gl-navigation" href="{{$base}}/trial?{{http_build_query(array_intersect_key($f,array_flip(['center','currency','from','to'])))}}">ميزان المراجعة</a>
<a class="gl-navigation" href="{{$base}}/chart?{{http_build_query(['to'=>$f['to'],'currency'=>$f['currency'],'focus'=>$code])}}#coa-{{$code}}">شجرة الحسابات{{$f['center']?' · كامل المنشأة':''}}</a>
</div>
@if($pages>1 && !$full)<p>الصفحة {{$index}} من {{$pages}}. الإجماليات تخص الفترة كاملة. لطباعتها كاملة اختر «عرض الكل للطباعة».</p>@endif
@if(!$book->accounts)<p class="empty">لا توجد حركات أو أرصدة سابقة لهذا الاختيار. راجع العملة والفترة، أو اختر حسابًا تفصيليًا.</p>@endif
</section>
@foreach($book->sections($index,$full) as $a)
<section class="panel gl-acct" id="ledger-{{$a['code']}}">
<div class="gl-head"><div>
<h2><bdi class="gl-code">{{$a['code']}}</bdi> {{$a['node']['name']}} @if(!$a['node']['active']) · موقوف @endif</h2>
<small>طبيعة الحساب {{$a['node']['side']}} · {{$a['count']}} حركة · {{$f['currency']}}</small>
</div>
<div class="gl-tags gl-navigation">
@if($a['code']!==$code)<a class="btn quiet" href="{{$ledgerUrl(['gl'=>$a['code'],'entity'=>null])}}">عرض الحساب</a>@endif
<a href="{{$base}}/journal?{{http_build_query(['gl'=>$a['code']]+$f)}}">اليومية{{$f['center']?' · كامل المنشأة':''}}</a>
</div></div>
@php($showUsd=fn($value)=>$value===null?'غير مكتمل':$money($value).' USD')
<div class="gl-summary">
<div><small>الرصيد السابق</small><strong><bdi>{{$balanceText($a['opening'])}}</bdi></strong><small dir="ltr">{{$showUsd($a['openUsd'])}}</small></div>
<div><small>مدين الفترة</small><strong><bdi>{{$money($a['dr'])}}</bdi></strong><small dir="ltr">{{$showUsd($a['drUsd'])}}</small></div>
<div><small>دائن الفترة</small><strong><bdi>{{$money($a['cr'])}}</bdi></strong><small dir="ltr">{{$showUsd($a['crUsd'])}}</small></div>
<div><small>الرصيد الختامي</small><strong><bdi>{{$balanceText($a['closing'])}}</bdi></strong><small dir="ltr">{{$showUsd($a['closeUsd'])}}</small></div>
</div>
@if($a['skip'])<p>الرصيد المنقول من الصفحة السابقة <bdi>{{$balanceText($a['start'])}}</bdi></p>@endif
@if($a['lines'])
@if(!empty($flow->active))
<label><input type="checkbox" onchange="this.parentNode.nextElementSibling.classList.toggle('usd-only',this.checked)"> إخفاء المدين والدائن والرصيد المحلي في جدول الحركات</label>
@endif
<div class="scroll"><table>
<thead><tr><th>التاريخ</th><th>المستند</th><th>البيان</th><th>مدين</th><th>دائن</th><th>الرصيد بعد الحركة</th>@if(!empty($flow->active))<th>الحركة USD</th><th>الرصيد المتراكم USD</th>@endif</tr></thead>
<tbody>
@foreach($a['lines'] as $l)
<tr data-entry="{{$l->id}}">
<td><bdi>{{$l->date}}</bdi></td>
<td><span><a href="{{$base}}/detail?id={{$l->doc}}"><bdi>#{{$l->doc}}</bdi> · {{$l->label}}</a>
@if($l->original)<small>مرتبط بـ <a href="{{$base}}/detail?id={{$l->original}}"><bdi>#{{$l->original}}</bdi></a></small>@endif
</span></td>
<td class="gl-memo"><span>@if($l->name)<strong>{{$l->name}}</strong> @endif{{$l->memo}}<small>{{$l->actor}}</small></span></td>
<td class="gl-dr"><bdi>{{$l->debit?$money($l->debit):'—'}}</bdi></td>
<td class="gl-cr"><bdi>{{$l->credit?$money($l->credit):'—'}}</bdi></td>
<td><strong><bdi>{{$balanceText($l->running)}}</bdi></strong></td>
@if(!empty($flow->active))
@php($fxEntry=isset($l->unit)?$l:null)
<td data-label="USD">
@if($fxEntry&&$fxEntry->unit!==$book->filters['currency'])<small><bdi>{{$money($fxEntry->native)}} {{$fxEntry->unit}}</bdi></small>@endif
@php($vUsd=$l->movementUsd)
<bdi>{{$vUsd===null?'—':$money($vUsd)}}</bdi></td>
<td data-label="الرصيد USD"><bdi>{{$l->runningUsd===null?'غير مكتمل':$money($l->runningUsd)}}</bdi></td>
@endif
</tr>
@endforeach
</tbody></table></div>
@if(!$a['last'])<div class="gl-end"><span>رصيد منقول للصفحة التالية</span><bdi>{{$balanceText($a['end'])}}</bdi></div>@endif
@else
<p class="empty">لا توجد حركات خلال الفترة. بقي الرصيد دون تغيير.</p>
@endif
</section>
@endforeach
@if($pages>1 && !$full)
<nav class="gl-pager" aria-label="صفحات دفتر الأستاذ">
@if($index>1)<a class="btn quiet" href="{{$ledgerUrl(['p'=>$index-1])}}">السابقة</a>@endif
<span>صفحة {{$index}} من {{$pages}}</span>
@if($index<$pages)<a class="btn" href="{{$ledgerUrl(['p'=>$index+1])}}">التالية</a>@endif
</nav>
@endif
</div>
<script>
(()=>{
const account=document.getElementById('gl-code'),sub=document.getElementById('gl-sub');
if(sub)account.addEventListener('change',()=>{
 sub.disabled=account.value!==account.querySelector('option[selected]').value;
 document.getElementById('gl-sub-label').hidden=sub.disabled;
});
})();
</script>

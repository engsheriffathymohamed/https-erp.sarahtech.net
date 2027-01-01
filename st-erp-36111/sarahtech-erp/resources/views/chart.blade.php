@php
$treeUrl=$base.'/chart?'.http_build_query($params);
$groups=$chart->children[''];
$jump=$focus??$editing??$adding;
@endphp
<style>
.coa{--accent:var(--brand);overflow-wrap:anywhere}
.coa .tools,.coa .links,.coa .amt,.coa .label,.coa summary,.coa .hdr{display:flex;align-items:center;gap:10px;flex-wrap:wrap}
.coa .tools,.coa summary,.coa .hdr{justify-content:space-between}
.coa .tools{margin-block:16px}
.coa .tools input{flex:1;min-width:min(100%,220px)}
.coa .tree{border:1px solid var(--line);border-radius:14px;background:var(--surface);overflow:hidden;margin-block:12px}
.coa details:nth-of-type(2){--accent:#9b5229}
.coa details:nth-of-type(3){--accent:#6445a8}
.coa details:nth-of-type(4){--accent:#087359}
.coa details:nth-of-type(5){--accent:#a13d53}
.coa summary{padding:15px;cursor:pointer;background:var(--surface);border-inline-start:5px solid var(--accent);font-weight:700;color:var(--ink)}
.coa summary::-webkit-details-marker{display:none}
.coa summary .label:before{content:'＋';color:var(--accent)}
.coa details[open] summary .label:before{content:'−'}
.coa summary .number{background:var(--accent);color:#fff}
.coa .number{border-radius:7px;background:var(--soft);padding:4px 8px;letter-spacing:.03em;font:600 14px var(--digits);direction:ltr}
.coa .lineitem{display:grid;grid-template-columns:minmax(160px,1fr) minmax(128px,auto) minmax(115px,auto);gap:12px;align-items:center;border-top:1px solid var(--soft);padding:12px 16px}
.coa .lineitem.group{background:#f6f9fc;font-weight:700}
.coa .lineitem:target,.coa .lineitem:hover{background:#eef5ff}
.coa .indent{padding-inline-start:calc(var(--depth)*19px)}
.coa small{font-size:12px;color:var(--muted);font-weight:500}
.coa .amt{font-variant-numeric:tabular-nums;justify-content:flex-end;direction:ltr}
.coa .links{justify-content:flex-end;gap:12px}
.coa .links a{padding:7px 2px;font-size:13px}
.coa .off{color:#9e3421}
.coa .tree [hidden],.coa [hidden]{display:none!important}
.coa .intro{margin:6px 0;color:var(--muted)}
.coa .totalsbar{display:flex;flex-wrap:wrap;gap:16px;align-items:center}
.coa .totalsbar b{color:var(--brand)}
@media(max-width:720px){
 .coa .lineitem{grid-template-columns:1fr;gap:5px;padding:12px}
 .coa .indent{padding-inline-start:calc(var(--depth)*6px)}
 .coa .links,.coa .amt{justify-content:flex-start}
 .coa .amt{justify-self:start}
 .coa .links a{padding:10px 4px}
 .coa .label{gap:7px}
 .coa .tools input{min-width:100%}
 .coa .tools button{flex-grow:1}
}
@media print{.coa .tools,.coa .links,.coa form,.coa .editbox{display:none!important}.coa .lineitem{break-inside:avoid}}
.coa .filters{display:flex;flex-wrap:wrap;gap:10px;align-items:end;margin:12px 0}
.coa .filters label{min-width:130px;flex:1}
.coa .filters .find{flex:2;min-width:min(240px,100%)}
.coa .filters select,.coa .filters input{width:100%}
.coa .fold{padding:0;width:38px;min-height:38px;font-size:20px;color:var(--accent);background:var(--surface);border-color:var(--line);line-height:1}
.coa .fold:before{content:'−'}
.coa .fold[aria-expanded=false]:before{content:'+'}
.coa .fold:hover,.coa .fold:focus-visible{background:var(--brand-soft)}
.coa .meta{margin-top:4px;font-size:13px;color:var(--muted);display:flex;align-items:center;gap:7px;flex-wrap:wrap;font-weight:500}
.coa .chip{display:inline-block;background:var(--green-bg);color:var(--green);font-size:12px;border-radius:6px;padding:2px 7px;font-weight:600}
.coa .chip.off{background:var(--red-bg);color:var(--red)}
.coa .count{font-size:13px;color:var(--muted)}
.coa .totalsbar{display:grid;grid-template-columns:repeat(auto-fit,minmax(140px,1fr));margin-top:12px;gap:8px}
.coa .totalsbar span{background:var(--soft);font-size:14px;color:var(--muted);padding:10px 14px;border-radius:10px}
.coa .totalsbar b{display:block;font:700 22px var(--digits);color:var(--night)}
.coa .lineitem{grid-template-columns:minmax(210px,1fr) minmax(115px,auto) minmax(180px,auto)}
.coa .tree .links a{min-height:40px;display:inline-flex;align-items:center;padding:4px 7px;border-radius:8px}
.coa .links{gap:5px}
.coa .links a:hover{background:var(--brand-soft)}
.coa .links .add{background:var(--green-bg);color:var(--green)}
.coa .links .edit{background:var(--brand-soft);color:var(--brand)}
.coa .details-text{grid-column:1/-1;margin-top:2px}
.coa .details-text summary,.coa .history summary{display:list-item;padding:5px 0;list-style:inside disclosure-closed;font-size:13px;background:transparent;border:none;color:var(--brand)}
.coa .details-text[open] summary,.coa .history[open] summary{list-style-type:disclosure-open}
.coa .details-text div,.coa .history li{font-size:14px;color:var(--muted);font-weight:500;line-height:1.9}
.coa .history li{padding-block:8px;border-bottom:1px solid var(--line)}
.coa .history ol{padding-inline-start:24px}
.coa .history summary{font-size:16px}
.coa .scrolly{max-height:360px;overflow:auto}
.coa .details-text summary::-webkit-details-marker,.coa .history summary::-webkit-details-marker{display:inline-block}
.coa .lineitem:target{box-shadow:inset -4px 0 var(--accent)}
.coa .tree summary,.coa .lineitem,.coa .editbox{scroll-margin-top:95px}
@media(max-width:1020px){.coa .lineitem{grid-template-columns:1fr auto;gap:4px 8px}.coa .links{grid-column:1/-1;justify-content:flex-start}.coa .indent{padding-inline-start:calc(var(--depth)*8px)}}
@media(max-width:620px){.coa .lineitem{grid-template-columns:1fr}.coa .links{flex-wrap:wrap}.coa .tree .links a{min-height:44px}.coa .totalsbar{grid-template-columns:1fr 1fr}.coa .totalsbar span{padding:8px 10px}.coa .fold{min-height:44px;width:44px}.coa .tree>summary{padding:11px}.coa .meta{font-size:12px}}
@media print{.coa .filters,.coa .history,.coa .details-text,.coa .fold,.coa .intro{display:none!important}.coa .lineitem{grid-template-columns:1fr auto;padding:5px}.coa .tree{overflow:visible}}
</style>
<div class="coa">
<section class="panel">
<div class="hdr"><h2>الدليل الموحّد للفروع</h2>
<a class="btn quiet" href="{{$treeUrl}}&export=1">تصدير الدليل CSV</a></div>
<p class="intro">الأرقام والأسماء موحّدة. تعرض هذه الصفحة أرصدة {{$branch->name}} وحدها حتى التاريخ المختار. يجمع رصيد كل مجموعة حساباتها الفرعية.</p>
<form method="get" class="row" action="{{$base}}/chart">
<label>العملة<select name="currency">@foreach($currencies as $cur)<option @selected($cur===$currency)>{{$cur}}</option>@endforeach</select></label>
<label>الرصيد حتى<input type="date" required name="to" value="{{$until}}"></label>
<button>عرض الأرصدة</button></form>
@php
$leaves=array_filter($chart->nodes,fn($node)=>!$node['group']);
$touched=count(array_filter($leaves,fn($node)=>isset($chart->activity[$node['code']])));
@endphp
<div class="totalsbar">
<span><b>{{count($chart->nodes)-count($leaves)}}</b>مجموعة</span>
<span><b>{{count($leaves)}}</b>حساب تفصيلي</span>
<span><b>{{$touched}}</b>حساب عليه حركة</span>
<span><b>{{count(array_filter($leaves,fn($n)=>!$n['active']))}}</b>حساب موقوف</span>
</div>
</section>
@if($user->owner && $chart->conflicts)
<details class="panel history">
<summary>حُفظت تخصيصاتك السابقة · {{count($chart->conflicts)}} بنود مقترحة لم تُضف</summary>
<p>تعارض الرقم أو الاسم أو المجموعة مع تخصيص سابق. راجع البنود قبل إضافتها بأرقام أخرى.</p>
<ul>@foreach($chart->conflicts as $id=>$caption)<li><bdi>{{$id}}</bdi> · {{$caption}}</li>@endforeach</ul>
</details>
@endif

@if($user->owner && ($editing || $adding))
@php
$current=$editing?$chart->nodes[$editing]:null;
$parent=$current['parent']??$adding;
$parentName=$parent!==''?$chart->nodes[$parent]['name']:'المستوى الرئيسي';
$next='';
if($adding){
 $length=$chart->width($adding);
 for($i=1;$i<10**$length;$i++){
    $candidate=$adding.str_pad((string)$i,$length,'0',STR_PAD_LEFT);
    if(!isset($chart->nodes[$candidate])){$next=$candidate;break;}
 }
}
@endphp
<section id="account-editor" class="panel editbox">
<div class="hdr"><h2>{{$editing?'تعديل الحساب':'إضافة تحت '.$parentName}}</h2><a href="{{$treeUrl}}">إلغاء</a></div>
<p class="intro">يسري التغيير على جميع الفروع. يظهر الاسم الجديد في التقارير السابقة أيضًا. يبقى رقم الحساب وطبيعته وموقعه ثابتًا.</p>
<form class="grid" action="{{$base}}/chart" method="post">
@csrf
<input type="hidden" name="mode" value="{{$editing?'edit':'add'}}">
<input type="hidden" name="parent" value="{{$parent}}">
<input type="hidden" name="revision" value="{{$chart->revision}}">
<input type="hidden" name="currency" value="{{$currency}}"><input type="hidden" name="to" value="{{$until}}">
<label>رقم الحساب<input name="code" inputmode="numeric" pattern="[1-5][0-9]{0,9}" dir="ltr" value="{{$editing??old('code',$next)}}" @readonly($editing) required></label>
<label>اسم الحساب<input name="name" maxlength="90" required value="{{old('name',$current['name']??'')}}"></label>
@if($adding)
<label>طبيعة الحساب<select name="normal">
@foreach(['مدين','دائن'] as $dir)<option value="{{$dir}}" @selected(old('normal',$chart->nodes[$parent]['side'])===$dir)>{{$dir}}</option>@endforeach
</select></label>
<label>نوع الحساب<select name="kind"><option value="leaf">تفصيلي</option>@if(strlen($adding)+$length<=8)<option value="group" @selected(old('kind')==='group')>مجموعة فرعية</option>@endif</select></label>
@elseif($chart->convertible($editing))
<label>نوع الحساب<select name="kind"><option value="leaf" @selected(!$current['group'])>تفصيلي</option><option value="group" @selected($current['group'])>مجموعة فرعية</option></select></label>
<label class="cc-check"><input type="checkbox" name="confirm_type" value="1">أؤكد تغيير النوع في جميع المنشآت عند اختيار نوع مختلف</label>
<p class="intro" style="grid-column:1/-1">قبل التحويل تُحفظ نسخة أمان. تظهر الحركات السابقة في حساب تاريخي محمي تحت المجموعة. لا تُرحّل الحركة الجديدة إلى مجموعة. بعد تحويل الخزائن أو البنوك أضف الحسابات التفصيلية وفعّلها في بطاقات المراكز واربط العهد بكل عملة.</p>
@else
<input type="hidden" name="kind" value="{{$current['group']?'group':'leaf'}}">
@endif
@if($editing && !$current['locked'] && empty($chart->children[$editing]))
<label>الحالة<select name="active"><option value="1">نشط</option><option value="0" @selected(!$current['active'])>موقوف</option></select></label>
@else
<input type="hidden" name="active" value="1">
@endif
<button>حفظ لجميع الفروع</button>
</form>
@if($adding)<p class="intro">يقترح النظام أول رقم متاح. الحساب التفصيلي يرث ربط مجموعته بالحركات إن وُجد. لا تسجَّل الحركات مباشرةً على المجموعات.</p>@endif
</section>
@endif
<section class="panel">
<div class="hdr"><h2>الحسابات حسب المجموعة</h2><small><bdi>{{$currency}}</bdi> · حتى <bdi>{{$until}}</bdi></small></div>
@if($user->owner)<p class="intro">اختر «إضافة» بجوار المجموعة، أو «تعديل» بجوار الحساب. الأرقام والمواقع ثابتة. لا يمكن إيقاف الحسابات المحمية والمجموعات ذات الفروع.</p>@endif
<div class="filters">
<label class="find">البحث<input type="search" id="chart-search" placeholder="اسم الحساب أو رقمه" autocomplete="off"></label>
<label>نوع الحساب<select id="coa-type"><option value="">الكل</option><option value="leaf">تفصيلي</option><option value="group">مجموعة</option><option value="linked">مرتبط بالتسجيل</option><option value="unlinked">دون ربط تلقائي</option></select></label>
<label>الحالة<select id="coa-state"><option value="">الكل</option><option value="active">نشط</option><option value="off">موقوف</option><option value="protected">محمي</option></select></label>
<label>الحركة<select id="coa-movement"><option value="">الكل</option><option value="used">عليه حركة</option><option value="unused">بلا حركة</option><option value="nonzero">له رصيد</option></select></label>
</div>
<div class="tools">
<div class="links"><button type="button" class="quiet" id="chart-expand">فتح الكل</button>
<button type="button" class="quiet" id="chart-close">طي الكل</button>
<button type="button" class="quiet" id="coa-clear">مسح البحث</button></div>
<span role="status" id="coa-count" class="count"></span>
</div>
<p role="status" hidden id="no-accounts">لا توجد حسابات مطابقة.</p>

@foreach($groups as $root)
@php $total=$balances[$root]??0; @endphp
<details class="tree" data-root="{{$root}}" @if($jump && str_starts_with($jump,$root)) open @endif>
<summary><span class="label"><bdi class="number">{{$root}}</bdi>{{$chart->nodes[$root]['name']}}</span>
<span class="amt"><bdi>{{$money(abs($total))}}</bdi> <small>{{$currency}} {{$total>0?'م':($total<0?'د':'')}}</small></span></summary>
@foreach($chart->nodes as $node)
@php $key=$node['code']; @endphp
@continue(!str_starts_with($key,$root))
@php
$value=$balances[$key]??0;
$link=$base.'/journal?'.http_build_query($params+['gl'=>$key]);
@endphp
@php
$a=$chart->activity[$key]??[];
$protected=$node['locked']||!empty($chart->children[$key]);
@endphp
<div id="coa-{{$key}}" class="lineitem {{$node['group']?'group':''}}" data-find="{{$key}} {{$node['name']}}" data-code="{{$key}}" data-parent="{{$node['parent']}}" data-kind="{{$node['group']?'group':'leaf'}}" data-state="{{$node['active']?'active':'off'}}" data-protected="{{(int)$protected}}" data-used="{{(int)(bool)$a}}" data-net="{{(int)($value!==0)}}" data-linked="{{(int)($node['usage']!=='دون ربط تلقائي')}}">
<div class="indent" style="--depth:{{$node['level']-1}}">
<div class="label">
@if($node['parent']!=='' && !empty($chart->children[$key]))
<button class="fold" type="button" aria-label="فتح أو طي {{$node['name']}}" aria-expanded="true"></button>
@endif
<bdi class="number">{{$key}}</bdi><span>{{$node['name']}}</span>
@if(!$node['active'])<span class="chip off">موقوف</span>@elseif($protected)<small>محمي</small>@endif
</div>
<div class="meta"><span>{{$node['group']?'مجموعة · '.count($chart->children[$key]??[]).' فروع مباشرة':'تفصيلي'}}</span> · <span>طبيعته {{$node['side']}}</span>
@if(!$node['group'])<span class="{{$node['usage']==='دون ربط تلقائي'?'':'chip'}}">{{$node['usage']}}</span>@endif
</div>
</div>
<div class="amt"><bdi>{{$money(abs($value))}}</bdi> <small>{{$value>0?'مدين':($value<0?'دائن':'—')}}</small><br><small><bdi>{{array_key_exists($key,$usdBalances)&&$usdBalances[$key]===null?'—':$money($usdBalances[$key]??0)}} USD</bdi></small></div>
<div class="links"><a href="{{$base}}/ledger?{{http_build_query($params+['gl'=>$key])}}" aria-label="دفتر الأستاذ · {{$node['name']}}">الأستاذ</a><a href="{{$link}}">القيود</a>
@if($user->owner && !$node['archive'])
<a class="edit" href="{{$treeUrl}}&edit={{$key}}#account-editor" aria-label="تعديل {{$node['name']}}">تعديل</a>
@if($node['group'] && $node['active'] && strlen($key)<=8)
<a class="add" href="{{$treeUrl}}&parent={{$key}}#account-editor" aria-label="إضافة تحت {{$node['name']}}">＋ إضافة</a>
@endif
@endif
</div>
<details class="details-text">
<summary>مسار الحساب والحركة</summary>
<div>المستوى {{$node['level']}} · {{$node['path']}}</div>
@if($a)
<div>حركة مدين <bdi>{{$money($a['dr'])}}</bdi> · حركة دائن <bdi>{{$money($a['cr'])}}</bdi> · {{$a['lines']}} سطر قيد · آخر حركة <bdi>{{$a['last']}}</bdi></div>
@else<div>لا توجد حركة بالعملة المحددة حتى هذا التاريخ.</div>@endif
</details>
</div>

@endforeach
</details>
@endforeach
<small>يعرض ملف CSV الدليل كاملًا بالعملة والتاريخ المحددين. تُدرج المبالغ في صفوف الحسابات التفصيلية فقط لتجنب التكرار.</small>
</section>
@if($user->owner)
<details class="panel history">
<summary>سجل تعديلات الشجرة · آخر ٣٠ تعديلًا</summary>
<div class="scrolly"><ol>
@forelse($changes as $change)
<li><bdi>{{\Illuminate\Support\Carbon::parse($change->created_at,'UTC')->setTimezone('Africa/Cairo')->format('Y-m-d H:i')}}</bdi> · {{$change->actor}} · {{$change->details}}</li>
@empty
<li>لا توجد تعديلات مسجّلة حتى الآن.</li>
@endforelse
</ol></div>
<small>الأوقات بتوقيت القاهرة. يحتفظ سجل الإدارة بجميع التعديلات.</small>
</details>
@endif
</div>
<script>
(()=>{
const by=id=>document.getElementById(id), trees=[...document.querySelectorAll('.coa details.tree')];
const controls=['chart-search','coa-type','coa-state','coa-movement'].map(by);
const rows=[...document.querySelectorAll('.coa [data-code]')], folded=new Set();
const normalize=s=>s.toLowerCase().replace(/[٠-٩]/g,n=>String('٠١٢٣٤٥٦٧٨٩'.indexOf(n))).replace(/[أإآ]/g,'ا').replace(/[ى]/g,'ي').replace(/[\u0640\u064b-\u065f]/g,'').trim();
let show=new Set();
function render(){
 const hidden=new Set();
 for(const row of rows){
   const {code,parent}=row.dataset;
   if(hidden.has(parent)||folded.has(parent))hidden.add(code);
   row.hidden=!show.has(code)||hidden.has(code);
   const btn=row.querySelector('.fold');
   if(btn)btn.setAttribute('aria-expanded',String(!folded.has(code)));
 }
}
function filter(){
 const [q,kind,state,movement]=controls.map(c=>normalize(c.value)), active=!!(q||kind||state||movement);
 const matches=[];
 folded.clear();show.clear();
 for(const row of rows){
    const d=row.dataset;
    const typeOK=!kind||d.kind===kind||(d.kind==='leaf'&&((kind==='linked'&&d.linked==='1')||(kind==='unlinked'&&d.linked==='0')));
    const stateOK=!state||d.state===state||(state==='protected'&&d.protected==='1');
    const movementOK=!movement||(movement==='nonzero'?d.net==='1':d.used===(movement==='used'?'1':'0'));
    if(typeOK && stateOK && movementOK && (!q||normalize(d.find).includes(q)))matches.push(d.code);
 }
 for(const code of matches){
    let n=code;
    while(n){show.add(n);n=n.slice(0,n.length<=2?-1:-2)}
 }
 if(q&&!kind&&!state&&!movement)for(const row of rows)if(matches.some(k=>row.dataset.code.startsWith(k)))show.add(row.dataset.code);
 for(const t of trees){t.hidden=!show.has(t.dataset.root);t.open=active&&!t.hidden}
 by('coa-count').textContent=active?'النتائج المطابقة · '+matches.length:'الدليل الكامل · '+rows.length;
 by('no-accounts').hidden=!!matches.length;render();
}
for(const c of controls)c.addEventListener(c.tagName==='INPUT'?'input':'change',filter);
for(const row of rows)row.querySelector('.fold')?.addEventListener('click',()=>{
 const k=row.dataset.code; folded.has(k)?folded.delete(k):folded.add(k);render()
});
by('chart-expand').onclick=()=>{folded.clear();render();trees.forEach(t=>t.open=!t.hidden)};
by('chart-close').onclick=()=>trees.forEach(t=>t.open=false);
by('coa-clear').onclick=()=>{controls.forEach(c=>c.value='');filter();controls[0].focus()};
const initial=trees.map(t=>t.open);filter();
if(!controls.some(c=>c.value))trees.forEach((t,i)=>t.open=initial[i]);
let saved,closed;
window.addEventListener('beforeprint',()=>{saved=trees.map(t=>t.open);closed=[...folded];by('chart-expand').click()});
window.addEventListener('afterprint',()=>{trees.forEach((t,i)=>t.open=saved?.[i]??false);(closed||[]).forEach(code=>folded.add(code));render()});
})();
</script>

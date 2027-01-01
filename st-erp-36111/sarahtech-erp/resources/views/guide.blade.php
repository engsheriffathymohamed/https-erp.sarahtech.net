@if(!empty($standalone))
@include('head')
<body><main style="max-width:1000px">
<div class="title"><h1>دليل الاستخدام</h1><div class="actions"><button type="button" data-print>طباعة</button><form action="{{url('/logout')}}" method="post">@csrf<button class="quiet">خروج</button></form></div></div>
<p class="panel">لا يوجد فرع متاح لحسابك. يمكنك قراءة الدليل الآن. اطلب من مالك النظام إسناد فرع إلى حسابك للوصول إلى شاشات العمل.</p>
@endif
@php
$manualSections=require app_path('GuideTopics.php');
$manualTypes=config('erp.types');
$manualCount=array_sum(array_map(fn($s)=>count($s[2]),$manualSections));
@endphp
<style>
.manual{--ink:#163567;--sea:#006d66;min-width:0;max-width:100%;line-height:1.85;color:#29425d}
.manual [hidden]{display:none!important}
.manual :is(section,details,nav,div,summary){min-width:0}
.manual :is(h2,h3,p,ol){margin:0}
.manual :is(button,a,input,select,summary):focus-visible{outline:3px solid #2c9fba;outline-offset:3px}
.manual-top{padding:22px;border-radius:18px;background:#163567;color:white}
.manual-top h2{color:white;font-size:1.36rem;line-height:1.55}
.manual-top p{color:#dceaff;font-size:.94rem;margin:5px 0 13px}
.manual-links,.manual-tools,.manual-status{display:flex;align-items:center;flex-wrap:wrap;gap:9px}
.manual .manual-links a,.manual .manual-status button{background:white;border:1px solid #d4e0ec;border-radius:10px;padding:8px 14px;min-height:43px;display:inline-flex;align-items:center;justify-content:center;font-size:.91rem;font-weight:700;color:var(--ink);text-decoration:none;line-height:1.65}
.manual .manual-links a:hover,.manual .manual-status button:hover{background:#e4f5fb}
.manual-top .manual-links a:first-child{background:#b5f2e3;border-color:#b5f2e3;color:#06483c}
.manual-top .manual-links a:last-child{color:white;border-color:#7693bf;background:transparent}
.manual-tools{margin:16px 0 10px;align-items:flex-end}
.manual-tools label{display:grid;gap:5px;flex:2 1 245px;font-weight:700;color:var(--ink);min-width:0}
.manual-tools label:last-child{flex:1 1 190px}
.manual-tools :is(select,input){width:100%;min-width:0;min-height:46px;font-size:16px;background:white;color:#17365c}
.manual-status{margin:8px 0 14px;font-size:.92rem}
.manual-status span{flex:1 1 170px;color:#46617c}
.manual .manual-status button{padding:8px 12px}
.manual-group{scroll-margin-top:84px;margin:0 0 20px}
.manual-heading{display:flex;align-items:center;gap:12px;margin:0 0 12px}
.manual-num{border-radius:12px;display:grid;place-items:center;min-width:44px;min-height:44px;color:#056860;background:#d9f2ed;font-weight:800}
.manual-heading h2{font-size:1.1rem;line-height:1.5;color:var(--ink)}
.manual-heading small{font-weight:700;color:var(--sea)}
.manual details{scroll-margin-top:86px;background:#fff;border:1px solid #dbe4ef;border-radius:13px;margin:8px 0;overflow-wrap:anywhere}
.manual details[open]{border-color:#92bcae}
.manual summary{padding:13px 16px;font-weight:700;color:var(--ink);cursor:pointer;line-height:1.7}
.manual summary::marker{color:var(--sea)}
.manual-body{margin:0 16px;padding:10px 0 14px;border-top:1px solid #dfebf2}
.manual-body ol{padding:0 21px 0 0}
.manual-body li{padding:5px 3px;line-height:1.95}
.manual-body li::marker{font-weight:bold;color:var(--sea)}
.manual-body .manual-links{margin-top:12px}
.manual-body .manual-links a{background:#e8f6f3;border-color:#c9e7e0;color:#005f59}
.manual .manual-tip{padding:9px 13px;border-inline-start:3px solid #4a779e;color:#365878;font-size:.92rem;margin-top:8px;background:#edf4fa}
.manual .manual-return{color:#225582;font-size:.92rem;display:inline-block;padding:8px 0;font-weight:bold}
.manual-plan{background:#fff8eb;border:1px solid #e6c88a;padding:16px;border-radius:14px;scroll-margin-top:85px}
.manual-plan h2{color:#6f4415;font-size:1.12rem;line-height:1.65}
.manual-plan p{margin:6px 0 12px}
.manual-plan .cp-reader{margin:0 14px}
#guide-start{scroll-margin-top:86px}
@media (max-width:660px){
.manual-top,.manual-plan{padding:15px}
.manual-top h2{font-size:1.18rem}
.manual-tools label,.manual-tools label:last-child{flex-basis:100%}
.manual .manual-status span{flex-basis:100%}
.manual summary{font-size:.98rem;padding:12px}
.manual .manual-links a{padding:8px 11px;font-size:.86rem}
.manual-body{margin:0 12px}
.manual .manual-heading h2{font-size:1rem}
.manual-plan .cp-reader{margin:0 8px}
}
@media print{
.manual .manual-links,.manual-tools,.manual-status,.manual-return,.manual .manual-plan{display:none!important}
.manual-top{background:white;color:#102c58;padding:0 0 12px}
.manual-top :is(h2,p){color:#102c58}
.manual-group{margin:0 0 10px}
.manual details,.manual-tip{break-inside:avoid}
.manual-heading{break-after:avoid}
.manual summary{padding:7px 12px}
.manual-body{padding:4px 0}
.manual-body li{line-height:1.6;padding:2px}
}
</style>
<div class="guide-box manual" id="guide-start">
<section class="manual-top" aria-labelledby="manual-title">
<h2 id="manual-title">دليل التشغيل اليومي والتقارير</h2>
<p>نطاق العمل والعملات والعهد · الإصدار الرابع · {{count($manualSections)}} فصلًا · {{$manualCount}} موضوعًا<br>اتبع الخطوات بحسب دورك. تظهر لك روابط الشاشات المتاحة في فرعك فقط.</p>
<div class="manual-links">
<a href="{{url('/')}}?guide=operations-v1&amp;edition=4-scope&amp;download=1" download="SarahTech-Operations-AR.pdf">تنزيل دليل الاستخدام PDF</a>
<a href="{{url('/')}}?guide=operations-v1&amp;edition=4-scope" target="_blank" rel="noopener">فتح الدليل</a>
<a href="#help-centers" id="read-centers">دليل المراكز والعملات</a>
</div>
</section>
<div class="manual-tools guide-search" hidden>
<label>البحث في الدليل<input id="guide-query" type="search" placeholder="مثل سند قبض، إقفال، استعادة" autocomplete="off"></label>
<label>الفصل<select id="guide-section"><option value="">جميع الفصول</option>
@foreach($manualSections as $ix=>$unitGuide)<option value="s{{$ix}}">{{$unitGuide[0]}}</option>@endforeach
<option value="proposal">دليل المراكز فقط</option></select></label>
</div>
<div class="manual-status" hidden>
<span role="status" aria-live="polite" id="guide-result"></span>
<button type="button" id="guide-all">فتح الكل</button><button type="button" id="guide-clear">مسح البحث</button>
</div>
@foreach($manualSections as $ix=>[$category,$sectionName,$topics,$hint])
<section class="manual-group" data-section="s{{$ix}}" aria-labelledby="chapter-{{$ix}}">
<div class="manual-heading"><span class="manual-num" dir="ltr">{{sprintf('%02d',$ix+1)}}</span><div><small>{{$category}}</small><h2 id="chapter-{{$ix}}">{{$sectionName}}</h2></div></div>
@foreach($topics as [$topicId,$topicTitle,$routes,$steps])
<details id="help-{{$topicId}}" @if($topicId===0) open @endif>
<summary>{{$topicTitle}}</summary>
<div class="manual-body">
<ol>@foreach($steps as $step)<li>{{$step}}</li>@endforeach</ol>
@php
$goTo=[];
foreach(explode(' ',$routes) as $urlPart){
    [$screen,$kindKey]=array_pad(explode('?type=',$urlPart,2),2,null);
    if(!isset($visiblePages[$screen]))continue;
    $goTo[$urlPart]=$kindKey===null?$visiblePages[$screen]:($manualTypes[$kindKey]??$visiblePages[$screen]);
}
@endphp
@if($goTo)
<div class="manual-links">@foreach($goTo as $destination=>$caption)<a href="{{$base}}/{{$destination}}">فتح {{$caption}} ←</a>@endforeach</div>
@endif
</div></details>
@endforeach
<p class="manual-tip">{{$hint}}</p>
<a class="manual-return" href="#guide-start">العودة إلى البحث ↑</a>
</section>
@endforeach
<section class="manual-plan" data-section="proposal" id="proposal-area" aria-labelledby="centers-head">
<h2 id="centers-head">شجرة الحسابات ومراكز التكلفة · الإصدار الرابع</h2>
<p>ابدأ بالهيكل الإداري، ثم جهّز البطاقة والحساب والعهدة. الأمثلة للتدريب فقط. يتضمن الملف خطوات التشغيل الحالية ثم التصوّر السابق موضحًا بصفته وثيقة تاريخية.</p>
<div class="manual-links">
<a href="{{url('/')}}?guide=cost-centers-v3&amp;edition=4-scope" target="_blank" rel="noopener">فتح دليل المراكز PDF</a>
<a href="{{url('/')}}?guide=cost-centers-v3&amp;edition=4-scope&amp;download=1" download="SarahTech-Centers-V4-AR.pdf">تنزيل دليل المراكز</a>
</div>
<details id="help-centers">
<summary>من إعداد الورشة إلى مراجعة أرصدتها</summary>
@foreach([0,6,7] as $chapter)
@foreach($manualSections[$chapter][2] as $topic)
<h3>{{$topic[1]}}</h3><ol>@foreach($topic[3] as $step)<li>{{$step}}</li>@endforeach</ol>
@endforeach
@endforeach
</details>
<a class="manual-return" href="#guide-start">العودة إلى البحث ↑</a>
</section>
</div>
<script>
(()=>{
const root=document.getElementById('guide-start'),q=root.querySelector('#guide-query'),select=root.querySelector('#guide-section');
const result=root.querySelector('#guide-result'),expand=root.querySelector('#guide-all'),clear=root.querySelector('#guide-clear');
const norm=s=>s.toLowerCase().replace(/[أإآ]/g,'ا').replace(/ى/g,'ي').replace(/[ـً-ٟ]/g,'').replace(/[٠-٩]/g,n=>String(n.charCodeAt(0)-1632)).trim();
const groups=[...root.querySelectorAll('[data-section]')].map(group=>{
 const heading=group.querySelector('.manual-heading')||group.querySelector('h2');
 const extras=(group.querySelector('.manual-tip')||group.querySelector('p')).textContent;
 const shared=norm(heading.textContent+' '+extras);
 const items=[...group.querySelectorAll('details')].map(el=>({el,text:shared+' '+norm(el.textContent)}));
 return {group,items,plan:group.dataset.section==='proposal'};
});
const all=groups.flatMap(g=>g.items.map(i=>i.el)),proposal=document.getElementById('help-centers');
root.querySelector('.manual-tools').hidden=false;root.querySelector('.manual-status').hidden=false;
const shown=()=>all.filter(d=>!d.hidden && (d!==proposal||select.value==='proposal'||q.value.trim()));
function label(){
 const visible=shown();expand.disabled=!visible.length;
 expand.textContent=visible.length&&visible.every(d=>d.open)?'طي الكل':'فتح الكل';
}
function filter(){
 const terms=norm(q.value).split(/\s+/).filter(Boolean);let count=0,plan=false;
 for(const {group,items,plan:isPlan} of groups){
  let matches=0;
  for(const {el,text} of items){
   el.hidden=!!(select.value&&select.value!==group.dataset.section)||!terms.every(t=>text.includes(t));
   el.open=!el.hidden&&(terms.length>0||select.value!==''||el.id==='help-0');
   if(!el.hidden)matches++;
  }
  group.hidden=!matches;
  if(isPlan)plan=!!matches;else count+=matches;
 }
 result.textContent=(!count&&!plan)?'لا توجد نتائج. جرّب كلمة أقصر أو اختر جميع الفصول.':count?'موضوعات التشغيل المطابقة · '+count+(plan&&terms.length?' · ونتيجة في التصوّر':''):'دليل المراكز فقط';
 label();
}
q.addEventListener('input',filter);select.addEventListener('change',filter);
clear.onclick=()=>{q.value='';select.value='';filter();q.focus()};
expand.onclick=()=>{const items=shown(),open=items.some(d=>!d.open);for(const d of items)d.open=open;label()};
for(const d of all)d.addEventListener('toggle',label);
function jump(){
 const target=all.find(d=>'#'+d.id===location.hash);
 if(target){q.value='';select.value=target===proposal?'proposal':'';filter();target.open=true;(target===proposal?document.getElementById('proposal-area'):target).scrollIntoView()}
 else if(location.hash==='#guide-start'){q.value='';select.value='';filter();root.scrollIntoView()}
}
root.querySelectorAll('a[href^="#"]').forEach(a=>a.addEventListener('click',()=>{if(a.hash===location.hash)jump()}));
window.addEventListener('hashchange',jump);filter();jump();
let saved;
window.addEventListener('beforeprint',()=>{
 if(saved)return;
 saved=[...groups.map(g=>g.group),...all].map(el=>[el,el.hidden,el.open]);
 for(const [el] of saved){el.hidden=false;if(el.tagName==='DETAILS')el.open=el!==proposal}
});
window.addEventListener('afterprint',()=>{if(saved)for(const [el,hidden,open] of saved){el.hidden=hidden;if(el.tagName==='DETAILS')el.open=open}saved=null;label()});
})();
</script>
@if(!empty($standalone))</main></body></html>@endif

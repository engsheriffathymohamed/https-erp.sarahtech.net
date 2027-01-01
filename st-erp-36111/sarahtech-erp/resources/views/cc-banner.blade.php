<style>
.cc{--ink:#173460;--sea:#08796e;min-width:0;overflow-wrap:anywhere}
.cc h2,.cc h3{color:var(--ink);margin:0 0 12px}.cc h3{font-size:1rem}
.cc .cc-grid{display:grid;gap:14px;grid-template-columns:repeat(auto-fit,minmax(min(215px,100%),1fr));margin:12px 0;align-items:end}
.cc .cc-grid>*{min-width:0}.cc :is(select,input,textarea){max-width:100%;min-width:0;width:100%}
.cc input[type=checkbox]{width:18px;min-height:18px;height:18px;vertical-align:middle;accent-color:var(--sea);margin:0 4px}
.cc .cc-check{display:flex;align-items:center;flex-direction:row;font-size:.88rem;font-weight:500;gap:6px}
.cc small,.cc .dim{color:#536983}.cc .hint{background:#edf7f6;border-inline-start:4px solid var(--sea);padding:12px 16px;border-radius:9px;line-height:1.9}
.cc .cc-head{background:var(--ink);color:#fff;border-radius:16px;padding:18px 22px;margin:0 0 14px}.cc .cc-head h2{color:white}.cc .cc-head p{margin:3px 0;color:#e5f3ff!important}.cc .cc-head h2{color:#fff!important}.cc.panel{display:block}.cc .cc-row label{min-width:0}.cc .cc-row{margin-block:14px}
.cc .cc-number{font-variant-numeric:tabular-nums;direction:ltr;unicode-bidi:isolate}
.cc summary{cursor:pointer;font-weight:700;padding:11px 0;color:var(--ink)}
.cc .cc-list{max-height:310px;overflow:auto;display:grid;gap:8px;grid-template-columns:repeat(auto-fit,minmax(min(260px,100%),1fr));padding:8px 0}
.cc [hidden]{display:none!important}.cc .cc-row{display:flex;gap:9px;flex-wrap:wrap;align-items:center;margin:8px 0}
.cc .cc-pill{color:#065c55;background:#daf5ef;padding:4px 10px;border-radius:10px;font-size:.87rem}.cc .wait{background:#fff1d8;color:#854208}
.cc .scroll{overflow:auto;max-width:100%}.cc th,.cc td{white-space:normal;min-width:94px}.cc td:last-child{font-weight:700}.cc .pair{min-width:175px}
.cc td form{margin:4px 0}.cc .cc-micro{padding:7px 11px;min-height:36px;font-size:.85rem}.cc .warn{color:#952630}
.cc .cc-line{display:grid;grid-template-columns:2fr 1fr 1fr auto;gap:10px;align-items:end;margin-bottom:12px}
.cc .cc-line>*{min-width:0}.cc input:invalid:focus{outline-color:#c47915}
@media(max-width:670px){.cc .cc-line{grid-template-columns:minmax(0,1fr) minmax(0,1fr)}.cc .cc-line label:first-child{grid-column:1/-1}.cc .cc-grid{grid-template-columns:1fr}.cc .cc-head{padding:15px}.cc .cc-head h2{font-size:1.07rem}.cc .cc-row>*{max-width:100%}}
@media print{.cc .no-paper,.cc.no-paper{display:none!important}.cc td,.cc th{font-size:9pt;min-width:0}.cc .scroll{overflow:visible}.cc table{min-width:0;width:100%}}
</style>
@if(!$flow->active && $page!=='workshops')
<section class="cc no-paper"><div class="hint"><strong>تسجيل الحركات متوقف حتى تجهيز المراكز. راجع حالة البطاقة وتفعيل المراجعة.</strong> المستندات السابقة متاحة. @if($user->owner)<a href="{{$base}}/workshops">تجهيز المنشأة ←</a>@else تواصل مع المالك لتحديد الصلاحيات. @endif</div></section>
@elseif($flow->active && in_array($page,['dashboard','centers','chart','ledger','trial','position','income_statement','annual','cashflows','documents','accounts','cash','assets','exchange','valuation','journal','dues']))
<div class="cc no-paper"><p class="hint">تظهر في الدفاتر الحركات المُرحّلة فقط. @if($flow->limited)العرض التشغيلي يقتصر على المراكز المخوّلة والحركات المرتبطة بها. @endif <a href="{{$base}}/journal">متابعة المراجعة</a> @if($financial&&empty($queueOnly)) · <a href="{{$base}}/valuation_usd?{{http_build_query(request()->only('from','to','gl'))}}">التقييم حسب المركز بالدولار</a>@endif
@if($user->owner) · <a href="{{$base}}/workshops">بطاقات المراكز</a>@endif</p></div>
@endif
@if($page==='detail'&&isset($doc)&&$flow->active)
@php($info=$db->table('cc_queue')->where('doc',$doc->id)->first())
@if($info)<div class="cc"><p class="hint">{{$flow->allowed[$info->center]['name']??$info->center}} · {{$info->ref}} · تاريخ العملية {{$info->day}} · تسجيل {{$info->actor}} في {{$info->created}} · اعتماد {{$info->review_name}} في {{$info->approved}} UTC</p></div>@endif
@endif
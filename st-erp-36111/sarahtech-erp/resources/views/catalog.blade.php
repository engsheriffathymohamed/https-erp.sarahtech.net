@php
$glyphs=[
'customer'=>'M15 20v-2a5 5 0 0 0-5-5H7a5 5 0 0 0-5 5v2 M8.5 10a3.5 3.5 0 1 0 0-7 3.5 3.5 0 1 0 0 7 M16 4a3 3 0 0 1 0 6 M18 14q4 1 4 6',
'supplier'=>'M2 5h12v12H8m-4 0H2V5m12 4h4l4 5v3h-2m-4 0h-2 M6 19a2 2 0 1 0 0-4 2 2 0 1 0 0 4 M18 19a2 2 0 1 0 0-4 2 2 0 1 0 0 4',
'rep'=>'M3 5h18v15H3z M9 3v4m6-4v4 M15 11h3m-3 4h3 M9 13a1.7 1.7 0 1 0 0-3.4A1.7 1.7 0 1 0 9 13 M6 17q3-5 6 0',
'item'=>'M3 7l9-5 9 5v10l-9 5-9-5z M3 7l9 5 9-5M12 12v10M7.5 4.5l9 5',
'store'=>'M2 21V8l10-6 10 6v13H2z M6 21V10h12v11 M6 14h12M6 18h12',
'cash'=>'M3 6v13a2 2 0 0 0 2 2h15V7H5a2 2 0 0 1 0-4h12v4 M21 12h-6v5h6z M17 14.5h.3'
];
$url=$base.'/catalog?kind='.$kind;
$pager=fn($p)=>$base.'/catalog?'.http_build_query(['kind'=>$kind,'q'=>$cat['q'],'p'=>$p]).'#records';
$target=match($kind){'item','store'=>'inventory','cash'=>'cash',default=>'accounts'};
$action=match($target){'inventory'=>'الرصيد المخزني','cash'=>'حركة الخزنة',default=>'رصيد الطرف'};
$contact=$cat['contact'];
$label=$cat['label'];
@endphp
<style>
.directory{--edge:#dbe4f2;--deep:#173468;--tint:#eff4ff}
.directory .categories{display:grid;grid-template-columns:repeat(6,minmax(0,1fr));gap:10px;margin-bottom:18px}
.directory .category{border:1px solid var(--edge);padding:13px 14px;border-radius:14px;background:white;color:var(--ink);font-size:15px;display:grid;grid-template-columns:1fr auto;align-items:center;gap:6px 4px;transition:background .16s}
.directory .category:hover{background:var(--tint);border-color:#a6bde5}
.directory .category[aria-current]{color:white;background:var(--deep);border-color:var(--deep);box-shadow:0 4px 10px #163b7420}
.directory .category strong{font-size:20px;line-height:1.3}
.directory .category span{grid-column:1/-1}
.directory .category svg{color:var(--brand);width:23px;height:23px}
.directory .category[aria-current] svg{color:var(--aqua)}
.directory .panel{padding:0;overflow:hidden}
.directory .dir-form,.directory .dir-toolbar,.directory .dir-foot{padding:18px 22px}
.directory .dir-form{display:grid;grid-template-columns:1.35fr 1fr 1fr auto;align-items:end;gap:14px 16px}
.directory .dir-form.simple{grid-template-columns:1.6fr 1fr auto}
.directory .dir-top,.directory .dir-toolbar,.directory .dir-foot,.directory .dir-title,.directory .dir-code,.directory .dir-search,.directory .dir-person{display:flex;align-items:center;gap:10px}
.directory .dir-top,.directory .dir-toolbar,.directory .dir-foot{justify-content:space-between;flex-wrap:wrap}
.directory .dir-top,.directory .hint{grid-column:1/-1}
.directory .dir-top small{color:var(--green);font-weight:600;font-size:13px}
.directory .dir-top small bdi{display:inline-block;background:var(--green-bg);padding:2px 8px;border-radius:6px}
.directory .creator summary{display:block;cursor:pointer;list-style:none;padding:16px 22px}
.directory .creator summary::-webkit-details-marker{display:none}
.directory .creator summary:focus-visible{outline-offset:-4px}
.directory .dir-title{font-size:17px;font-weight:700;color:var(--brand)}
.directory .dir-title svg{color:var(--brand)}
.directory .creator[open] .dir-title svg{transform:rotate(45deg)}
.directory .creator[open] .dir-title{color:var(--ink)}
.directory .creator .dir-form{padding-top:0}
.directory .creator:not([open]) summary{background:var(--tint)}
.directory .dir-card .dir-actor{text-align:right}
.directory .dir-card .dir-code{justify-self:right}
@media(max-width:1000px){.directory .dir-card .dir-code{justify-self:left}.directory .creator summary{padding:14px 15px}}
.directory .dir-form button{height:46px}
.directory label small{font-size:13px;font-weight:500}
.directory .hint{font-size:13px}
.directory .dir-search{flex:1;max-width:510px}
.directory .dir-search label{position:relative;flex:1}
.directory .dir-search svg{position:absolute;inset-inline-start:12px;top:13px;color:var(--muted)}
.directory .dir-search input{margin:0;padding-inline-start:40px}
.directory .dir-row{display:grid;grid-template-columns:minmax(0,1.5fr) minmax(0,1fr) minmax(0,1fr) minmax(0,.7fr) 128px;align-items:center;padding:11px 22px;gap:9px 14px;border-top:1px solid var(--soft);overflow-wrap:anywhere}
.directory .dir-row.simple{grid-template-columns:minmax(0,2fr) minmax(0,1fr) minmax(0,.8fr) 128px}
.directory .dir-label{background:#f6f8fc;color:var(--muted);font-size:13px;font-weight:700}
.directory .dir-card:hover{background:#fbfcff}
.directory .dir-avatar{background:var(--tint);color:var(--deep);border-radius:10px;width:36px;height:36px;flex:none;display:grid;place-items:center;font-weight:700}
.directory .dir-person strong{display:block;font-weight:700}
.directory .dir-person small{font-size:12px;display:block}
.directory .dir-code{justify-self:start;background:#edf3ff;color:#1b458e;font-weight:700;max-width:100%;padding:4px 9px;border-radius:7px;font-size:14px}
.directory .dir-link{display:inline-flex;gap:5px;align-items:center;font-size:14px;min-height:44px}
.directory .dir-link svg{width:16px}
.directory .dir-empty{padding:34px 15px;text-align:center;border-top:1px solid var(--soft)}
.directory .dir-empty svg{margin:0 auto 10px;color:var(--brand);width:35px;height:35px}
.directory .dir-empty strong{display:block;font-size:17px}
.directory .dir-empty p{margin-top:5px}
.directory .dir-foot{border-top:1px solid var(--line);font-size:14px}
.directory .dir-foot a{display:inline-flex;align-items:center;min-height:44px}
.directory .dir-foot span{margin-inline:10px}
.directory .dir-phone{display:inline-flex;align-items:center;min-height:42px;color:var(--ink)}
.directory .dir-toolbar h2 small{font-size:13px}
.directory #records{scroll-margin-top:90px}
@media(max-width:1150px){
.directory .categories{grid-template-columns:repeat(3,1fr)}
.directory .category{padding:10px;display:flex;gap:8px}
.directory .category strong{margin-inline-start:auto;order:3;font-size:16px}
.directory .dir-form,.directory .dir-form.simple{grid-template-columns:repeat(2,minmax(0,1fr))}
.directory .dir-form.simple button{grid-column:1/-1;justify-self:start}
}
@media(max-width:1000px){
.directory .dir-label{display:none}
.directory .dir-row.dir-card{grid-template-columns:minmax(0,1fr) auto;padding:14px 18px;gap:6px 10px}
.directory .dir-code,.directory .dir-link{justify-self:end;grid-column:2;max-width:160px}
.directory .dir-actor{font-size:13px;color:var(--muted);grid-column:1}
.directory .dir-actor:before{content:"أضافه "}.directory .dir-link{grid-row:2}
.directory .dir-card.simple .dir-actor{grid-row:2}
.directory .dir-search{flex-basis:100%;max-width:none}
}
@media(max-width:600px){
.directory .categories{gap:7px;margin-bottom:13px}
.directory .category{display:grid;padding:9px 10px;gap:3px;grid-template-columns:1fr auto;border-radius:11px;font-size:14px}
.directory .category strong{order:0}
.directory .category svg{width:19px;height:19px}
.directory .dir-form,.directory .dir-form.simple{grid-template-columns:minmax(0,1fr);gap:11px}
.directory .dir-form,.directory .dir-toolbar,.directory .dir-foot{padding:15px}
.directory .dir-form.simple button,.directory .dir-form button{justify-self:stretch;order:2}
.directory .dir-row.dir-card{padding-inline:14px}
.directory .dir-person{gap:7px}
.directory .dir-avatar{display:none}
.directory .dir-code{font-size:13px;max-width:124px}
.directory .dir-link{font-size:13px}
.directory .dir-search{flex-wrap:wrap;gap:6px}
.directory .dir-search label{min-width:130px}
.directory .dir-search button{padding-inline:13px}
.directory .dir-search input{padding-inline-start:10px}
.directory .dir-search svg{display:none}
.directory .dir-top{gap:6px}
}
</style>
<div class="directory">
<div class="categories" role="navigation" aria-label="فئات البيانات الأساسية">
@foreach($kinds as $k=>$caption)
<a class="category" href="{{$base}}/catalog?kind={{$k}}" @if($kind===$k) aria-current="page" @endif>
<svg aria-hidden="true" viewBox="0 0 24 24"><path d="{{$glyphs[$k]??$glyphs['cash']}}"/></svg>
<strong>{{$cat['counts'][$k]??0}}</strong><span>{{$caption}}</span></a>
@endforeach
</div>
@if($write)
<details class="panel creator" id="create-record" open>
<summary><span class="dir-top"><span class="dir-title"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>إضافة {{$label}}</span>
<small>الرمز المقترح <bdi dir="ltr">{{$cat['suggestion']}}</bdi></small></span></summary>
<form method="post" action="{{$base}}/entity" class="dir-form {{$contact?'':'simple'}}" id="catalog-form">
@if(!empty($flow->active))
<label>المركز<select name="center" required><option value="">اختر المركز</option>@foreach($flow->allowed as $cid=>$card)@if($card['active'])<option value="{{$cid}}" @selected(old('center')==$cid)>{{$card['name']}}</option>@endif @endforeach</select></label>
@endif
@csrf
<input type="hidden" name="kind" value="{{$kind}}"><input type="hidden" name="book" value="{{$slug}}">

<label>اسم ال{{$label}}<input required maxlength="150" name="name" dir="auto" value="{{old('name')}}" autocomplete="off"></label>
@if($contact)
<label>الهاتف <small>اختياري</small><input name="phone" type="tel" dir="ltr" maxlength="35" value="{{old('phone')}}" autocomplete="off"></label>
@endif
<label>الرمز <small>تلقائي أو يدوي</small><input name="code" dir="ltr" maxlength="50" value="{{old('code')}}" placeholder="{{$cat['suggestion']}}" aria-describedby="code-note" autocomplete="off"></label>
<button type="submit">حفظ ال{{$label}}</button>
<p class="hint" id="code-note">اترك الرمز فارغًا ليختار النظام الرقم المتاح عند الحفظ. لكل فئة تسلسل مستقل في هذه المنشأة.</p>
</form>
</details>
@if(!$errors->any() && ($cat['counts'][$kind]??0)>0)
<script>if(window.matchMedia('(max-width: 760px)').matches)document.getElementById('create-record').open=false;</script>
@endif
@endif
<section class="panel" id="records">
<div class="dir-toolbar">
<h2>{{$kinds[$kind]}} <small>· {{$cat['total']}} {{$cat['q']!==''?'نتيجة':'سجل'}}</small></h2>
<form role="search" method="get" action="{{$base}}/catalog#records" class="dir-search">
<input type="hidden" name="kind" value="{{$kind}}">
<label><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="10" cy="10" r="7"/><path d="m15 15 6 6"/></svg>
<input type="search" name="q" aria-label="بحث في {{$kinds[$kind]}}" maxlength="150" placeholder="{{$contact?'الاسم أو الرمز أو الهاتف':'الاسم أو الرمز'}}" value="{{$cat['q']}}"></label>
<button class="quiet">بحث</button>
@if($cat['q']!=='')<a class="btn quiet" href="{{$url}}#records">مسح</a>@endif
</form>
</div>
@if(count($cat['records']))
<div class="dir-row dir-label {{$contact?'':'simple'}}" aria-hidden="true"><span>الاسم</span><span>الرمز</span>@if($contact)<span>الهاتف</span>@endif<span>أضافه</span><span>التقرير</span></div>
<div role="list" aria-label="سجلات {{$kinds[$kind]}}">
@foreach($cat['records'] as $rec)
<div class="dir-row dir-card {{$contact?'':'simple'}}" role="listitem">
<div class="dir-person"><span class="dir-avatar" aria-hidden="true">{{mb_substr($rec->name,0,1)}}</span>
<div><strong><bdi>{{$rec->name}}</bdi></strong><small>رقم السجل <bdi>{{$rec->id}}</bdi></small>
@if(!$contact && $rec->phone)<small><bdi dir="ltr">{{$rec->phone}}</bdi></small>@endif
</div></div>
@if($rec->code!==null && $rec->code!=='')<bdi class="dir-code" dir="ltr">{{$rec->code}}</bdi>@else<small>دون رمز</small>@endif
@if($contact)
<div>@if($rec->phone && preg_match('/^\+?[0-9 ().\-]+$/D',$rec->phone))<a class="dir-phone" dir="ltr" href="tel:{{preg_replace('/[^\d+]/','',$rec->phone)}}">{{$rec->phone}}</a>@else<bdi dir="ltr">{{$rec->phone?:'—'}}</bdi>@endif</div>
@endif
<bdi class="dir-actor">{{$rec->actor}}</bdi>
<a class="dir-link" href="{{$base}}/{{$target}}?entity={{$rec->id}}" aria-label="{{$action}} · {{$rec->name}}">{{$action}}<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M20 12H4m6 6-6-6 6-6"/></svg></a>
</div>
@endforeach
</div>
@if($cat['pages']>1)
<div class="dir-foot"><small>عرض {{($cat['page']-1)*$cat['size']+1}} – {{min($cat['page']*$cat['size'],$cat['total'])}} من {{$cat['total']}}</small>
<div>@if($cat['page']>1)<a href="{{$pager($cat['page']-1)}}">السابق</a>@endif<span>{{$cat['page']}} / {{$cat['pages']}}</span>@if($cat['page']<$cat['pages'])<a href="{{$pager($cat['page']+1)}}">التالي</a>@endif</div></div>
@endif
@else
<div class="dir-empty"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="{{$glyphs[$kind]??$glyphs['cash']}}"/></svg>
@if($cat['q']!=='')<strong>لا توجد نتائج مطابقة</strong><p>جرّب جزءًا من الاسم أو الرمز. <a href="{{$url}}#records">عرض كل السجلات</a></p>
@else<strong>لا توجد سجلات في هذه الفئة بعد</strong>@if($write)<p>أضف أول {{$label}} من النموذج أعلاه.</p>@endif
@endif
</div>
@endif
</section>
</div>


{{-- Shared by every branch. Presentation only. --}}
<style id="sarahtech-ui-1">
@media screen {
:root{--deep:#173468;--edge:#dbe4f2;--mint:#5ce1ca;--radius:14px}
html{scroll-padding-block:78px 104px}
body{background:#f4f7fc}
#side{background:linear-gradient(175deg,#132f58,#112542 340px)}
#side .logo{padding-block:18px}
.menu-search{margin:0 14px;position:relative}
.menu-search svg{position:absolute;top:12px;right:12px;color:var(--nav-muted)}
.menu-search input{display:block;padding-inline:39px 9px;background:#ffffff0c;border-color:#ffffff33;color:white;height:44px;color-scheme:dark}
.menu-search input::placeholder{color:var(--nav-text);font-size:14px}
.menu-search small{display:block;margin:8px;color:white}
#side nav a.on{background:#244a82;box-shadow:inset -3px 0 var(--mint)}
#side nav a.on svg{color:var(--mint)}
#side nav small{padding-top:17px}
#side nav.searching{padding-top:10px}
#side nav.searching small{display:none}
header{box-shadow:0 2px 8px #172e5505}
.page-lead{display:flex;align-items:center;gap:13px;min-width:0;overflow-wrap:anywhere}
.page-lead h1{color:var(--ink);font-size:clamp(21px,2vw,27px);font-weight:800}
.page-icon,.launch svg{display:grid;place-items:center;color:var(--brand);background:var(--brand-soft);border-radius:12px}
.page-icon{width:54px;height:54px;flex:none;background:var(--deep);color:var(--mint);border-radius:16px}
.page-icon svg{width:27px;height:27px}
.title{margin-bottom:18px}
.title .actions:empty{display:none}
.panel,.metric,.welcome{border-color:var(--edge);box-shadow:0 4px 14px #18345805}
.panel h2,.panel h3{color:var(--deep)}
.panel h2{overflow-wrap:anywhere}
.panel>.section-head,.panel>h2:first-child{margin-bottom:10px}
.panel .row>*,.panel .grid>*{min-width:0;overflow-wrap:anywhere}
.panel .row label{min-width:min(174px,100%)}
.panel form.row>button{min-width:min(90px,100%)}
input:not([type=checkbox]):not(:focus):not(:disabled):not([readonly]),select:not(:focus):not(:disabled){border-color:#cbd8ea}
#side .menu-search input:not(:focus){border-color:#ffffff33}
.panel input:focus,.panel select:focus{border-color:var(--brand);outline:3px solid var(--brand-soft)}
button:not(.quiet):not(.bar):not([aria-pressed]):not(#close-menu),.btn:not(.quiet){font-weight:700}
button[aria-busy=true]{cursor:wait}
.quick-links,#main .fins .switches{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(128px,100%),1fr));gap:10px;margin:0 0 var(--gap);align-items:stretch}
#main .fins .switches{grid-template-columns:repeat(5,minmax(0,1fr));gap:8px}
.quick-links a,#main .fins .switches a{display:flex;align-items:center;justify-content:center;text-align:center;gap:8px;background:white;border:1px solid var(--edge);color:var(--deep);border-radius:12px;padding:9px;min-height:52px;font-size:14px;font-weight:700;line-height:1.55;overflow-wrap:anywhere}
.quick-links svg,.fins .switches svg{color:var(--brand)}
.quick-links a:hover,#main .fins .switches a:hover{background:var(--brand-soft);border-color:#adc3f0}
.quick-links a[aria-current],#main .fins .switches a[aria-current]{background:var(--deep);border-color:var(--deep);color:white}
.quick-links [aria-current] svg,.fins [aria-current] svg{color:var(--mint);background:transparent}
.quick-links.launch{grid-template-columns:repeat(6,minmax(0,1fr))}
.launch a{flex-direction:column;gap:5px;min-height:96px;border-radius:14px}
.launch svg{width:36px;height:36px;padding:7px}
.launch a:nth-child(2):not([aria-current]) svg{color:var(--violet);background:var(--violet-bg)}
.launch a:nth-child(3):not([aria-current]) svg{color:var(--green);background:var(--green-bg)}
.launch a:nth-child(4):not([aria-current]) svg{color:var(--amber);background:var(--amber-bg)}
.launch a:nth-child(5):not([aria-current]) svg{color:var(--deep);background:#ecf1f8}
.launch a:nth-child(6):not([aria-current]) svg{color:var(--red);background:var(--red-bg)}
.launch a[aria-current] svg{background:#ffffff15}
.metric{background:linear-gradient(100deg,var(--tint) -100%,white 55%);border-block-start:3px solid var(--tone)}
.metric .value{color:var(--ink)}
.counts a.row:hover{background:#f5f8ff}
.counts .row b,.count-chip{background:var(--brand-soft);color:var(--deep);padding:3px 11px;font-size:14px;font-weight:700;border-radius:20px}
.count-chip:empty{display:none}
#doc .section-head{padding:12px 0 8px}
#lines .line{background:#f7f9fd;border:1px solid var(--edge);border-radius:12px;margin-bottom:10px;padding:13px}
#lines .line:nth-child(even){background:white}
#addline{color:var(--brand);border:1px dashed #97b2eb;min-width:160px}
#doc .payment-heading{margin-top:10px}
#doc .totals{margin-top:0}
#doc .totals output{font-weight:800;color:var(--deep);overflow-wrap:anywhere}
.entry>.row:first-child{align-items:center}
.submit-row button{min-width:170px}
body[data-page=detail] .totals{line-height:2;color:var(--deep);gap:14px}
body[data-page=detail] .totals bdi{font-size:18px}
body[data-page=detail] a.row{padding-inline:10px}
body[data-page=detail] a.row:hover{background:var(--brand-soft)}
.periods{margin-top:7px;grid-column:1/-1;display:flex;align-items:center;flex-wrap:wrap;gap:7px;padding-bottom:10px;border-bottom:1px solid var(--soft);margin-bottom:4px}
.periods span{font-size:14px;color:var(--muted);margin-inline-end:5px}
#main .periods button{min-height:38px;background:#f5f8fd;color:var(--deep);border:1px solid var(--edge);font-size:14px;padding:5px 12px;border-radius:9px}
#main .periods button:hover,#main .periods button[aria-pressed=true]{background:var(--brand-soft);border-color:#9db9f5;color:var(--brand-hover)}
#filters .actions{grid-column:1/-1}
#filters [name=export]{margin-inline-start:auto}
.records .scroll{max-height:70vh}
.records .scroll table{margin:0}
.records .scroll th{position:sticky;top:0;z-index:1}
.panel .scroll th{background:#edf3fd;color:var(--deep);font-weight:700}
.panel .scroll td{vertical-align:middle;font-variant-numeric:tabular-nums}
.records td:first-child a,.recent td:first-child a{border-radius:8px;padding:4px 10px;background:var(--brand-soft);direction:ltr;display:inline-flex;align-items:center;justify-content:center}
.records .empty,.recent .empty{background:#f7faff;white-space:normal;line-height:2;padding:30px 12px}
#main .fins .panel{border-top-width:1px}
#main .fins .sheet>.head{border-bottom:1px solid var(--line);padding-bottom:10px}
#main .fins .sheet>.head h2{margin:0}
#main .fins .strong{margin-block:5px;background:#edf4ff;color:var(--deep)}
.highlights{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:12px;margin:0 0 14px}
.highlights>div{background:white;border:1px solid var(--edge);border-radius:14px;padding:15px;color:var(--muted);font-weight:600}
.highlights .amount{display:block;text-align:right;font-size:22px;color:var(--deep)}
.highlights>div:last-child{background:var(--deep);color:#d7e4fb;border-color:var(--deep)}
.highlights>div:last-child .amount,.highlights>div:last-child small{color:var(--mint)}
.highlights .amount.minus{color:var(--red)}
.highlights>div:last-child .amount.minus{color:#ffb9ba}
body:is([data-page=admin],[data-page=settings],[data-page=owner],[data-page=overview]) .panel>h2:first-child{padding-bottom:12px;border-bottom:1px solid var(--soft)}
.fins details summary,.panel details summary{cursor:pointer}
#main .fins .warning{border-inline-start:4px solid #da8e32;line-height:1.95}
.login{background:radial-gradient(ellipse at 10% 15%,#dceafe,transparent 58%),#f4f7fc}
.login .cover{background:radial-gradient(ellipse at 15% 10%,#23548a,transparent 65%),var(--deep)}
.signin h1{color:var(--deep)}
}
@media screen and (min-width:661px){
.records tbody tr:nth-child(even),.recent tbody tr:nth-child(even){background:#f9fbfe}
.records tbody tr:hover,.recent tbody tr:hover{background:#eff5ff}
}
@media screen and (max-width:1120px){
#main .fins .switches a,.related a{flex-direction:column;gap:4px;padding:7px 4px}
.related{grid-template-columns:repeat(auto-fit,minmax(98px,1fr))}
}
.switch-toggle{display:none}
@media screen and (max-width:840px){
#main .switch-toggle{display:flex;justify-content:space-between;width:100%;margin-bottom:12px;font-size:15px;color:var(--deep)}
.switch-toggle:after{content:'+';color:var(--brand);font-size:19px;line-height:1}
.switch-toggle[aria-expanded=true]:after{content:'−'}
#main .switch-toggle[aria-expanded=false]+#module-links{display:none}
#main #module-links{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:7px;padding:0;overflow:visible}
#main #module-links a{justify-content:flex-start;text-align:right;padding:8px;gap:6px;flex-direction:row}
#main .periods button{min-height:44px}
.quick-links,#main .fins .switches{gap:7px}
#main .fins .switches{display:flex;flex-wrap:nowrap;overflow:auto;scrollbar-width:thin;overscroll-behavior-inline:contain;padding:4px}
#main .fins .switches a{flex:none;flex-direction:row;min-height:46px;padding:7px 12px;gap:7px}
}
@media screen and (max-width:660px){
.page-icon{width:42px;height:42px;border-radius:12px}
.page-icon svg{width:22px;height:22px}
.page-lead{gap:9px}
.title{gap:9px;margin-bottom:14px}
.title .actions{max-width:100%;margin-inline-start:auto}
.quick-links.launch{grid-template-columns:repeat(3,minmax(0,1fr))}
.launch a{font-size:13px;min-height:78px;padding:7px 3px;gap:3px}
.launch svg{width:31px;height:31px;padding:5px}
.related{display:flex;overflow-x:auto;scrollbar-width:thin;padding:4px;overscroll-behavior-inline:contain}
.related a{flex:none;padding:7px 10px;flex-direction:row;min-height:46px;gap:6px}
.periods span{display:none}
.periods{gap:5px}
#doc .doc-fields>label:has([name=gl_code]),#filters>label:has([name=q]),#filters>label:has([name=gl]){grid-column:1/-1}
body[data-page=inventory] #filters>label:has([name=entity]){grid-column:1/-1}
#main .periods button{flex:auto;padding-inline:6px;font-size:13px}
.records .scroll{max-height:none}
.records .labeled tr{border:1px solid var(--edge);border-radius:12px;margin-bottom:12px;padding:9px 12px}
.records .labeled tr:last-child{margin-bottom:0}
.records .labeled td+td{border-top:1px solid var(--soft);padding-block:7px}
.records .labeled td:first-child{color:var(--deep)}
.records .labeled td:first-child a{justify-content:center}
#lines .line{padding:10px}
#lines .line [data-remove]{left:10px;top:39px}
#addline{width:100%}
.highlights{grid-template-columns:1fr;gap:6px}
.highlights>div{display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;padding:9px 12px;gap:4px}
.highlights .amount{font-size:17px}
.highlights span{font-size:14px}
#main .fins .sheet .row{gap:6px}
#main .fins .sheet .row span{flex:1;min-width:min(115px,100%)}
.panel .row label{min-width:100%}
#filters .actions{flex-wrap:wrap}
#main .fins form.inputs[method=get]{grid-template-columns:repeat(2,minmax(0,1fr));gap:10px}
#main .fins form.inputs[method=get] label:has(select),#main .fins form.inputs[method=get] .btn,#main .fins form.inputs[method=get] button[type=submit]{grid-column:1/-1}
#main .fins form.inputs[method=get]>button{grid-column:1/-1}
#main .fins form.inputs[method=get] input[type=date]{font-size:15px}
}
@media print{
.menu-search,.page-icon,.quick-links,.periods,.highlights,.count-chip#payment-unit:empty{display:none!important}
}
</style>
<script>
document.addEventListener('DOMContentLoaded',()=>{
    const search=document.querySelector('.menu-search');
    if(!search)return;
    const field=search.querySelector('input'),nav=document.getElementById('app-links');
    const normalize=s=>s.toLowerCase().replace(/[أإآ]/g,'ا').replace(/[\u0640\u064B-\u065F]/g,'').trim();
    const pages=Array.from(nav.querySelectorAll('a'),a=>[a,normalize(a.textContent)]);
    search.hidden=false;
    field.addEventListener('input',()=>{
        const term=normalize(field.value);
        nav.classList.toggle('searching',!!term);
        for(const [link,name] of pages)link.hidden=!name.includes(term);
        search.querySelector('small').hidden=!!nav.querySelector('a:not([hidden])');
    });
    document.getElementById('side').addEventListener('keydown',event=>{
        if(event.target===field && event.key==='Enter'){
            event.preventDefault();
            nav.querySelector('a:not([hidden])')?.click();
        }
        if(event.key!=='Tab'||!document.getElementById('side').classList.contains('visible'))return;
        const first=document.getElementById('close-menu');
        const last=Array.from(nav.querySelectorAll('a:not([hidden])')).pop()||field;
        if((event.shiftKey && event.target===first)||(!event.shiftKey && event.target===last)){
            event.stopPropagation();event.preventDefault();
            (event.shiftKey?last:first).focus();
        }
    });
    for(const strip of document.querySelectorAll('.switches,.quick-links.related')){
        const toggle=document.createElement('button');
        toggle.type='button';
        toggle.className='quiet switch-toggle';
        toggle.textContent=strip.classList.contains('switches')?'التقارير المالية':'شاشات ذات صلة';
        strip.id='module-links';
        toggle.setAttribute('aria-controls',strip.id);
        toggle.setAttribute('aria-expanded','false');
        toggle.addEventListener('click',()=>{
            toggle.setAttribute('aria-expanded',String(toggle.getAttribute('aria-expanded')!=='true'));
        });
        strip.before(toggle);
    }
    // Set GET filters only. Keep applying and exporting separate user actions.
    const today="{{date('Y-m-d')}}";
    const ranges=[
        ['هذا الشهر',today.slice(0,8)+'01',today],
        ['الشهر السابق',"{{date('Y-m-01',strtotime('first day of last month'))}}","{{date('Y-m-t',strtotime('first day of last month'))}}"],
        ['هذه السنة',today.slice(0,4)+'-01-01',today]
    ];
    for(const form of document.querySelectorAll('#main form[method="get"]')){
        const from=form.querySelector('input[type=date][name=from]'),to=form.querySelector('input[type=date][name=to]');
        if(!from||!to)continue;
        const group=document.createElement('div');
        group.className='periods';
        group.setAttribute('role','group');group.setAttribute('aria-label','تعبئة تاريخَي الفترة');
        const caption=document.createElement('span');
        caption.textContent='تحديد الفترة';
        group.append(caption);
        for(const [label,start,end] of ranges){
            const b=document.createElement('button');
            b.type='button';b.textContent=label;
            const refresh=()=>b.setAttribute('aria-pressed',String(from.value===start&&to.value===end));
            b.addEventListener('click',()=>{
                from.value=start;to.value=end;
                for(const input of [from,to])input.dispatchEvent(new Event('input',{bubbles:true}));
            });
            from.addEventListener('input',refresh);to.addEventListener('input',refresh);
            refresh();group.append(b);
        }
        form.prepend(group);
    }
    const rows=document.querySelector('#lines'),count=document.querySelector('#line-count');
    if(rows&&count){
        const refresh=()=>count.textContent=rows.childElementCount;
        new MutationObserver(refresh).observe(rows,{childList:true});refresh();
    }
    const currency=document.querySelector('#doc [name=currency]'),unit=document.getElementById('payment-unit');
    if(currency&&unit){
        const refresh=()=>unit.textContent=currency.value;
        currency.addEventListener('change',refresh);refresh();
    }
});
</script>
<style>
/* SarahTech · shared application layout */
:root{
 --ink:#112e3b;--deep:#103847;--muted:#506675;--line:#d5e1e5;--edge:#dae5e7;--soft:#e9eff1;
 --night:#0d2936;--brand:#007569;--brand-hover:#00594f;--brand-soft:#e3f5f0;
 --sea:var(--brand);--aqua:#69dfc0;--mint:var(--aqua);--bg:#f3f6f7;--nav-text:#d7e5e9;--nav-muted:#a3bec7;--nav-hover:#1a4050;
 --radius:13px;--shadow:0 2px 5px #132e3b05,0 8px 24px #132e3b03;
 --digits:"Segoe UI",Arial,sans-serif;--accent:#d8b269;
}
@media screen{
body{background:var(--bg);color:var(--ink);font-weight:500}
body :is(a,button,select,input,textarea,summary):focus-visible{outline:3px solid #b96a0a;outline-offset:3px}
body :is(button,.btn){border-radius:9px;font-weight:700}
body :is(input:not([type=checkbox],[type=radio]),select,textarea){border-radius:8px;border-color:#c4d3d8}
body input::placeholder,body textarea::placeholder{color:#657987}
#main .panel :is(input,select,textarea):focus{outline:3px solid #008b7633;border-color:var(--brand)}
body :is(input[type=checkbox],input[type=radio]){accent-color:var(--brand)}
body .quiet:not(.logout):not(.menu):not(:disabled){color:var(--deep);border-color:var(--line)}
body .quiet:not(.logout):not(.menu):hover:not(:disabled){background:#edf6f5;color:#005a54;border-color:#94bfb7}
body .shell>header{box-shadow:0 1px 0 #25464e05;gap:14px;min-height:70px}
header .switch select{background:#fff;border-color:#cddcdf;font-weight:700}
header .avatar{background:var(--deep);color:white;text-transform:uppercase;font-family:var(--digits);border-radius:50%;box-shadow:0 0 0 3px #e5f1f2}
header .identity small{font-weight:600;color:var(--muted)}
#side{background:linear-gradient(162deg,#103744,#0b2532 58%);scrollbar-color:#38616e #0b2633}
#side .logo{padding:18px 14px 20px;font-size:22px;letter-spacing:-.65px}
#side .menu-search input{background:#ffffff0b;color:white}
#side .menu-search input:focus{outline:2px solid var(--aqua)}
#side nav{padding-inline:12px}
#side nav small{padding:17px 12px 5px;display:flex;align-items:center;gap:9px;color:#a8c6cc;font-size:12px;font-weight:700}
#side nav small:after{content:"";height:1px;flex:1;background:#ffffff1c}
#side nav.searching small{display:none}
#side nav a{color:var(--nav-text);padding:8px 12px;line-height:1.6;font-weight:600;font-size:14px;gap:12px;border-radius:8px}
#side nav a svg{color:#9cbbc4;stroke-width:1.7}
#side nav a.on{background:#105752;box-shadow:inset -3px 0 var(--mint);color:white;font-weight:700}
#side nav a.on svg,#side nav a:hover svg{color:var(--aqua)}
#side a:focus-visible{outline-color:var(--aqua)}
#side .status{color:#c2d6de;font-size:13px}
#jump-open{display:flex;align-items:center;gap:10px;padding:9px 14px;min-height:44px;background:var(--bg);color:var(--muted);border:1px solid var(--line);font-size:14px;font-weight:600}
#jump-open:hover{border-color:#90b3b8;color:var(--brand)}
#jump-open kbd{font:600 11px var(--digits);border:1px solid var(--line);background:white;color:var(--muted);border-radius:5px;padding:4px 7px;margin-inline-start:30px}
#jump{padding:18px 20px;width:min(490px,92vw);max-height:85dvh;border-radius:16px;border:1px solid var(--line);color:var(--ink);box-shadow:0 18px 80px #08263040}
#jump::backdrop{background:#09263288;backdrop-filter:blur(3px)}
#jump .jump-head,#jump a{display:flex;align-items:center;gap:12px}
#jump .jump-head{justify-content:space-between;margin-bottom:8px;font-size:18px}
#jump .jump-head button{font:22px var(--digits);width:44px}
#jump input{margin:4px 0 12px;width:100%}
#jump nav{max-height:46dvh;overflow-y:auto;padding:5px}
#jump a{padding:11px;color:var(--deep);border-radius:8px;min-height:44px}
#jump a svg{color:var(--brand)}
#jump a:is(:hover,:focus-visible,[aria-current]){background:var(--brand-soft)}
#jump a[aria-current]:after{content:"الحالية";font-size:12px;margin-inline-start:auto;color:var(--brand)}
#main .title{margin:0 0 20px;gap:14px;justify-content:space-between}
#main .page-icon{width:51px;height:51px;background:white;border:1px solid #ccdfdf;border-radius:13px;color:var(--brand);box-shadow:var(--shadow)}
#main .page-icon svg{width:25px;height:25px;stroke-width:1.8}
#main .eyebrow{color:var(--muted);font-size:13px;font-weight:600;line-height:1.55;margin:0 0 2px}
#main .eyebrow span{color:#718d9b}
#main .page-lead h1{font-size:clamp(21px,1.8vw,28px);line-height:1.42}
.page-date{font-size:14px;font-weight:600;color:var(--muted);display:inline-flex;align-items:center;gap:7px;padding-inline-end:6px}
.page-date svg,#jump-open svg{width:18px;height:18px}
#main :is(.directory,.cc,.tb,.gl,.fins,.coa){--ink:#112e3b;--deep:#103847;--edge:#d7e4e7;--tint:#ebf7f4;--sea:var(--brand)}
#main :is(.panel,.metric,.welcome){border-color:var(--edge);box-shadow:var(--shadow);border-radius:var(--radius)}
#main .panel h2{font-weight:750}
#main .panel :is(h2,h3){line-height:1.55}
#main .cc .cc-head{background:linear-gradient(105deg,#105449,#103847 76%);border-radius:var(--radius);padding:17px 21px}
#main .cc .cc-head h2{margin-bottom:4px}
#main .cc .cc-head p{color:#d3edeb!important}
#main .cc .hint{background:#e7f4f1;border-color:#258475;line-height:1.8}
#main .cc.no-paper>.hint{margin:0 0 16px;padding:10px 15px;font-size:14px}
#main .hint a,#main .error a{font-weight:700;text-decoration:underline;text-underline-offset:3px}
#main>.error{padding:10px 15px;border-inline-start:3px solid var(--red);border-radius:8px;line-height:1.8;font-size:14px}
#main .quick-links.launch{gap:10px;margin-bottom:18px}
#main .launch a{min-height:64px;flex-direction:row;justify-content:flex-start;gap:9px;padding:10px;border-radius:11px;box-shadow:var(--shadow)}
#main .launch a:not([aria-current]) svg{width:34px;height:34px;color:var(--brand);background:var(--brand-soft);border-radius:9px}
#main .quick-links a:not([aria-current]):hover,#main .fins .switches a:not([aria-current]):hover{background:#f6fffc;border-color:#83b9b0}
#main .related a,#main .fins .switches a{border-radius:9px;min-height:46px}
#main .related a[aria-current],#main .fins .switches a[aria-current]{background:var(--deep);color:white;border-color:var(--deep)}
#main .fins .switches [aria-current] svg{color:var(--mint)}
#main .periods button{background:white;border-color:var(--line);color:var(--ink)}
#main .periods button:is(:hover,[aria-pressed=true]){background:var(--brand-soft);border-color:#70b4a8;color:#005c50}
#main .panel :is(th,td),#main .fins .amount{font-variant-numeric:tabular-nums}
#main .records thead th,#main .recent thead th,#main .directory thead th,#main .cc thead th{background:#e9f1f2;color:#244250;font-size:14px;font-weight:700}
#main .records tbody tr:hover,#main .recent tbody tr:hover,#main .directory tbody tr:hover{background:#eff9f6}
#main .records .empty,#main .recent .empty{font-weight:600;color:var(--muted);background:#f6f9f9}
#main .directory .category{border-radius:11px}
#main .directory .category[aria-current]{background:var(--deep);box-shadow:none}
#main .directory .category[aria-current] svg{color:var(--mint)}
#main .directory :is(summary,.dir-foot){background:#edf6f5}
#main .directory summary{color:#095d55}
#main .fins .strong{background:#e8f4f1;color:#11443e;border-radius:7px}
#main .fins .sheet>.head{border-bottom:2px solid var(--deep)}
#main .fins .sheet .row:not(.strong):hover{background:#f3f8f8}
#main .fins .sheet bdi,#main .num,#main .records td bdi[dir=ltr]{font-family:var(--digits);font-variant-numeric:tabular-nums}
#main .highlights>div:last-child{background:var(--deep);border-color:var(--deep);color:white}
#main .highlights>div:last-child .amount:not(.minus){color:#89efd1}
#main table bdi.num,#main table .amount{unicode-bidi:isolate}
.site-end{display:flex;align-items:center;flex-wrap:wrap;gap:16px;padding:18px 0;margin-top:22px;border-top:1px solid var(--line);font-size:13px;color:var(--muted)}
.site-end span{margin-inline-end:auto}
.site-end a{font-weight:700}
#main #factory-reset{border:1px solid #edc8cc;border-inline-start:5px solid #a31d38}
#main #factory-reset h2{color:#8b1631}
#main .manual-top{background:linear-gradient(120deg,#145851,var(--deep));border-radius:var(--radius)}
#main .manual-top p{color:#e0f1f3}
#main .tb .checks section,#main .gl .gl-summary div,#main .coa .lineitem.group{background:#f5f9fa}
#main .tb .checks section:last-child,#main .gl .gl-summary div:last-child{background:var(--brand-soft);border-color:#cae4df}
#main .tb .end{background:#f0f9f7}
#main .gl .gl-summary div:last-child strong{color:#085c50}
#main .tb .total>*,#main .gl .gl-total td{background:#dbefec;color:var(--deep);border-block:1px solid #accdc7}
#main .tb thead tr:nth-child(2) th{background:#ebf2f3;color:var(--deep)}
#main .trade-paper:not(.reversed){--border:#cddce0}
#main .trade-paper:not(.reversed,.rep,.receipt,.payment){--accent:var(--deep);--tint:#ebf3f5}
#main .trade-paper .tp-head h2{color:var(--accent)}
#main .cc>label:has(select){margin-bottom:14px}
#main .cc form#cc-entry{margin-top:12px}
#main :is(.records,.recent) td bdi[dir=ltr]{display:inline-block;text-align:left;unicode-bidi:isolate}
#main .fins .sheet .amount.minus{color:#a8293c}
#main .panel :is(input:not([type=radio],[type=checkbox]),select,textarea):not(:focus):not(:disabled),header .switch #branch:not(:focus),.login .signin input:not(:focus){border-color:#c3d4d9}
@media(min-width:841px){
#side{overflow:hidden}
#side #app-links{overflow:auto;overscroll-behavior:contain;scrollbar-width:thin;scrollbar-color:#426671 transparent;margin-top:8px}
#side .status{padding-block:11px;font-size:12px}
#main .tb .inputs{grid-template-columns:repeat(3,minmax(0,1fr))}
}
@media(min-width:1450px){#main .tb .inputs{grid-template-columns:repeat(6,minmax(0,1fr))}}
/* Multi-currency statements. Keep values separate and units explicit. */
#main .summary-band{position:relative;border-radius:17px;background:radial-gradient(ellipse at 5% 120%,#136055,transparent 60%),#103746;color:#fff;padding:20px 22px 22px;margin-bottom:16px;isolation:isolate;overflow:hidden}
.summary-band:before{content:"";position:absolute;inset:0;z-index:-1;opacity:.35;background:repeating-radial-gradient(ellipse at 15% 185%,transparent 0 22px,#83e2c530 23px 24px,transparent 25px 33px);mask-image:linear-gradient(100deg,black,transparent 92%)}
.band-intro{display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;margin-bottom:16px}
.band-intro h2{font-size:20px;font-weight:750;color:white}
.band-intro p{font-size:14px;color:#d0e6eb;margin-top:2px}
.currency-pick{display:flex;flex-wrap:wrap;gap:3px;align-items:center;background:#092b36;border:1px solid #ffffff26;border-radius:11px;padding:4px}
#main .currency-pick button{background:transparent;min-height:42px;min-width:48px;color:#e0eeed;font-weight:700;font-size:13px;padding:4px 9px;border-radius:7px;border:0}
#main .currency-pick button:hover{background:#224954}
#main .currency-pick button[aria-pressed=true]{background:#a1efda;color:#0d3834}
#main .summary-band .cards{margin:0;gap:0;border-top:1px solid #ffffff29;padding-top:17px}
#main .summary-band .metric{background:transparent;box-shadow:none;border:0;border-radius:0;min-width:0;padding:0 18px}
#main .summary-band .metric:first-child{padding-inline-start:0}
#main .summary-band .metric+.metric{border-inline-start:1px solid #ffffff2b}
#main .metric .metric-label{color:#eaf5f5;gap:8px;font-size:15px;font-weight:600}
#main .metric-label i{height:28px;width:28px;border-radius:8px;background:#ffffff10;color:#8debd1}
#main .metric-label i svg{width:18px;height:18px}
#main .metric .value{color:white;letter-spacing:-.5px;font-size:clamp(22px,2vw,32px);margin-top:9px;font-weight:650}
#main .metric .value small{font-size:13px;color:var(--mint);letter-spacing:.5px}
#main .metric .subvalue{color:#d2e4e7;font-weight:500;line-height:1.4;margin-top:6px;font-size:15px}
#main .metric .subvalue small{font-size:12px;color:#c0dbdf;display:inline-block;min-width:30px}
#main .metric [data-negative=true]{color:#ffc7ba}
#main .counts .row b{border-radius:8px;font-family:var(--digits);color:#09665c;min-width:32px;text-align:center}
#main .counts .row:hover{background:#f1f9f6}
#main .chart .section-head{padding-left:0}
#main .chart-choices{position:static;display:flex;width:fit-content;max-width:100%;flex-wrap:wrap;margin-bottom:10px}
#main .chart-choices button{min-height:36px}
#main .chart-total{justify-content:space-between}
#main .empty-chart{display:flex;flex-direction:column;justify-content:end;gap:30px;background:repeating-linear-gradient(0deg,#edf2f4 0 1px,transparent 1px 36px);border-radius:0;font-size:14px;min-height:138px;padding:0 0 4px}
#main .empty-chart span{padding:4px 10px;background:white;color:var(--muted)}
.flat-week{display:flex;width:100%;border-top:1px solid #79b6af;font:500 12px var(--digits)}
.flat-week time{flex:1;text-align:center;position:relative;padding-top:12px}
.flat-week time:before{content:"";position:absolute;top:-4px;left:calc(50% - 4px);background:white;width:6px;height:6px;border:1px solid var(--brand);border-radius:50%}
body.login{background:linear-gradient(118deg,#e3f1ee,#f5f8fa 58%,#e6eff3)}
.login main{border:0;border-radius:21px;box-shadow:0 22px 72px #113e4f1b;max-width:1000px}
.login .cover{background:linear-gradient(156deg,#123e4a,#092a37 72%);color:white}
.login .cover h2{margin:18px 0 0;font-size:33px}
.login .cover p{color:#c3dfe0;margin:6px 0 26px}
.login .cover span{color:#aed0cf;letter-spacing:2px}
.login .signin .logo{font-size:26px;gap:8px}
.login .signin .logo .fold{fill:#e2b359}
.login .signin .logo b{color:var(--deep)}
.login .signin input{background:#f9fbfb}
.login .signin .pass input{padding-inline-end:68px}
.login .signin footer{padding-top:18px;border-top:1px solid var(--line)}
.login .cover .architecture{width:97%;height:auto;stroke:none;color:#90e6cf;max-width:465px}
@media(min-width:1250px){:root{--rail:250px}
#main .chart-choices{position:absolute;left:17px;top:18px}
#main .chart .section-head{padding-left:248px}
}
@media(max-width:1210px){
#main .launch a{padding:8px 4px;flex-direction:column;justify-content:center;gap:5px;font-size:14px}
#jump-open kbd,.page-date{display:none}
}
@media(max-width:1120px){
#main .summary-band .cards{row-gap:17px}
#main .summary-band .metric:nth-child(odd){border-inline-start:none;padding-inline-start:0}
#main .summary-band .metric:nth-child(n+3){border-top:1px solid #ffffff24;padding-top:14px}
#main .directory .categories{grid-template-columns:repeat(3,minmax(0,1fr))}
}
@media(max-width:1000px){
#jump-open span{display:none}
#jump-open{width:44px;justify-content:center;padding:0}
body .shell>header{gap:8px}
}
@media(max-width:840px){
#main .primary-create{display:none}
#main .title .actions:has(.page-date:only-child){display:none}
body .shell>header{gap:6px;min-height:62px}
#side{width:min(316px,88vw)}
#main .panel input:not([type=checkbox],[type=radio]),#main .panel select,#main .panel textarea{font-size:16px}
#main .chart-choices button{min-height:42px}
}
@media(max-width:660px){
#jump-open{display:none}
#main .title{gap:8px;margin-bottom:14px}
#main .eyebrow{font-size:12px}
#main .page-icon{width:42px;height:42px}
#main .page-icon svg{width:22px;height:22px}
#main .summary-band{padding:14px;border-radius:14px;margin-bottom:13px}
.band-intro{gap:10px;margin-bottom:12px}
.band-intro h2{font-size:18px}
.band-intro p{font-size:12px}
.currency-pick{width:100%;padding:3px;gap:2px}
#main .currency-pick button{flex:1;min-height:41px;font-size:12px;padding:3px;min-width:36px}
#main .summary-band .cards{row-gap:12px;padding-top:12px}
#main .summary-band .metric{padding-inline:10px 4px}
#main .metric .value{font-size:clamp(19px,5.4vw,24px);margin-top:6px}
#main .metric .value small,#main .metric .subvalue small{font-size:11px}
#main .metric .subvalue{font-size:13px;margin-top:4px}
#main .metric .metric-label{font-size:13px;gap:6px;min-height:34px}
#main .metric-label i{width:21px;height:24px;background:none}
#main .quick-links.launch{gap:7px;margin-bottom:13px}
#main .launch a{min-height:76px;font-size:13px;padding:6px 2px;line-height:1.45}
#main .cc.no-paper>.hint{font-size:13px;line-height:1.75;padding:9px 11px;margin-bottom:12px}
#main .directory .categories{grid-template-columns:repeat(3,minmax(0,1fr));gap:6px}
#main .directory .category{padding:9px 8px;font-size:13px}
#main .directory .category strong{font-size:17px}
#main .directory .category svg{width:20px}
#main .chart-choices{width:100%}
#main .chart-choices button{flex:1;min-width:37px;font-size:12px;padding:4px 6px}
.site-end{gap:10px;font-size:12px}
.login .signin .logo{margin-bottom:20px;font-size:23px}
.login main{border-top:4px solid var(--brand)}
}
@media(max-width:374px){
#main .directory .categories{grid-template-columns:repeat(2,minmax(0,1fr))}
#main .metric-label i{display:none}
#main .metric .value{letter-spacing:0}
#main .launch a{font-size:12px}
#main .summary-band{padding:12px}
}
}
.report-meta{display:flex;align-items:center;gap:6px 18px;flex-wrap:wrap;color:#365362;font-size:14px;line-height:1.8;background:#fff;border:1px solid var(--line);padding:11px 15px;border-radius:10px;margin-bottom:15px}
.report-meta strong{color:#00655a}
.report-meta bdi{font-weight:700}
@media(max-width:660px){.report-meta{font-size:13px;gap:4px 12px;padding:8px 10px}}
@media print{
#jump,#jump-open,.site-end,.page-date,.currency-pick,.primary-create{display:none!important}
.eyebrow{color:black;font-size:11pt}
.report-meta{border:0;border-bottom:1px solid #333;border-radius:0;color:black;padding:4pt 0;break-inside:avoid}
.report-meta strong,.summary-band .metric *,.summary-band p{color:#111!important}
.summary-band [data-balance][hidden]{display:block!important}
.summary-band .metric i{display:none}
#main .records .scroll{overflow:visible;max-height:none}
#main .records .scroll th{position:static}
table thead{display:table-header-group}
#main .panel h2,#main .report-meta{break-after:avoid}
}
</style>
<script>
document.addEventListener('DOMContentLoaded',()=>{
 const dialog=document.getElementById('jump'),button=document.getElementById('jump-open');
 const menu=document.getElementById('app-links');
 if(dialog?.showModal&&button&&menu){
   button.hidden=false;
   const field=dialog.querySelector('input'),list=dialog.querySelector('nav'),status=dialog.querySelector('[role=status]');
   const norm=s=>s.normalize('NFKD').replace(/[\u0640\u064b-\u065f]/g,'').replace(/ى/g,'ي').toLowerCase().trim();
   const links=Array.from(menu.querySelectorAll('a'),item=>{
     const a=item.cloneNode(true);a.hidden=false;list.append(a);
     return [a,norm(a.textContent)];
   });
   const search=()=>{
      const terms=norm(field.value).split(/\s+/);
      for(const [a,name] of links)a.hidden=!terms.every(t=>name.includes(t));
      status.hidden=!!list.querySelector('a:not([hidden])');
      list.scrollTop=0;
   };
   const open=()=>{if(dialog.open||document.body.classList.contains('drawer-open'))return;
      field.value='';search();dialog.showModal();field.focus()};
   button.addEventListener('click',open);
   dialog.querySelector('button').addEventListener('click',()=>dialog.close());
   dialog.addEventListener('click',e=>{if(e.target===dialog&&e.target.getBoundingClientRect){
     const r=dialog.getBoundingClientRect();if(e.clientX<r.left||e.clientX>r.right||e.clientY<r.top||e.clientY>r.bottom)dialog.close();
   }});
   field.addEventListener('input',search);
   dialog.addEventListener('keydown',e=>{
     if(e.isComposing)return;
     const items=[field,...list.querySelectorAll('a:not([hidden])')];
     if(e.key==='Enter'&&e.target===field){e.preventDefault();items[1]?.click()}
     if(e.key==='ArrowDown'||e.key==='ArrowUp'){e.preventDefault();items[(items.indexOf(e.target)+(e.key==='ArrowUp'?-1:1)+items.length)%items.length].focus()}
   });
   document.addEventListener('keydown',e=>{if((e.ctrlKey||e.metaKey)&&e.code==='KeyK'&&!e.altKey){e.preventDefault();open()}});
   const active=menu.querySelector('[aria-current]');
   if(active&&active.getBoundingClientRect().bottom>menu.getBoundingClientRect().bottom)menu.scrollTop=active.getBoundingClientRect().top-menu.getBoundingClientRect().top-menu.clientHeight*.42;
 }
 const choices=document.querySelector('.currency-pick');
 if(choices){
   choices.hidden=false;
   const units=choices.querySelectorAll('button'),rows=document.querySelectorAll('.summary-band [data-balance]');
   for(const row of rows)row.dataset.negative=String(row.textContent.trim().startsWith('-'));
   for(const btn of units)btn.addEventListener('click',()=>{
      const unit=btn.dataset.unit;
      units.forEach(b=>b.setAttribute('aria-pressed',String(b===btn)));
      rows.forEach(row=>{
        row.hidden=!!unit&&row.dataset.balance!==unit;
        const primary=unit?row.dataset.balance===unit:row===row.parentNode.querySelector('[data-balance]');
        row.classList.toggle('value',primary);row.classList.toggle('subvalue',!primary);
      });
      if(unit)Array.from(document.querySelectorAll('.chart-choices button')).find(b=>b.dataset.currency===unit)?.click();
   });
 }
 for(const cell of document.querySelectorAll('.records td bdi,.recent td bdi,.sheet bdi.amount,td bdi.num')){
   if(/^-?\d[\d,]*\.\d{2}(?:\s+[A-Z]{3})?$/.test(cell.textContent.trim()))cell.dir='ltr';
 }
 for(const box of document.querySelectorAll('.scroll')){
   if(box.scrollWidth>box.clientWidth+1&&!box.hasAttribute('tabindex')){
     box.tabIndex=0;box.setAttribute('role','region');box.setAttribute('aria-label',box.closest('section')?.querySelector('h2')?.textContent||'جدول قابل للتمرير');
   }
 }
});
</script>
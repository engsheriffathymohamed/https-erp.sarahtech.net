@php
$eligible=[];
if($voucher){
    $outstanding=new \App\Settlements($db,date('Y-m-d'));
    foreach($outstanding->bills as $id=>$bill){
        if(($type==='payment')!==($bill->type==='purchase') || $outstanding->due($id)<=0)continue;
        $eligible[]=['id'=>$id,'party'=>$bill->party,'currency'=>$bill->currency,'date'=>$bill->date,
            'since'=>max($bill->date,$outstanding->last[$id]??''),'due'=>$outstanding->due($id)];
    }
}
@endphp
<style>
.trade-entry{--tone:#16488d;--wash:#edf4ff;overflow-wrap:anywhere}
.trade-entry.rep{--tone:#5c419d;--wash:#f3effe}
.trade-entry.receipt{--tone:#086853;--wash:#e6f7f2}
.trade-entry.payment{--tone:#974511;--wash:#fff3e7}
.trade-caption,.tp-short,.voucher-summary,.voucher-picker{display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:10px}
.trade-caption,.voucher-summary{background:var(--wash);color:var(--tone);padding:14px 17px;border-radius:11px}
.trade-caption h2{font-size:21px;color:var(--tone)}
.trade-caption a,.tp-short button.quiet,.voucher-picker button.quiet{color:var(--tone);background:white;border:1px solid var(--edge);padding:7px 13px;border-radius:9px;min-height:44px;display:inline-flex;align-items:center}
.trade-caption a:hover,.tp-short button.quiet:hover,.voucher-picker button.quiet:hover{color:white;background:var(--tone)}
.trade-entry .doc-fields{grid-template-columns:repeat(3,minmax(0,1fr))}
.trade-entry #doc .submit-row button{background:var(--tone)}
.trade-entry .tp-help{font-size:14px;margin:6px 0 14px}
.tp-short{justify-content:flex-start;margin:5px 0 12px}
.tp-short span{font-size:14px;color:var(--tone);font-weight:700}
.trade-entry #lines{counter-reset:rownum}
.trade-entry #lines .line{counter-increment:rownum}
.trade-entry #lines .line>label:first-child:before{content:counter(rownum);margin-inline-end:7px;padding:0 7px;border-radius:6px;background:var(--tone);color:white}
#tp-plan{background:#f7f9fe;padding:10px 15px;border:1px solid var(--edge);border-radius:10px;margin-bottom:15px}
#tp-plan summary{color:var(--deep);font-weight:700}
#tp-plan>div{max-height:260px;overflow-y:auto}
.voucher-picker{align-items:flex-end;border-top:1px solid var(--line);padding-top:13px}
.voucher-picker label{flex:1;min-width:min(100%,270px)}
.voucher-summary strong{font-size:24px}
.voucher-summary span{font-weight:700}
#tp-balance{font-weight:600;color:var(--tone);margin:8px 0}
#tp-balance.invalid,#tp-mode.invalid{color:var(--red)}
@media screen and (max-width:900px){
.trade-entry .doc-fields{grid-template-columns:repeat(2,minmax(0,1fr))}
.trade-entry #doc .doc-fields label:has([name=party]),.trade-entry #doc .doc-fields label:has([name=gl_code]){grid-column:1/-1}
}
@media screen and (max-width:660px){
.trade-entry .trade-caption{gap:7px;padding:12px}
.trade-caption h2{font-size:18px}
.trade-caption a{font-size:14px}
.trade-entry #doc .doc-fields label:has([name=original]),.trade-entry #doc .doc-fields label:has([name=cash]):last-child:nth-child(odd){grid-column:1/-1}
.voucher-picker button{width:100%}
.trade-entry #lines .line>label:first-child:before{font-size:12px}
.trade-entry #doc .totals{grid-template-columns:repeat(2,minmax(0,1fr))}
.tp-short button{flex:1}
}
@media screen and (max-width:365px){.trade-entry .doc-fields{grid-template-columns:1fr}}
</style>
<div class="trade-caption">
<div><h2>{{$tradeTitles[$type]}}</h2><small>فرع {{$branch->name}} · يُحدد الرقم عند الحفظ</small></div>
@if($invoice)<a href="{{$base}}/new?type={{$type==='sale'?'rep':'sale'}}">{{$type==='sale'?'فاتورة مندوب':'فاتورة عميل'}} ←</a>
@else<a href="{{$base}}/new?type={{$type==='receipt'?'payment':'receipt'}}">{{$type==='receipt'?'إذن صرف':'إذن استلام'}} ←</a>@endif
</div>
<script>
document.addEventListener('DOMContentLoaded',()=>{
    const f=document.getElementById('doc'), q=s=>document.querySelector(s);
    const {party,currency,date}=f.elements;
    const fmt=n=>(n<0?'-':'')+Math.floor(Math.abs(n)/100).toLocaleString('en-US')+'.'+String(Math.abs(n)%100).padStart(2,'0');
    const cents=input=>Math.round((Number(input.value)||0)*100);
    const changed=input=>input.dispatchEvent(new Event('input',{bubbles:true}));
    if(q('#tp-bills')){
        const bills={{Illuminate\Support\Js::from($eligible)}};
        const pick=q('#tp-bills'), fill=q('#tp-fill'), note=q('#tp-balance');
        const {original,amount}=f.elements;
        const options=new Map();
        function show(){
            const n=cents(amount),unit=currency.value,bill=options.get(original.value);
            q('#tp-recipient').textContent=party.value?'{{$tradeParty}} · '+party.selectedOptions[0].textContent:'{{$tradeTitles[$type]}}';
            q('#tp-amount').textContent=fmt(n)+' '+unit;
            pick.value=bill?original.value:'';
            fill.disabled=!bill;
            const message=original.value&&!bill?'راجع رقم الفاتورة والطرف والعملة وتاريخ آخر تسوية.':bill&&n>bill.due?'المبلغ أكبر من المتبقي على الفاتورة.':'';
            original.setCustomValidity(original.value&&!bill?message:'');
            amount.setCustomValidity(bill&&n>bill.due?message:'');
            note.classList.toggle('invalid',!!message);
            note.textContent=message||(bill?'المتبقي بعد هذه الدفعة · '+fmt(bill.due-n)+' '+unit:party.value?'دفعة على الحساب دون تخصيص':'اختر الطرف لعرض الفواتير المفتوحة.');
        }
        function rebuild(){
            options.clear();
            pick.replaceChildren(new Option('على الحساب دون تخصيص',''));
            for(const b of bills){
                if(String(b.party)!==party.value||b.currency!==currency.value||b.since>date.value)continue;
                options.set(String(b.id),b);
                pick.add(new Option('#'+b.id+' · '+b.date+' · '+fmt(b.due)+' '+b.currency,b.id));
            }
            show();
        }
        for(const field of [party,currency,date])field.addEventListener('input',rebuild);
        pick.addEventListener('change',()=>{original.value=pick.value;changed(original)});
        fill.addEventListener('click',()=>{
            const bill=options.get(original.value);
            if(bill){amount.value=(bill.due/100).toFixed(2);changed(amount)}
        });
        for(const field of [amount,original])field.addEventListener('input',show);
        rebuild();q('.voucher-picker').hidden=false;
    }else{
        const {paid,months,cash}=f.elements,plan=q('#tp-plan'),mode=q('#tp-mode');
        const total=()=>cents(q('#total'));
        function draw(){
            const count=Number(months.value),due=total()-cents(paid);
            const error=due<0?'الدفعة تتجاوز الإجمالي.':count&&due<count?'المتبقي لا يكفي لعدد الأقساط.':'';
            months.setCustomValidity(count&&due<count?'خفّض عدد الأقساط أو مبلغ الدفعة.':'');
            mode.classList.toggle('invalid',!!error);
            mode.textContent=error||(!total()?'أدخل الكمية والسعر':!due?'مدفوعة بالكامل':count?'تقسيط شهري':cents(paid)?'دفعة جزئية':'آجل');
            plan.hidden=!!error||!Number.isInteger(count)||count<1||count>60||!date.value||!date.validity.valid;
            if(plan.hidden)return;
            const [y,m,d]=date.value.split('-').map(Number);
            const content=document.createDocumentFragment();
            for(let i=1;i<=count;i++){
                const last=new Date(Date.UTC(y,m-1+i+1,0)).getUTCDate();
                const day=new Date(Date.UTC(y,m-1+i,Math.min(d,last))).toISOString().slice(0,10);
                const share=Math.floor(due/count)+(i<=due%count?1:0);
                const row=document.createElement('div');row.className='row';
                for(const value of [i,day,fmt(share)+' '+currency.value]){
                    const item=document.createElement('bdi');item.textContent=value;row.append(item);
                }
                content.append(row);
            }
            plan.querySelector('div').replaceChildren(content);
        }
        q('#tp-full').addEventListener('click',()=>{
            paid.value=(total()/100).toFixed(2);months.value='0';changed(paid);
            if(cents(paid)&&!cash.value)cash.focus();
        });
        q('#tp-credit').addEventListener('click',()=>{
            paid.value='0';months.value='0';changed(paid);months.focus();
        });
        f.addEventListener('input',draw);
        new MutationObserver(draw).observe(q('#lines'),{childList:true});
        q('.tp-short').hidden=false;draw();
    }
});
</script>
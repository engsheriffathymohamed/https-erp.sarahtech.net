'use strict';
const el = selector => document.querySelector(selector);
const narrow = matchMedia('(max-width: 840px)');
const menu=el('#menu'), side=el('#side'), shade=el('#shade'), shell=el('.shell');

if (menu) {
    function drawer(open, restoreFocus=true) {
        side.classList.toggle('visible',open);
        document.body.classList.toggle('drawer-open',open);
        shade.hidden=!open;
        shell.inert=open;
        menu.setAttribute('aria-expanded',String(open));
        if (open) el('#close-menu').focus();
        else if (restoreFocus) menu.focus();
    }
    menu.addEventListener('click',()=>drawer(true));
    el('#close-menu').addEventListener('click',()=>drawer(false));
    shade.addEventListener('click',()=>drawer(false));
    narrow.addEventListener('change',()=>drawer(false,false));
    document.addEventListener('keydown',e=>{
        if(!side.classList.contains('visible'))return;
        if(e.key==='Escape')drawer(false);
        if(e.key==='Tab'){
            const first=el('#close-menu'),last=Array.from(side.querySelectorAll('nav a')).pop();
            if(e.shiftKey && document.activeElement===first){e.preventDefault();last.focus();}
            else if(!e.shiftKey && document.activeElement===last){e.preventDefault();first.focus();}
        }
    });
    const filters=el('#filters'),toggle=el('.filter-toggle');
    if(filters){
        const show=visible=>{
            filters.hidden=!visible;
            toggle.setAttribute('aria-expanded',String(visible));
        };
        const resize=()=>show(!narrow.matches||[...new FormData(filters).values()].some(Boolean));
        resize();
        narrow.addEventListener('change',resize);
        toggle.addEventListener('click',()=>show(filters.hidden));
    }
}

// Preserve the table headers as field labels when each row stacks on a phone.
document.querySelectorAll('table').forEach(table=>{
    const headers=Array.from(table.querySelectorAll('thead th'),th=>th.textContent.trim());
    for(const cell of table.querySelectorAll('tbody td:not([colspan])')){
        cell.dataset.label=headers[cell.cellIndex]||'';
        if(cell.childNodes.length===1 && cell.firstChild.nodeType===Node.TEXT_NODE){
            const value=document.createElement('bdi');
            value.textContent=cell.textContent||'—';
            cell.replaceChildren(value);
        }
    }
    table.classList.add('labeled');
});
for(const button of document.querySelectorAll('[data-currency]')){
    button.addEventListener('click',()=>{
        document.querySelectorAll('[data-currency]').forEach(b=>b.setAttribute('aria-pressed',String(b===button)));
        document.querySelectorAll('[data-series]').forEach(chart=>chart.hidden=chart.dataset.series!==button.dataset.currency);
    });
}
for(const bar of document.querySelectorAll('.bar')){
    bar.addEventListener('click',()=>bar.focus({preventScroll:true}));
}
const reveal=el('.reveal');
reveal?.addEventListener('click',()=>{
    const input=el('[name=password]'), visible=input.type==='password';
    input.type=visible?'text':'password';
    reveal.setAttribute('aria-pressed',String(visible));
    reveal.textContent=visible?'إخفاء':'عرض';
});
let dirty=false;
const docForm=el('#doc');
docForm?.addEventListener('input',()=>dirty=true);
docForm?.addEventListener('submit',()=>dirty=false);
window.addEventListener('beforeunload',event=>{
    if(dirty){event.preventDefault();event.returnValue='';}
});
function canNavigate(){
    if(!dirty)return true;
    if(!confirm('لديك تغييرات غير محفوظة في المستند. هل تريد المغادرة؟'))return false;
    dirty=false;
    return true;
}
for(const selector of ['#branch','#doctype']){
    const select=el(selector);
    if(!select)continue;
    const previous=select.selectedIndex;
    select.addEventListener('change',()=>{
        if(!select.value || !canNavigate()){select.selectedIndex=previous;return;}
        location.assign(select.value);
    });
}
document.addEventListener('click',event=>{
    if(!event.ctrlKey && !event.metaKey && !event.shiftKey && event.target.closest('a[href]:not(.skip)') && !canNavigate())event.preventDefault();
    if(event.target.closest('[data-print]'))window.print();
});
for (const f of document.querySelectorAll('form[method=post]')) {
    f.addEventListener('submit',()=>{
        for (const b of f.querySelectorAll('button:not([type=button])')) {
            b.disabled=true;
            b.setAttribute('aria-busy','true');
            b.textContent=f.action.endsWith('/login')?'جارٍ الدخول…':f.action.endsWith('/logout')?'جارٍ الخروج…':'جارٍ الحفظ…';
        }
    });
}
window.addEventListener('pageshow',e=>{if(e.persisted)location.reload();});
const rows=el('#lines');
if(rows){
    const update=()=>{
        let total=0;
        for(const row of rows.children){
            row.querySelector('[data-remove]').disabled=rows.children.length===1;
            const price=row.querySelector('[data-price]');
            if(!price)continue;
            const amount=Number(row.querySelector('[data-qty]').value)*Math.round(Number(price.value)*100);
            total+=amount;
            row.querySelector('output').value=(amount/100).toFixed(2);
        }
        if(el('#total')){
            el('#total').value=(total/100).toFixed(2);
            el('#remaining').value=((total-Math.round(Number(el('#paid').value)*100))/100).toFixed(2);
            el('#paid').max=(total/100).toFixed(2);
            el('[name=cash]').required=Number(el('#paid').value)>0;
        }
    };
    let index=1+Math.max(...Array.from(rows.querySelectorAll('[data-qty]'),input=>Number(input.name.match(/\[(\d+)\]/)[1])));
    el('#addline').addEventListener('click',()=>{
        if(rows.children.length>=100)return;
        const next=rows.firstElementChild.cloneNode(true);
        for(const field of next.querySelectorAll('[name]')){
            field.name=field.name.replace(/\[\d+\]/,'['+index+']');
            field.value=field.hasAttribute('data-qty')?1:'';
        }
        dirty=true;index++;rows.append(next);update();next.querySelector('select').focus();
    });
    rows.addEventListener('click',e=>{
        if(e.target.closest('[data-remove]') && rows.children.length>1){
            dirty=true;e.target.closest('.line').remove();update();el('#addline').focus();
        }
    });
    el('#doc').addEventListener('input',update);
    update();
}
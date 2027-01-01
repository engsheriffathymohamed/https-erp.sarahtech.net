@php
$edit=$editingTicket?\App\CenterSystem::decode($editingTicket->body):[];
$pick=fn($key,$fallback='')=>old($key,$edit[$key]??(is_string(request($key))?request($key):$fallback));
$invoice=in_array($type,['purchase','sale','rep']);
$stock=$invoice||in_array($type,['stock','transfer']);
$transfer=in_array($type,['send','receive']);
$reverse=in_array($type,['void','return']);
$voucher=in_array($type,['payment','receipt']);
$available=array_filter($flow->allowed,fn($c)=>$c['active']&&($editingTicket?$editingTicket->center===$c['center']:$flow->can($c['center'],'enter',$type)));
$opts=$flow->options($type);
$lineData=$edit['lines']??[[]];
$next=($db->table('cc_queue')->max('id')??0)+1;
$pref=$type==='receive'?'':strtoupper(substr($type,0,3)).'-'.date('Ymd').'-'.str_pad($next,5,'0',STR_PAD_LEFT);
$glDefault=$pick('gl',count($opts)===1?(string)array_key_first($opts):'');
$fields=$entities->filter(fn($e)=>isset($available[$flow->links[$e->id]??'']))->map(fn($e)=>[$e->id,$flow->links[$e->id],$e->kind,$e->name.' · '.$e->code])->values()->all();
$acl=collect($available)->map(fn($c)=>[$c['accounts'],$c['units']])->all();
$glKinds=[];foreach($opts as $num=>$caption)$glKinds[$num]=\App\CenterSystem::kindFor($num);
$wallets=\App\FxLines::wallets($flow);

$funds=$transfer?$flow->destinations():[];
@endphp
<div class="cc">
<section class="cc-head"><h2>{{$types[$type]}} · {{$editingTicket?'تعديل J-'.$editingTicket->id:'إدخال جديد'}}</h2><p>اختر الحساب ثم المركز. راجع الطرفين قبل الحفظ في اليومية.</p></section>
@if(!$editingTicket)
<label>نوع الحركة<select onchange="location.href=this.value">
@foreach($types as $k=>$label)@continue(in_array($k,['return','void'])&&$role!=='manager')
<option value="{{$base}}/new?type={{$k}}" @selected($type===$k)>{{$label}}</option>@endforeach</select></label>
@endif
@if(!$available)
<p class="hint">لا يوجد مركز نشط مخوّل لك بهذا النوع. راجع المالك.</p>
@else
<form id="cc-entry" method="post" action="{{$base}}/post" class="panel">@csrf
<input type="hidden" name="type" value="{{$type}}">
<input type="hidden" name="token" value="{{$editingTicket->token??Illuminate\Support\Str::uuid()}}">
<input type="hidden" name="digest" value="">
@if($editingTicket)<input type="hidden" name="edit" value="{{$editingTicket->id}}"><input type="hidden" name="version" value="{{$editingTicket->version}}">@endif
<div class="cc-grid">
<label>١ · بحث في الحسابات<input type="search" id="cc-find" placeholder="الاسم أو الرمز"></label>
<label>{{$type==='manual'?'الحساب المدين':'الحساب الموجّه'}}<select name="gl" required><option value="">اختر الحساب</option>
@foreach($opts as $num=>$caption)<option value="{{$num}}" @selected($glDefault==$num)>{{$num==='original'?'':$num.' · '}}{{$caption}}</option>@endforeach
</select></label>
<label>٢ · مركز التكلفة<select name="center" required><option value="">اختر المركز</option>@foreach($available as $cid=>$card)<option value="{{$cid}}" @selected($pick('center')==$cid)>{{$card['name']}}</option>@endforeach</select></label>
</div>
<p id="cc-note" class="hint"></p>
<div id="cc-fields" hidden>
<div class="cc-grid">
<label>{{$transfer?'مرجع التحويل المشترك':($voucher?'رقم الإذن / المرجع':'الرقم المرجعي')}}<input required name="ref" value="{{$pick('ref',$pref)}}" maxlength="75"></label>
<label>تاريخ العملية<input type="date" required name="date" value="{{$pick('date',date('Y-m-d'))}}" max="{{date('Y-m-d')}}"></label>
@if(!$reverse)<label><span id="unit-label">عملة العملية</span><select required name="currency"></select></label>@endif
<label>وصول تقرير الورشة · اختياري UTC<input name="arrived" type="datetime-local" value="{{$pick('arrived')}}"></label>
@if($transfer)
<label>المركز المقابل<select name="peer" required><option value="">اختر</option>@foreach($funds as $key=>$target)<option value="{{$key}}" @selected($key===$pick('peer'))>{{$target}}</option>@endforeach</select></label>
<label>طبيعة التحويل<select name="medium">@foreach(['cash'=>'بنك أو خزينة','goods'=>'بضاعة بالتكلفة','custody'=>'عهدة موظف'] as $key=>$target)<option value="{{$key}}" @selected($key===$pick('medium'))>{{$target}}</option>@endforeach</select></label>
<label>الصنف<select name="item" data-entity="item" data-was="{{$pick('item')}}"></select></label>
<label>مرجع الصنف المشترك<input name="sku" value="{{$pick('sku')}}"></label>
<label>الكمية<input type="number" min="1" name="qty" value="{{$pick('qty')}}"></label>
@endif
@if($type==='manual')
<label>الحساب الدائن<select name="counter" required><option value="">اختر</option>@foreach($opts as $num=>$caption)<option value="{{$num}}" @selected($pick('counter')==$num)>{{$num}} · {{$caption}}</option>@endforeach</select></label>
@endif
@if($type==='manual')
<label>عملة الطرف الدائن<select name="counter_unit" data-unit data-was="{{$pick('counter_unit')}}"></select></label>
<label>المبلغ الدائن<input name="counter_amount" value="{{$pick('counter_amount')}}" type="number" step=".01" min=".01" placeholder="بنفس مبلغ المدين"></label>
@endif
@if($invoice||$voucher||in_array($type,['opening','expense','discount']))
<label><span id="cc-party">الطرف</span><select name="party" data-entity="party" data-was="{{$pick('party')}}"></select></label>
<label>فترة الاستحقاق<input name="paymonth" type="month" value="{{$pick('paymonth')}}"></label>
<label>طبيعة حركة الأصل<input name="nature" maxlength="150" value="{{$pick('nature')}}"></label>
@endif
@if($stock)
<label>المخزن<select data-entity="store" name="store" data-was="{{$pick('store')}}"></select></label>
@if($type==='transfer')<label>إلى المخزن<select data-entity="store" name="dest" data-was="{{$pick('dest')}}"></select></label>@endif
@endif
@if($invoice||$transfer||$voucher||in_array($type,['income','expense','deposit','cash_transfer']))
<label><span id="cc-cash">الخزينة أو البنك</span><select data-entity="cash" data-was="{{$pick('cash')}}" name="cash"></select></label>
@if($type==='cash_transfer')<label>إلى خزينة أو بنك<select data-entity="other" data-was="{{$pick('other')}}" name="other"></select></label>
<label hidden><span id="fx-target"></span><input name="received" type="number" step=".01" min=".01" value="{{$pick('received')}}" disabled></label>
<label hidden><span id="fx-fee"></span><input type="number" step=".01" min="0" name="fee" value="{{$pick('fee')}}" disabled></label>
@endif
@endif
@if($reverse||$voucher||$type==='discount')<label>{{$reverse?'المستند الأصلي':'رقم الفاتورة للتخصيص إن وجدت'}}<input name="original" type="number" min="1" value="{{$pick('original')}}" @required($reverse)></label>@endif
@if($type==='opening')<label>الجانب<select name="side"><option value="debit">مدين</option><option value="credit" @selected($pick('side')==='credit')>دائن</option></select></label>@endif
@if(!$stock&&!$reverse)<label>{{$transfer?'المبلغ الفعلي أو إجمالي تكلفة البضاعة':'المبلغ'}}<input type="number" inputmode="decimal" required name="amount" step=".01" min=".01" value="{{$pick('amount')}}"></label>@endif
</div>
@if($stock)
<div id="cc-lines">
@foreach($lineData as $li=>$line)
<div class="cc-line"><label>الصنف<select data-entity="item" name="lines[{{$li}}][item]" data-was="{{$line['item']??''}}"></select></label>
<label>الكمية<input type="number" name="lines[{{$li}}][units]" min="1" required value="{{$line['units']??1}}"></label>
@if($invoice)<label>سعر الوحدة<input name="lines[{{$li}}][price]" type="number" step=".01" required min=".01" value="{{$line['price']??''}}"></label>@endif
<button type="button" class="quiet" onclick="if(this.parentNode.parentNode.children.length>1){this.parentNode.remove();document.getElementById('cc-entry').dispatchEvent(new Event('input'))}">حذف</button></div>
@endforeach</div>
<button type="button" id="cc-more" class="quiet">＋ بند</button>
@endif
@if($invoice)<div class="cc-grid"><label>المدفوع<input name="paid" type="number" step=".01" min="0" required value="{{$pick('paid',0)}}"></label>
<label>أقساط شهرية<input type="number" name="months" min="0" max="60" value="{{$pick('months',0)}}"></label><p id="invoice-total"></p></div>@endif
@if($type==='manual')
<div id="manual-more"></div>
<button type="button" id="add-part" class="quiet">＋ طرف إضافي</button>
<p>للقيد البسيط اترك حقلي الدائن الإضافيين فارغين. للقيد المركب حدّد عملة ومبلغ كل طرف. يُراجع الاتزان بالدولار.</p>
@endif
<label>{{$reverse?'سبب التصحيح':'البيان ومرجع تقرير الورشة'}}<input name="memo" maxlength="500" value="{{$pick('memo')}}" @required($reverse)></label>
<div class="cc-row"><button id="preview" type="button" class="quiet">معاينة القيد</button><a href="{{$base}}/catalog">البيانات الأساسية</a></div>
<div id="cc-preview" aria-live="polite"></div>
<button type="submit" id="cc-save" disabled>حفظ في اليومية بانتظار المراجعة</button>
<p>تاريخ تسجيل الحركة · {{$editingTicket?$editingTicket->created.' UTC':'يثبته النظام عند أول حفظ'}}</p>
</div></form>
<script>
(()=>{
 const form=document.getElementById('cc-entry'),f=form.elements,find=id=>document.getElementById(id),save=find('cc-save'),panel=find('cc-preview');
 const cards=@json($acl),entities=@json($fields),kinds=@json($glKinds),type=@json($type),unit=@json($pick('currency','')),labels=@json(config('erp.kinds'));
 const wallets=@json($wallets),extras=@json($edit['extra']??[]);
 let part=0,locked=false,lastCenter='';
 function listUnits(el,id){
   const value=el.value||el.dataset.was;el.dataset.was='';
   el.replaceChildren(new Option('اختر العملة',''),...cards[id][1].map(x=>new Option(x,x)));
   el.value=cards[id][1].includes(value)?value:'';
 }
 function addPart(data={}){
   if(find('manual-more').children.length>=22)return;
   const row=document.createElement('div'),prefix='extra['+(part++)+']';
   row.className='cc-grid';
   for(const [name,title] of [['gl','الحساب'],['side','الجانب'],['unit','العملة'],['amount','المبلغ']]){
     const label=document.createElement('label'),el=document.createElement(name==='amount'?'input':'select');
     label.textContent=title;label.append(el);row.append(label);el.required=true;el.name=prefix+'['+name+']';
     if(name==='side')el.replaceChildren(new Option('مدين','debit'),new Option('دائن','credit'));
     if(name==='gl')el.replaceChildren(...options.filter(o=>!o.value||cards[f.center.value][0].includes(o.value)).map(o=>o.cloneNode(true)));
     if(name==='unit')listUnits(el,f.center.value);
     if(name==='amount'){el.type='number';el.step='.01';el.min='.01'}
     if(data[name])el.value=data[name];
   }
   const remove=document.createElement('button');remove.type='button';remove.className='quiet';remove.textContent='حذف الطرف';
   remove.onclick=()=>{row.remove();reset()};row.append(remove);find('manual-more').append(row);reset();
 }
 if(find('add-part'))find('add-part').onclick=()=>addPart();
 const options=[...f.gl.options],centers=[...f.center.options],invoice=@json($invoice);
 let revision=0,first=true;
 function reset(){revision++;save.disabled=true;f.digest.value='';panel.replaceChildren();
 if(invoice){
 let cents=0;
 for(const line of form.querySelectorAll('.cc-line'))cents+=Math.round(+line.querySelector('[name$="[price]"]').value*100)*Number(line.querySelector('[name$="[units]"]').value);
 find('invoice-total').textContent='الإجمالي '+(cents/100).toFixed(2)+' · المتبقي '+((cents-Math.round(+f.paid.value*100))/100).toFixed(2)
 }}
 function display(el,on,required=true){if(!el)return;el.disabled=!on;el.required=on&&required;el.closest('label').hidden=!on;if(!on)el.value=''}
 function refresh(){
 reset();const gl=f.gl.value,valid=centers.filter(o=>o.value&&gl&&(gl==='original'||cards[o.value][0].includes(gl)));
 const old=f.center.value;
 f.center.replaceChildren(centers[0],...valid);
 f.center.value=valid.length===1?valid[0].value:valid.some(o=>o.value===old)?old:'';
 const id=f.center.value;find('cc-fields').hidden=!id;
 find('cc-note').textContent=!gl?'ابحث عن حساب تفصيلي ثم اختره.':!valid.length?'لا يوجد مركز مخوّل بهذا الحساب.':!id?'اختر المركز لعرض بياناته.':'٣ · '+f.center.selectedOptions[0].textContent+' · اختر البيانات التابعة لهذا المركز فقط.';
 if(!id)return;
 const medium=f.medium?.value,goods=medium==='goods';
 if(f.counter_unit){
   listUnits(f.counter_unit,id);
   if(lastCenter&&lastCenter!==id)find('manual-more').replaceChildren();
   if(first)Object.values(extras).forEach(addPart);
 }
 if(f.counter)for(const o of f.counter.options)o.disabled=!!o.value&&(gl===o.value||!cards[id][0].includes(o.value));
 const person=({sale:'customer',rep:'rep',purchase:'supplier',discount:'customer,rep'})[type]||kinds[gl];
 display(f.paymonth,gl==='5202');display(f.nature,person==='asset');display(f.sku,goods);display(f.qty,goods);
 if(f.original&&['payment','receipt'].includes(type))display(f.original,['supplier','customer','rep'].includes(person),false);
 if(person&&find('cc-party'))find('cc-party').textContent=labels[person]||'الطرف';
 if(f.cash)find('cc-cash').textContent=goods?'المخزن':medium==='custody'?'الموظف':'الخزينة أو البنك';
 for(const el of form.querySelectorAll('[data-entity]')){
 const key=el.dataset.entity;
 const filter=key==='party'?person:key==='cash'?(goods?'store':medium==='custody'?'employee':['deposit','cash_transfer'].includes(type)?(gl.startsWith('110102')?'bank':'cash'):'cash,bank'):key==='other'?'cash,bank':key==='item'&&medium&&!goods?null:key;
 display(el,!!filter,!(key==='cash'&&invoice));if(!filter)continue;
 const before=first?el.dataset.was:el.value;
 el.replaceChildren(new Option(key==='cash'&&invoice?'دون دفعة':'اختر',''));
 for(const [eid,c,k,caption] of entities)if(String(c)===id&&filter.split(',').includes(k)){
   const wallet=wallets[eid],routed=wallet?.[1];
   if(['bank','cash'].includes(k)){
     if(!wallet)continue;
     if(((key==='cash'&&['deposit','cash_transfer'].includes(type))||(key==='party'&&k==='bank'))&&routed!==gl)continue;
   }
   el.add(new Option(caption+(routed?' · '+routed+' · '+wallet[0]:''),eid));
 }
 if(el.options.length===1&&((['cash','other'].includes(key)&&filter.includes('cash'))||filter==='bank')){
   find('cc-note').textContent='لا توجد عهدة مطابقة. راجع ربط العملة والحساب في بطاقات المراكز. عند البيع الآجل دون تحصيل اترك الدفعة صفرًا.';
 }
 el.value=[...el.options].some(o=>o.value===before)?before:'';
 }
 if(f.currency){
   const fixed=wallets[f.cash?.value]?.[0]||wallets[f.party?.value]?.[0];
   const previous=first?unit:(!locked&&lastCenter===id?f.currency.value:'');
   locked=!!fixed;
   f.currency.disabled=locked;

   find('unit-label').textContent=locked?'عملة الخزينة · تلقائية':'عملة العملية · مطلوبة';
   if(locked)f.currency.replaceChildren(new Option(fixed,fixed));
   else{listUnits(f.currency,id);f.currency.value=cards[id][1].includes(previous)?previous:''}
   if(f.other){
     const target=wallets[f.other.value]?.[0],fx=!!(target&&fixed&&target!==fixed);
     display(f.received,fx);display(f.fee,fx,false);
     find('fx-target').textContent='المستلم فعليًا · '+target;
     find('fx-fee').textContent='عمولة إضافية من المصدر · '+fixed;
     if(fx)find('cc-note').textContent='تحويل عملات · أدخل المرسل دون العمولة والمستلم الفعلي. تُعرض الفروق والعمولة منفصلة في المعاينة.';
   }
 }
 lastCenter=id;
 first=false;
 }
 find('cc-find').oninput=e=>{f.gl.replaceChildren(options[0],...options.slice(1).filter(o=>o.textContent.includes(e.target.value.trim())));f.gl.value='';refresh()};
 f.gl.onchange=f.center.onchange=refresh;for(const key of ['cash','other','party'])if(f[key])f[key].onchange=refresh;if(f.medium)f.medium.onchange=refresh;
 form.addEventListener('formdata',e=>{if(f.currency?.disabled)e.formData.set('currency',f.currency.value)});
 form.addEventListener('input',reset);form.addEventListener('change',reset);
 let no=find('cc-lines')?.children.length||0;
 if(find('cc-more'))find('cc-more').onclick=()=>{let list=find('cc-lines');if(list.children.length>=100)return;
 const line=list.firstElementChild.cloneNode(true);for(const el of line.querySelectorAll('[name]')){el.name=el.name.replace(/\[\d+\]/,'['+no+']');el.value=el.name.endsWith('[units]')?'1':''}no++;list.append(line);reset()};
 find('preview').onclick=async()=>{
 if(!form.reportValidity())return;reset();const v=revision,body=new FormData(form);body.append('preview','1');panel.textContent='جارٍ التحقق…';
 try{
 const res=await fetch(form.action,{method:'POST',body,headers:{Accept:'application/json'}});
 const x=await res.json();if(v!==revision)return;
 if(!res.ok||!x.preview)throw Error(Object.values(x.errors||{}).flat().join(' · ')||'تعذر التحقق من الطلب');
 const p=x.preview;panel.replaceChildren();
 const add=s=>{let a=document.createElement('p');a.className='hint';a.textContent=s;panel.append(a)};
 for(const [idx,[code,title,name,amt]] of p.rows.entries()){
 const val=p.values[idx];
 add((amt>0?'مدين ':'دائن ')+code+' · '+title+' '+(name||'')+' · '+(Math.abs(val.native)/100).toFixed(2)+' '+val.unit+' · معامل '+val.rate+' · '+(Math.abs(val.usd)/100).toFixed(2)+' USD');
 }
 if(p.rows.length)add('إجمالي كل جانب · '+(p.values.reduce((n,r)=>n+Math.max(0,r.usd),0)/100).toFixed(2)+' USD');
 for(const [item,store,qty] of p.stock)add(store+' · '+item+' · '+qty);
 f.digest.value=x.digest;save.disabled=false;
 }catch(e){if(v===revision)panel.textContent=e instanceof SyntaxError?'أعد تحميل الصفحة وراجع صلاحيتك.':e.message}
 };
 form.onsubmit=e=>{if(save.disabled||!f.digest.value)e.preventDefault();else save.disabled=true};
 refresh();
})();
</script>
@endif
</div>

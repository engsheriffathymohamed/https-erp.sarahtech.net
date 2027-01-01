@if(in_array($type,\App\LocalBooks::ALLOCATABLE,true))
@php
$activeCenters=array_filter(\App\LocalBooks::centers($db),fn($cc)=>$cc->active);
@endphp
@if($activeCenters)
<details class="cc-allocation" @if(array_filter((array)old('split',[]))) open @endif>
<summary>توزيع مراكز التكلفة <small>اختياري</small></summary>
<input type="hidden" name="split_branch" value="{{$slug}}">
<p>اكتب 100 لمركز واحد، أو قسّم المستند على مراكز مجموعها 100٪. اترك النسب فارغة لحفظه ضمن «غير موزّع».</p>
<div class="grid">
@foreach($activeCenters as $cc)
<label>{{$cc->code}} · {{$cc->name}} (%)<input type="number" name="split[{{$cc->code}}]" value="{{old('split.'.$cc->code)}}" dir="ltr" min="0" max="100" step="0.01" placeholder="0.00" data-cc inputmode="decimal"></label>
@endforeach
</div>
<div class="row"><strong>إجمالي التوزيع</strong><output id="cc-sum" dir="ltr" aria-live="polite"></output></div>
</details>
<style>
.cc-allocation{margin:12px 0;padding:14px;border:1px solid var(--line);border-radius:12px}
.cc-allocation summary{font-weight:700;cursor:pointer;color:var(--brand)}
.cc-allocation p,.cc-allocation small{color:var(--muted)}
.cc-allocation .row output{font-weight:700;color:#08624f}
</style>
<script>
(()=>{
 const items=Array.from(document.querySelectorAll('[data-cc]')),total=document.getElementById('cc-sum');
 function updateSplit(){
   let v=items.reduce((s,i)=>s+Math.round((parseFloat(i.value)||0)*100),0);
   total.value=v===0?'غير موزّع':(v/100).toFixed(2)+'%';
   const invalid=v!==0&&v!==10000;
   total.style.color=invalid?'#a12929':'#08624f';
   const field=items.find(i=>Number(i.value)>0);
   for(const i of items)i.setCustomValidity(invalid&&field===i?'يجب أن يكون مجموع النسب 100٪':'');
 }
 items.forEach(i=>i.addEventListener('input',updateSplit));updateSplit();
})();
</script>
@else
<p>لا توجد مراكز نشطة. ستظهر الحركة ضمن «غير موزّع». @if($manage)<a href="{{$base}}/centers">إدارة مراكز التكلفة</a>@endif</p>
@endif
@elseif($reverse)
<p>يعكس النظام توزيع المراكز الأصلي تلقائيًا، حتى لو أُوقف أحد المراكز.</p>
@endif
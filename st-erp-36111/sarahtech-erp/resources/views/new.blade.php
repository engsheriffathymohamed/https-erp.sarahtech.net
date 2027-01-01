@php
$invoice=in_array($type,['sale','purchase','rep']);
$tradeTitles=['sale'=>'فاتورة مبيعات للعميل','rep'=>'فاتورة مبيعات للمندوب','receipt'=>'إذن استلام نقدية','payment'=>'إذن صرف نقدية'];
$trade=isset($tradeTitles[$type]);
$voucher=in_array($type,['receipt','payment'],true);
$tradeParty=match($type){'sale'=>'العميل','rep'=>'المندوب','receipt'=>'استلام من','payment'=>'صرف إلى',default=>'الطرف'};
$goods=$invoice||in_array($type,['stock','transfer']);
$reverse=in_array($type,['void','return']);
$partyKinds=match($type){'sale'=>['customer'],'purchase'=>['supplier'],'rep'=>['rep'],'discount'=>['customer','rep'],'opening','receipt','payment'=>['customer','supplier','rep'],default=>[]};
@endphp
@if($reverse && !$manage) @php(abort(403)) @endif
<div class="panel entry {{$trade?'trade-entry '.$type:''}}">
@if($trade)@include('trade-entry')@endif
<div class="row"><label>نوع المستند<select id="doctype">@foreach($types as $k=>$t)@continue(in_array($k,['return','void']))
<option value="{{$base}}/new?type={{$k}}" @selected($type===$k)>{{$t}}</option>@endforeach
@if($reverse)<option selected value="">{{$types[$type]}}</option>@endif</select></label>
<a href="{{$base}}/catalog">إضافة بيانات أساسية ←</a></div>
<form method="post" action="{{$base}}/post" id="doc">@csrf
<input type="hidden" name="token" value="{{old('token',Illuminate\Support\Str::uuid())}}"><input type="hidden" name="type" value="{{$type}}">
<div class="grid doc-fields">
<label>التاريخ<input name="date" type="date" required max="{{date('Y-m-d')}}" value="{{old('date',date('Y-m-d'))}}"></label>
@if(!$reverse && ($invoice||!$goods))
<label>العملة<select name="currency">@foreach($currencies as $c)<option @selected(old('currency',request('currency'))===$c)>{{$c}}</option>@endforeach</select></label>@endif
@php($glOptions=(new \App\Chart)->options($type))
@if($glOptions)
<label>الحساب المحاسبي<select name="gl_code" required>
@foreach($glOptions as $number=>$label)
<option value="{{$number}}" @selected((string)old('gl_code',\App\Chart::defaultCode($type))===(string)$number)>{{$number}} · {{$label}}</option>
@endforeach
</select></label>
@endif
@if($partyKinds)
<label>{{$tradeParty}}<select name="party" required><option value="">{{$trade&&$invoice?'اختر '.$tradeParty:'اختر الطرف'}}</option>@foreach($entities->whereIn('kind',$partyKinds) as $e)<option value="{{$e->id}}" @selected(old('party',request('party'))==$e->id)>{{$e->name}} · {{$kinds[$e->kind]}}{{$e->code!==null && $e->code!==''?' · '.$e->code:''}}</option>@endforeach</select></label>
@endif
@if($goods)
@foreach(['store'=>'المخزن','dest'=>'إلى مخزن'] as $field=>$label)
@continue($field==='dest'&&$type!=='transfer')
<label>{{$label}}<select name="{{$field}}" required><option value="">اختر مخزناً</option>@foreach($entities->where('kind','store') as $e)<option value="{{$e->id}}" @selected(old($field)==$e->id)>{{$e->name}}{{$e->code!==null && $e->code!==''?' · '.$e->code:''}}</option>@endforeach</select></label>
@endforeach
@endif
@if($invoice || in_array($type,['receipt','payment','expense','income','deposit','cash_transfer']))
@foreach(['cash'=>'الخزنة','other'=>'إلى خزنة'] as $field=>$label)
@continue($field==='other'&&$type!=='cash_transfer')
<label>{{$label}}<select name="{{$field}}" @required(!$invoice)><option value="">{{$invoice?'بدون دفعة':'اختر الخزنة'}}</option>@foreach($entities->where('kind','cash') as $e)<option value="{{$e->id}}" @selected(old($field)==$e->id)>{{$e->name}}{{$e->code!==null && $e->code!==''?' · '.$e->code:''}}</option>@endforeach</select></label>
@endforeach
@endif
@if($type==='opening')<label>جانب الرصيد<select name="side"><option value="debit">مدين</option><option value="credit" @selected(old('side')==='credit')>دائن</option></select></label>@endif
@if(!$goods && !$reverse)<label>{{$voucher?($type==='receipt'?'المبلغ المستلَم':'مبلغ الصرف'):'المبلغ'}}<input type="number" inputmode="decimal" name="amount" min="0.01" step=".01" required value="{{old('amount',request('amount'))}}"></label>@endif
@if($reverse || in_array($type,['receipt','payment','discount']))<label>{{$reverse?'رقم المستند الأصلي':($voucher?'رقم الفاتورة إن وُجد':'رقم الفاتورة لتخصيص الدفعة أو الخصم')}}<input name="original" type="number" inputmode="numeric" min="1" @required($reverse) value="{{old('original',request('original'))}}"></label>@endif
</div>
@if($voucher)
<div class="voucher-picker" hidden>
<label>تخصيص لفاتورة مفتوحة<select id="tp-bills"><option value="">على الحساب</option></select></label>
<button type="button" class="quiet" id="tp-fill" disabled>استخدام المتبقي</button>
</div>
<p class="tp-help">اترك رقم الفاتورة فارغًا لتسجيل دفعة على الحساب. {{$type==='receipt'?'يمكن ربط الإذن بفاتورة عميل أو مندوب.':'يمكن ربط الإذن بفاتورة مشتريات المورد.'}}</p>
<div class="voucher-summary" aria-live="polite"><span id="tp-recipient"></span><strong id="tp-amount" dir="ltr"></strong></div>
<p id="tp-balance" role="status"></p>
@endif
@if($goods)
<div class="section-head"><h2>الأصناف</h2><span class="count-chip" aria-live="polite">عدد البنود <b id="line-count">{{count(old('lines',[[]]))}}</b></span></div>
<div id="lines">
@foreach(old('lines',[[]]) as $i=>$line)
<div @class(['line','priced'=>$invoice])>
<label>الصنف<select name="lines[{{$i}}][item]" required><option value="">اختر الصنف</option>@foreach($entities->where('kind','item') as $e)<option value="{{$e->id}}" @selected(($line['item']??'')==$e->id)>{{$e->name}} {{$e->code}}</option>@endforeach</select></label>
<label>الكمية<input data-qty name="lines[{{$i}}][units]" value="{{$line['units']??1}}" type="number" inputmode="numeric" min="1" max="1000000" required></label>
@if($invoice)<label>سعر الوحدة<input data-price name="lines[{{$i}}][price]" value="{{$line['price']??''}}" type="number" inputmode="decimal" min=".01" step=".01" required></label><label class="line-sum">قيمة البند<output>0.00</output></label>@endif
<button type="button" class="quiet" data-remove aria-label="إزالة البند">×</button>
</div>
@endforeach
</div>
<button type="button" class="quiet" id="addline">＋ إضافة صنف</button>
@endif
@if($invoice)
<div class="section-head payment-heading"><h2>الدفع والتقسيط</h2><bdi class="count-chip" id="payment-unit"></bdi></div>
@if($trade)
<div class="tp-short" hidden><button class="quiet" type="button" id="tp-full">دفع كامل</button><button class="quiet" type="button" id="tp-credit">بيع آجل</button><span id="tp-mode" role="status"></span></div>
@endif
<div class="grid totals">
<label>المدفوع الآن<input id="paid" type="number" inputmode="decimal" name="paid" step=".01" min="0" required value="{{old('paid',0)}}"></label>
<label>أقساط شهرية (٠ بدون تقسيط)<input type="number" inputmode="numeric" name="months" min="0" max="60" value="{{old('months',0)}}"></label>
<label>الإجمالي<output id="total">0.00</output></label><label>المتبقي<output id="remaining">0.00</output></label>
</div>
@if($trade)
<p class="tp-help">اختر خزنة عند استلام دفعة. أدخل عدد الأشهر لتوزيع المتبقي على أقساط شهرية.</p>
<details id="tp-plan" hidden><summary>معاينة جدول الأقساط</summary><div></div></details>
@endif
@endif
@if($reverse)<p class="error">ستُعكس كل حركات المستند، بما فيها الدفعة الأولى والمخزون. اعكس السندات التابعة أو فك تخصيصها قبل رد الفاتورة. عكس السند يعيد فتح المتبقي تلقائيًا.</p>@endif
@include('allocation')
<div class="row submit-row"><label class="grow">{{$reverse?'السبب':($voucher?'وذلك عن':($trade?'ملاحظات الفاتورة':'البيان'))}}<input @if($trade) placeholder="{{$voucher?'سبب الحركة أو مرجعها، يظهر في الطباعة':'مثال • التسليم بمخزن الفرع، يظهر في الطباعة'}}" @endif name="memo" maxlength="500" value="{{old('memo')}}" @required($reverse)></label><button>حفظ {{$tradeTitles[$type]??$types[$type]}}</button></div>
</form></div>
<details @if($restrict && $issues) open @endif>
<summary>نطاق المجموعة والملكية · {{count($scope)}} من {{count($choices)}}</summary>
<div class="scroll"><table><thead><tr><th>المنشأة</th><th>التصنيف</th><th>نسبة الملكية</th><th>منذ</th><th>أساس القرار</th></tr></thead><tbody>
@foreach($choices as $key=>$br)
@php($info=$scope[$key]??null)
<tr><td>{{$br->name}}</td><td>{{$info?\App\ClosingBook::STATUS[$info['status']]:'غير محدد'}}</td><td><bdi>{{isset($info['share'])?$fmt($info['share']).'%':'—'}}</bdi></td><td>{{$info['date']??'—'}}</td><td>{{$info['memo']??'—'}}</td></tr>
@endforeach
</tbody></table></div>
<form class="inputs" action="{{$base}}/scope" method="post">
@csrf
<input type="hidden" name="book" value="master"><input type="hidden" name="rev" value="{{$rev}}">
<label>المنشأة<select required name="entity"><option value="">اختر</option>
@foreach($choices as $br)<option value="{{$br->slug}}">{{$br->name}}</option>@endforeach
</select></label>
<label>الوضع<select name="status" required><option value="">اختر</option>
@foreach(\App\ClosingBook::STATUS as $k=>$label)<option value="{{$k}}">{{$label}}</option>@endforeach
</select></label>
<label>نسبة الملكية %<input type="number" name="share" min="0" max="100" step=".01"></label>
<label>تاريخ السريان<input type="date" required max="{{date('Y-m-d')}}" name="date"></label>
<label class="full">أساس تحديد السيطرة والملكية<input name="memo" maxlength="500" required></label>
<small class="full">اترك النسبة فارغة للأم والفرع المباشر. سجّل النسبة الفعلية لبقية المنشآت. يكون تحديد السيطرة بحسب الحقوق والعقود. أدخل تاريخًا جديدًا عند التغيير.</small>
<label class="check"><input type="checkbox" value="1" name="replace"> تصحيح في التاريخ نفسه</label>
<button>حفظ نطاق المنشأة</button>
</form>
</details>
@if($scopeWarnings)
<details><summary>بنود تتطلب مراجعة · {{count($scopeWarnings)}}</summary>
@foreach($scopeWarnings as $message)<div class="row">{{$message}}</div>@endforeach
</details>
@endif
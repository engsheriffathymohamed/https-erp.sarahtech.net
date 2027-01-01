<section class="panel sheet">
<h2>دفتر تسويات التقارير · {{$unit}}</h2>
<p>تظهر القيود هنا وفي القوائم المعدلة. تحفظ اليومية التشغيلية وميزانها الأصلي بصورة مستقلة. تُسجّل حركات الخزائن والأطراف والكميات والأصول من مستنداتها.</p>
<a href="{{$base}}/annual?to={{$to}}">حزمة القوائم والمقارنات</a>
</section>
@if($user->owner)
@foreach(['adjust'=>'إضافة قيد تسوية غير نقدي','reverse'=>'عكس قيد تسوية','nrv'=>'تقييم صافي القيمة القابلة للتحقق','loss'=>'تقدير خسائر الائتمان على الذمم التجارية','note'=>'إضافة إيضاح للفترة'] as $mode=>$caption)
<details class="panel private" @if(old('mode')===$mode) open @endif>
<summary>{{$caption}}</summary>
<form method="post" action="{{$base}}/closing" class="inputs">
@csrf
<input type="hidden" name="mode" value="{{$mode}}">
<input type="hidden" name="book" value="{{$slug}}">
<input type="hidden" name="rev" value="{{$rev}}">
<label>{{$mode==='note'?'نهاية الفترة':'التاريخ'}}<input type="date" name="date" required value="{{old('mode')===$mode?old('date'):$to}}" max="{{date('Y-m-d')}}"></label>
@if(in_array($mode,['adjust','reverse']))
@if(!empty($flow->active))<label>مركز التسوية<select required name="center"><option value="">اختر المركز</option>@foreach($flow->allowed as $cid=>$card)<option value="{{$cid}}">{{$card['name']}}</option>@endforeach</select></label><p>تُرسل إلى اليومية للمراجعة قبل إدراجها في سجل التسويات المستقل.</p>@endif
<label>مرجع جديد<input name="code" required maxlength="30" placeholder="ADJ-001" dir="ltr" value="{{old('mode')===$mode?old('code'):''}}"></label>
@endif
@if($mode==='adjust')
<p class="full">اختر سطرين على الأقل. تُستخدم التسويات للمستحقات والدفعات المقدمة والضرائب والمخصصات وغيرها بناءً على مستند مؤيد. لا تكرر الإهلاك أو تكلفة المباع المحسوبة آليًا.</p>
<div class="full" style="min-width:0">
@for($i=0;$i<8;$i++)
<div class="inputs" style="grid-template-columns:minmax(0,2fr) minmax(0,1fr) minmax(0,1fr);margin-bottom:10px">
<label>الحساب {{$i+1}}<select name="lines[{{$i}}][gl]"><option value="">اختيار</option>
@foreach($allowed as $gl=>$label)<option value="{{$gl}}" @selected(old("lines.$i.gl")==$gl)>{{$gl}} · {{$label}}</option>@endforeach</select></label>
@foreach(['dr'=>'مدين','cr'=>'دائن'] as $k=>$titleLine)
<label>{{$titleLine}}<input name="lines[{{$i}}][{{$k}}]" inputmode="decimal" dir="ltr" type="number" min="0" step=".01" value="{{old("lines.$i.$k")}}"></label>
@endforeach
</div>
@endfor
</div>
@elseif($mode==='reverse')
<label>القيد الأصلي<select name="source" required><option value="">اختيار</option>
@foreach($facts['adjust']??[] as $id=>$a)
@if(empty($a['source'])&&!in_array((string)$id,array_column($facts['adjust'],'source'),true))
<option value="{{$id}}">{{$id}} · {{$a['date']}} · {{$a['memo']}}</option>
@endif
@endforeach
</select></label>
@elseif($mode==='loss')
<p class="full">للذمم المؤهلة للنهج المبسط، أدخل نسبة خسارة متوقعة على مدى العمر مدعومة بالتحصيلات السابقة والظروف والتوقعات وأثر التوقيت. يطبق التقرير أحدث نسبة حتى تاريخ التقرير على الرصيد المدين لكل عملة لهذا الطرف. أعد التقدير عند كل إقفال.</p>
<label>الطرف<select name="party" required><option value="">اختر</option>
@foreach(['customer','rep'] as $kind)
@foreach($inventoryChoices[$kind]??[] as $e)<option value="{{$e->id}}">{{config('erp.kinds')[$kind]}} · {{$e->name}}</option>@endforeach
@endforeach
</select></label>
<label>النسبة %<input name="percent" type="number" required step="0.01" min="0" max="100"></label>
@elseif($mode==='nrv')
<p class="full">استخدم سعر البيع المقدر للوحدة مطروحًا منه تكاليف الإتمام والتكاليف اللازمة للبيع. يقارن النظام التقدير بتكلفة رصيد نهاية اليوم. يتوقف عكس الانخفاض عند التكلفة الأصلية.</p>
@foreach(['item'=>'الصنف','store'=>'المخزن'] as $field=>$label)
<label>{{$label}}<select name="{{$field}}" required><option value="">اختيار</option>
@foreach($inventoryChoices[$field]??[] as $e)<option value="{{$e->id}}">{{$e->name}}</option>@endforeach
</select></label>
@endforeach
<label>صافي قيمة الوحدة<input type="number" required name="unit" step=".01" min="0"></label>
@else
<label class="full">موضوع الإيضاح<select name="topic" required>
@foreach(\App\ClosingBook::TOPICS as $k=>$label)<option value="{{$k}}">{{$label}}</option>@endforeach
</select></label>
<label class="full">نص الإيضاح<textarea name="body" required rows="6" style="width:100%" maxlength="6000">{{old('body')}}</textarea></label>
@endif
<label class="full">المستند المؤيد وسبب التسجيل<input required name="memo" maxlength="500" value="{{old('mode')===$mode?old('memo'):''}}"></label>
@if(in_array($mode,['note','nrv','loss']))<label class="check"><input type="checkbox" name="replace" value="1"> تصحيح مدخل قائم في التاريخ نفسه</label>@endif
<button>حفظ في دفتر التقارير</button>
</form></details>
@endforeach
@endif
<section class="panel"><h2>قيود التسوية للفترة</h2>
<div class="scroll"><table><thead><tr><th>التاريخ</th><th>المرجع</th><th>الحساب</th><th>مدين</th><th>دائن</th><th>المصدر</th><th>المستخدم</th></tr></thead><tbody>
@foreach($facts['adjust']??[] as $ref=>$a)
@continue($a['date']<$from||$a['date']>$to)
@foreach($a['lines'] as $gl=>$v)
<tr><td>{{$a['date']}}</td><td>{{$ref}} @if(isset($a['source'])) · عكس {{$a['source']}} @endif</td>
<td>{{$gl}} · {{$chart[$gl]['name']??'راجع الدليل'}}</td><td>{{$fmt(max(0,$v))}}</td><td>{{$fmt(max(0,-$v))}}</td><td>{{$a['memo']}}</td><td>{{$a['actor']}}</td></tr>
@endforeach
@endforeach
</tbody></table></div></section>
<section class="panel"><h2>تقديرات الائتمان والمخزون والإيضاحات</h2>
@foreach($facts['loss']??[] as $r)
@continue($r['date']<$from||$r['date']>$to)
<div class="row"><span>{{$r['date']}} · {{$entities[$r['party']]}} · {{$r['memo']}}</span><bdi>{{$fmt($r['bp'])}}%</bdi></div>
@endforeach
@foreach(['nrv','note'] as $kind)
@foreach($facts[$kind]??[] as $a)
@continue($a['date']<$from||$a['date']>$to)
<h3>{{$a['date']}} · {{$kind==='note'?\App\ClosingBook::TOPICS[$a['topic']]:$entities[$a['item']].' / '.$entities[$a['store']]}}</h3>
<div style="white-space:pre-wrap">{{$kind==='note'?$a['body']:$fmt($a['unit']).' '.$unit}}</div>
<small>{{$a['memo']}} · {{$a['actor']}}</small>
@endforeach
@endforeach
</section>

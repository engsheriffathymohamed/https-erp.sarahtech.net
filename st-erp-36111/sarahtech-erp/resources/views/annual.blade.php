<section class="panel">
<h2>حزمة المراجعة · {{$unit}}</h2>
<p>الفترة الحالية <bdi>{{$from}} — {{$to}}</bdi> والسابقة <bdi>{{$priorFrom}} — {{$priorTo}}</bdi>. تبدأ المقارنة قبل سنة، ولا تشمل حركات خارج الفترتين في نتيجة كل فترة. تعني علامة «—» غياب سجل مالي حتى تاريخ القطع. وجود سجل لا يثبت اكتمال الفترة.</p>
<p class="warning">الإيضاحات الحالية {{count($notes)}} من {{count(\App\ClosingBook::TOPICS)}} والسابقة {{count($oldNotes)}}. هذه محاور للمراجعة ويحدد المحاسب الإفصاحات الإضافية المطلوبة.</p>
<a href="{{$base}}/closing?to={{$to}}">عرض التسويات والإيضاحات</a>
</section>
@if(!empty($prevChecks)||!empty($priorReview))
<details class="panel" open><summary>مراجعة الفترة السابقة · {{$priorTo}}</summary>
@foreach($prevChecks as $msg)<p class="warning">{{$msg}}</p>@endforeach
@foreach($priorReview as $standard=>$message)<div class="row"><bdi>{{$standard}}</bdi><span>{{$message}}</span></div>@endforeach
</details>
@endif
@foreach(\App\Statements::HEAD as $id=>$label)
<section class="panel sheet">
<h2>{{$label}}</h2>
<div class="scroll"><table><thead><tr><th>البيان</th><th data-local>الحالية</th><th data-local>السابقة</th><th data-local>التغير</th><th>السابقة USD</th><th>الحالية USD</th></tr></thead><tbody>
@foreach($summary[$id] as $name=>$current)
@php($was=$previous[$id][$name])
<tr class="{{$loop->last||str_starts_with($name,'إجمالي')?'strong':''}}"><td>{{$name}}</td>
@foreach([($available??true)?$current:null,($priorAvailable??true)?$was:null,(($available??true)&&($priorAvailable??true))?$current-$was:null] as $n)<td data-local class="{{$n<0?'minus':''}}"><bdi>{{$n===null?'—':$fmt($n)}}</bdi></td>@endforeach<td>{{$priorAvailable&&isset($pastDollar[$id][$name])?$fmt($pastDollar[$id][$name]):'—'}}</td><td>{{$available&&isset($dollar[$id][$name])?$fmt($dollar[$id][$name]):'—'}}</td></tr>
@endforeach
</tbody></table></div>
</section>
@endforeach
@if($available&&$unit!=='USD'&&isset($dollar['equity']['احتياطي ترجمة العرض']))<p>يشمل رصيد حقوق الملكية النهائي احتياطي ترجمة العرض بمبلغ <bdi>{{$fmt($dollar['equity']['احتياطي ترجمة العرض'])}} USD</bdi>.</p>@endif
@if($available??true)
<section class="panel"><h2>ميزان العرض المعدّل · {{$unit}}</h2>
<p>مجاميع بنود التقارير بعد التسويات والتحويل إلى عملة المنشأة. يشمل الأرصدة السابقة ونتائج الفترة قبل إقفالها في حقوق الملكية.</p>
<div class="scroll"><table><thead><tr><th>البند</th><th data-local>مدين</th><th data-local>دائن</th><th>الرصيد الموقّع USD</th></tr></thead><tbody>
@foreach($trialRows as $k=>$n)<tr><td>{{$k}}</td><td data-local>{{$fmt(max(0,$n))}}</td><td data-local>{{$fmt(max(0,-$n))}}</td><td>{{$usdAt($n)}}</td></tr>@endforeach
@php($debit=array_sum(array_filter($trialRows,fn($n)=>$n>0)))
<tr class="strong"><td>الإجمالي</td><td data-local>{{$fmt($debit)}}</td><td data-local>{{$fmt(-array_sum(array_filter($trialRows,fn($n)=>$n<0)))}}</td><td>{{$usdAt(array_sum($trialRows))}}</td></tr>
</tbody></table></div></section>
@endif
@if($calc->lossRows)
<section class="panel"><h2>تقديرات الخسائر الائتمانية · {{$unit}}</h2>
<div class="scroll"><table><thead><tr><th>الطرف</th><th data-local>الرصيد المدين</th><th>آخر تقدير</th><th>النسبة</th><th data-local>المخصص</th><th>المخصص USD</th></tr></thead><tbody>
@foreach($calc->lossRows as $id=>$row)
<tr><td>{{$entities[$id]}}</td><td data-local>{{$fmt($row[0])}}</td><td>{{$row[3]??'غير مقدّر'}}</td><td>{{isset($row[1])?$fmt($row[1]).'%':'—'}}</td><td data-local>{{isset($row[2])?$fmt($row[2]):'—'}}</td><td>{{$usdAt($row[2]??null)}}</td></tr>
@endforeach
</tbody></table></div></section>
@endif
<section class="panel"><h2>إيضاحات القوائم</h2>
@foreach(\App\ClosingBook::TOPICS as $topic=>$label)
<h3>{{$loop->iteration}} · {{$label}}</h3>
@foreach([$to=>$notes,$priorTo=>$oldNotes] as $day=>$content)
<div style="white-space:pre-wrap"><bdi>{{$day}}</bdi> · {{$content[$topic]??'لم يُستكمل'}}</div>
@endforeach
@endforeach
</section>
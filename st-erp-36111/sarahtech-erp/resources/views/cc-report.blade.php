@php($rep=$reportData)
<div class="cc-head"><h2>مقارنة إدارية • {{$rep['from']}} ← {{$rep['to']}}</h2>
@if(!empty($rep['orgTitle']))<b>{{$rep['orgTitle']}}</b>@endif
<p>يُحوّل كل سطر بمعامله قبل الجمع. لا تُضاف العملات المساعدة إلى الإجمالي. القوائم المجمّعة لها نطاق واستبعادات مستقلة.</p></div>
<section class="panel no-paper">
<form method="get"><div class="cc-grid">
<label>من<input name="from" type="date" required value="{{$rep['from']}}"></label>
<label>إلى<input name="to" type="date" required value="{{$rep['to']}}"></label>
@if($user->owner)
<label>التجميع الإداري عبر المنشآت<select name="org"><option value="">حسب نطاق المنشأة أدناه</option>
@foreach((new \App\Organization)->nodes as $no=>$unit)
<option value="{{$no}}" @selected(($rep['f']['org']??'')==$no)>{{$no}} · {{$unit->path}}</option>
@endforeach</select><small>اختيار مجموعة يتقدم على فلتر المركز وخيار كل المنشآت.</small></label>
@endif
<label>المركز<select name="center"><option value="">كل مراكز المنشأة</option>@foreach($flow->allowed as $id=>$profile)<option value="{{$id}}" @selected(($rep['center']??null)==$id)>{{$profile['name']}}</option>@endforeach</select></label>
<label>رمز حساب لتفصيل الأستاذ<input name="gl" value="{{$rep['f']['gl']??''}}"></label>
</div><div class="cc-row">
@if($user->owner)<label class="cc-check"><input type="checkbox" name="all" value="1" @checked(!empty($rep['f']['all']))>كل المنشآت دون التقيد بالمركز المحدد</label>@endif
<label class="cc-check"><input type="checkbox" name="current" value="1" @checked(!empty($rep['f']['current']))>المعاملات المصححة حسب يوم الحركة</label>
<button>استخراج</button><label class="cc-check"><input type="checkbox" checked onchange="document.querySelectorAll('.cc-opt').forEach(c=>c.hidden=!this.checked)">إظهار العملات الاختيارية</label></div></form>
</section>
@if($rep['blocks'])<div class="error">تعذّر اعتماد الإجمالي. النتائج التالية جزئية. {{implode(' · ',array_slice($rep['blocks'],0,8))}}</div>@endif
@if(!empty($rep['reason']))<p class="hint">نسخة محفوظة · {{$rep['reason']}}</p>@endif
<section class="panel"><h2>المصروفات المسجلة حسب البند والمركز · USD</h2>
<div class="scroll"><table><thead><tr><th>البند</th>@foreach($rep['names'] as $caption)<th>{{$caption}}</th>@endforeach<th>الإجمالي USD</th></tr></thead><tbody>
@foreach($rep['matrix'] as $titleLine=>$values)<tr><td>{{$titleLine}}</td>@foreach($rep['names'] as $k=>$cap)<td>{{$money($values[$k]??0)}}</td>@endforeach<td>{{$money(array_sum($values))}}</td></tr>@endforeach
<tr><td>إجمالي المتاح</td>@foreach($rep['names'] as $k=>$cap)<td>{{$money($rep['sums'][$k]??0)}}</td>@endforeach<td>{{$money($rep['expenseTotal'])}}</td></tr></tbody></table></div>
<small>حسابات المصروفات دون المشتريات وتسويات التقارير المنفصلة.</small></section>
<section class="panel"><h2>ميزان المراجعة · USD</h2><div class="scroll"><table><thead><tr><th>الحساب</th><th>افتتاحي</th><th>مدين</th><th>دائن</th><th>صافي الرصيد USD</th></tr></thead><tbody>
@foreach($rep['trial'] as $row)<tr><td>{{$row[0]}}</td>@foreach(array_slice($row,1) as $n)<td><bdi>{{$money($n)}}</bdi></td>@endforeach</tr>@endforeach
<tr><td>الإجمالي</td><td>{{$money(array_sum(array_column($rep['trial'],1)))}}</td><td>{{$money($rep['debit'])}}</td><td>{{$money($rep['credit'])}}</td><td>{{$money(array_sum(array_column($rep['trial'],4)))}}</td></tr>
</tbody></table></div></section>
<section class="panel"><h2>تفصيل الأستاذ · المدين موجب والدائن سالب</h2>
<div class="scroll"><table><thead><tr><th>المركز</th><th>التاريخ والمستند</th><th>الحساب والطرف</th><th class="cc-opt">الأصل</th><th class="cc-opt">المعامل</th><th class="cc-opt">المحلي</th>@foreach($rep['units'] as $u)<th class="cc-opt">{{$u}}</th>@endforeach<th>التقييم USD</th></tr></thead><tbody>
@foreach($rep['details'] as $r)
<tr><td>{{$r[0]}}</td><td>{{$r[1]}} · #{{$r[2]}}</td><td>{{$r[3]}} {{$r[4]}}</td><td class="cc-opt"><bdi>{{$r[6]==='USD'?'—':$money($r[5]).' '.$r[6]}}</bdi></td>
<td class="cc-opt">{{$r[7]}}</td><td class="cc-opt"><bdi>{{in_array($r[9],['USD',$r[6]])?'—':$money($r[8]).' '.$r[9]}}</bdi></td>
@foreach($rep['units'] as $u)<td class="cc-opt"><bdi>{{isset($r[10][$u])&&$u!==$r[6]?$money($r[10][$u]):'—'}}</bdi></td>@endforeach<td><bdi>{{$money($r[11])}}</bdi></td></tr>
@endforeach</tbody></table></div></section>
@if($user->owner)
<section class="panel"><h2>إصدارات تقارير المراكز</h2>
@if(!$rep['blocks']&&$rep['ratesUsed']&&!request('record'))
<form action="{{$base}}/cc-report" method="post" class="cc-row no-paper">@csrf
@foreach($rep['f'] as $name=>$v)<input type="hidden" name="{{$name}}" value="{{$v}}">@endforeach
<input type="hidden" name="digest" value="{{hash('sha256',\App\CenterSystem::json($rep))}}">
<label>مرجع الاعتماد أو سبب إصدار جديد<input name="reason" required maxlength="200"></label><button>اعتماد وحفظ المعاملات</button></form>@endif
@foreach($db->table('cc_reports')->orderByDesc('id')->get(['id','actor','created']) as $snap)<a href="?record={{$snap->id}}">#{{$snap->id}} · {{$snap->actor}} · {{$snap->created}} UTC</a> @endforeach
</section>
@endif

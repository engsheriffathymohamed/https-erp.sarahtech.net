@php
$names=\App\FinancePages::PAGES+\App\Statements::HEAD;
$setup=$page==='finsetup';
$fmt=fn($n)=>$money((int)$n);
@endphp
<style>
.fins{font-variant-numeric:tabular-nums;overflow-wrap:anywhere}
.fins .head,.fins .switches{display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:10px}
.fins .switches{justify-content:flex-start;margin:10px 0 18px}
.fins .switches a{padding:8px 13px;min-height:42px;border-radius:9px;color:var(--muted);font-weight:600}
.fins .switches a[aria-current],.fins .switches a:hover{color:var(--brand);background:var(--brand-soft)}
.fins h2{font-size:19px;margin:0 0 8px}
.fins h3{font-size:16px}
.fins small,.fins p{color:var(--muted);line-height:1.8}
.fins .amount{font-weight:700;font-family:var(--digits)}
.fins .minus{color:var(--red)}
.fins .strong{border-radius:8px;background:var(--brand-soft);padding-inline:12px;color:#173c83;font-weight:700}
.fins .warning{background:var(--amber-bg);color:var(--amber);padding:12px;border-radius:10px}
.fins .inputs{display:grid;gap:12px;grid-template-columns:repeat(auto-fit,minmax(min(100%,194px),1fr));align-items:end}
.fins .inputs input,.fins .inputs select,.fins .inputs label{min-width:0;width:100%}
.fins .inputs .check input{width:20px;height:20px;vertical-align:middle}
.fins .check{display:block}
.fins .full{grid-column:1/-1}
.fins .panel{border-top:3px solid #d3e0f6}
.fins .sheet{border-top-color:var(--brand)}
.fins details summary{font-weight:700;cursor:pointer;padding:8px 0}
.fins .scroll{max-height:620px}
.fins .note{font-size:14px;display:block;margin:10px 0}
@media(max-width:730px){.fins .scroll{max-height:none}.fins .switches{gap:3px}.fins .switches a{font-size:14px;padding:8px}.fins .amount{font-size:15px}}
@media print{.fins form,.fins .switches,.fins .private,.fins .btn{display:none!important}.fins .scroll{max-height:none}.fins .sheet{break-inside:avoid}.fins .row{padding:4px 0}.fins .panel{margin-bottom:12px}.fins .strong{color:black}}
</style>
<div class="fins">
<nav class="switches" aria-label="التقارير المالية">
@foreach(\App\FinancePages::PAGES as $key=>$label)
@continue(($key==='consolidated'&&!$user->owner)||($key==='finsetup'&&!$manage))
<a href="{{$base}}/{{$key}}?{{http_build_query($period)}}" @if($key===$page) aria-current="page" @endif><svg viewBox="0 0 24 24" aria-hidden="true"><path d="{{$icons[$key]}}"/></svg>{{$label}}</a>
@endforeach
</nav>
<section class="panel">
<div class="head"><h2>{{$group?'المجموعة':$branch->name}} · <bdi>{{$unit}}</bdi></h2>
@if($summary)<a class="btn quiet" href="{{$base}}/{{$page}}?{{http_build_query($period+['export'=>1])}}">تصدير الملخص CSV</a>@endif</div>
@if(!$setup)
<p>من <bdi>{{$from?:'بداية التسجيل'}}</bdi> حتى <bdi>{{$to}}</bdi></p>
<form class="inputs" method="get" action="{{$base}}/{{$page}}">
<label>بداية الفترة<input type="date" value="{{$from}}" name="from"></label>
<label>نهاية الفترة<input type="date" value="{{$to}}" name="to" required></label>
@if($group)
<label>نطاق العرض<select name="controlled"><option value="0">جميع المنشآت · عرض إداري فقط</option><option value="1" @selected($restrict)>الأم وفروعها والمنشآت المسيطر عليها</option></select></label>
@endif
<button>عرض التقرير</button><a class="btn quiet" href="{{$base}}/{{$page}}">{{$page==='annual'?'السنة الحالية':'من بداية التسجيل'}}</a>
</form>
@endif
<small class="note">مسودة للمراجعة · تقارير إدارية محسوبة من المستندات وتُعرض تسوياتها منفصلة عن القيود. يبقى دفتر الأستاذ وميزان المراجعة بعملة القيد الأصلية.</small>
@if($group)
<p class="warning">تجميع إداري أولي بالدولار · {{$restrict?'فترات السيطرة الفعلية':'جميع المنشآت بما فيها غير النشطة'}}. في نطاق السيطرة تدخل نتائج الفترات الخاضعة فقط، وتدخل أرصدة نهاية الفترة للمنشآت القائمة بالنطاق كاملة. تظهر نقدية الدخول والخروج منفصلة. يُعرض توزيع تقديري لنتيجة الفترة والدخل الشامل عند ثبات الملكية المباشرة وتحديد الفترة وغياب الاستبعادات. راجع بنود النطاق قبل الاعتماد. راجع تاريخ انتقال السيطرة والاستثمارات والشهرة والاستبعادات وأثر تغير الملكية خلال الفترة.</p>
@include('scope')
@endif
</section>
@if($page==='closing')
@include('closing')
@else
@if($issues)
<section class="panel"><h2>تعذّر اعتماد الأرقام</h2>
<p>لن تظهر مجاميع ناقصة. راجع المدخلات التالية ثم أعد عرض التقرير.</p>
@foreach($issues as $key=>$reason)
<div class="row"><span>{{$reason}}</span>@if($manage && $branches->has($key))<a href="{{url('/b/'.$key.'/finsetup')}}">مدخلات التقارير</a>@endif</div>
@endforeach
</section>
@endif
@if($summary && !$group)
@foreach($calc->checks as $checkNote)<p class="warning">{{$checkNote}} <a href="{{$base}}/closing?to={{$to}}">مراجعة المدخلات</a></p>@endforeach
@if($page==='income_statement'||$page==='position'||$annual)
<p class="note">راجع تصنيف التمويل والاستثمار وفروق الصرف وآجال الذمم والمخصصات وفق عقود المنشأة ونشاطها. أرقام التقارير مسودات للمراجعة وليست إقرارًا بالمطابقة.</p>
@endif
@endif
@if($summary && !$group && !empty($review))
<details class="panel" @if($annual || !$available) open @endif>
<summary>مراجعة تطبيق المعايير · {{count($review)}} محاور</summary>
<p>تتغير هذه المحاور بحسب حركات المنشأة. لا تمثل إقرارًا بالمطابقة أو قائمة كاملة بالإفصاحات المطلوبة.</p>
@foreach($review as $standard=>$message)<div class="row"><strong><bdi>{{$standard}}</bdi></strong><span>{{$message}}</span></div>@endforeach
@if($annual)<a href="{{$base}}/closing?to={{$to}}">تسجيل الإيضاحات وتسويات الفترة</a>@endif
</details>
@endif
@if(!$group&&$summary)
@if($unit!=='USD')
<label class="cc-check no-paper"><input type="checkbox" checked onchange="document.querySelectorAll('.fins .local-report,.fins [data-local]').forEach(e=>e.hidden=!this.checked)"> إظهار عملة المنشأة</label>
@endif
<p class="note">التقييم بالدولار إداري. تستخدم القوائم أسعار الحركات والأرصدة، وتُعرض التفاصيل المساعدة بسعر نهاية فترتها أو يوم الحركة المؤرخة. تعني «—» غياب قيمة أو سعر موثّق. لا تجمع أعمدة العرض معًا.</p>
@if(!empty($dollarError))<p class="hint">لم يكتمل التقييم بالدولار · {{$dollarError}}</p>@endif
@endif
@if($annual && $summary)
@include('annual')
@else

@foreach($summary as $sid=>$items)
@php
$highlights = match($sid){
    'income_statement'=>['صافي المبيعات','مجمل الربح','صافي نتيجة الفترة'],
    'position'=>['إجمالي الأصول','إجمالي الالتزامات','إجمالي حقوق الملكية'],
    'cashflows'=>array_values(array_intersect_key(\App\Financials::FLOW,array_flip(['start','operating','end']))),
    default=>[]
};
@endphp
@if(count($highlights)===3 && !array_diff($highlights,array_keys($items)))
<div class="highlights" data-local aria-label="ملخص {{$names[$sid]}}" role="group">
@foreach($highlights as $highlight)
<div><span>{{$highlight}}</span><bdi dir="ltr" class="amount {{$items[$highlight]<0?'minus':''}}">{{$fmt($items[$highlight])}} <small>{{$unit}}</small></bdi></div>
@endforeach
</div>
@endif
<section class="panel sheet">
<div class="head"><h2>{{$names[$sid]}}</h2><small>{{$unit}} {{!$group&&$unit!=='USD'?' / USD':''}}</small></div>
@foreach($items as $label=>$amt)
<div class="row {{($loop->last||str_starts_with($label,'إجمالي')||str_starts_with($label,'مجمل'))?'strong':''}}"><span>{{$label}}</span><bdi class="amount local-report {{$amt<0?'minus':''}}">{{$fmt($amt)}}</bdi>@if(!$group&&$unit!=='USD')<bdi class="amount">{{isset($dollar[$sid][$label])?$fmt($dollar[$sid][$label]):'—'}} USD</bdi>@endif</div>
@endforeach
@if($sid==='position')<small class="note">تظهر أرصدة العملاء الدائنة والموردين المدينة منفصلة لكل طرف وعملة. راجع التبويب قبل الاعتماد.</small>@endif
@if($sid==='cashflows')<small class="note">التدفقات من حركات الخزائن مباشرة. التحويلات بين الخزائن لا تغيّر الصافي. تُفصل الأرصدة الافتتاحية عن النشاط وتُعرض السلف النقدية بين المنشآت مؤقتًا كاستثمار لدى المرسل وتمويل لدى المستلم. اعتمد التصنيف الفعلي في مدخلات التقارير. شراء المعدات استثماري.</small>@endif
@endforeach
@endif
@if($summary && !$group)
@foreach($schedule??[] as $heading=>$lines)
<section class="panel sheet">
<div class="head"><h2>{{$heading}}</h2><small>{{$unit}}</small></div>
<div class="scroll"><table><thead><tr><th>بيان الحركة</th><th data-local>الحالية</th>@if($annual)<th data-local>السابقة</th><th>السابقة USD</th>@endif<th>الحالية USD</th></tr></thead><tbody>
@foreach($lines as $caption=>$amount)
<tr><td>{{$caption}}</td><td data-local><bdi>{{$available?$fmt($amount):'—'}}</bdi></td>
@if($annual)<td data-local><bdi>{{$priorAvailable?$fmt($oldSchedule[$heading][$caption]):'—'}}</bdi></td><td>{{$priorAvailable?$usdAt($oldSchedule[$heading][$caption],$priorTo):'—'}}</td>@endif<td>{{$available?$usdAt($amount):'—'}}</td></tr>
@endforeach
</tbody></table></div>
</section>
@endforeach
@if($page==='valuation')
<section class="panel"><h2>متوسط التكلفة المتحرك حسب المخزن</h2>
<p>تغيّر الواردات المتوسط. يخرج الصنف بتكلفة المخزن عند الصرف، وينتقل إلى المخزن الآخر بالقيمة نفسها. الرقم المعروض للوحدة مقرّب.</p>
<div class="scroll"><table><thead><tr><th>الصنف</th><th>المخزن</th><th>الكمية</th><th data-local>المتوسط</th><th data-local>التكلفة</th><th data-local>الانخفاض</th><th data-local>صافي القيمة</th><th>آخر تقييم</th><th>صافي القيمة USD</th></tr></thead><tbody>
@forelse($calc->inventory as $item)
<tr><td>{{$entities[$item['item']]}}</td><td>{{$entities[$item['store']]}}</td><td>{{$item['qty']}}</td><td data-local>{{$item['qty']?$fmt(\App\Financials::ratio($item['value'],1,$item['qty'])):'—'}}</td><td data-local>{{$fmt($item['value'])}}</td><td data-local>{{$fmt($item['reserve'])}}</td><td data-local>{{$fmt($item['value']-$item['reserve'])}}</td><td>{{$item['measured']??'لم يقيّم'}}</td><td><bdi>{{$usdAt($item['value']-$item['reserve'])}}</bdi></td></tr>
@empty<tr><td colspan="9" class="empty">لا توجد حركات مخزون.</td></tr>@endforelse
</tbody></table></div></section>
<section class="panel"><h2>حركات التكلفة خلال الفترة</h2>
<div class="scroll"><table><thead><tr><th>التاريخ</th><th>المستند</th><th>الصنف</th><th>المخزن</th><th>الكمية</th><th data-local>تغيّر القيمة</th><th data-local>تكلفة المبيعات</th><th>تكلفة المبيعات USD</th></tr></thead><tbody>
@foreach($calc->moves as $m)
<tr><td>{{$m[0]}}</td><td><a href="{{$base}}/detail?id={{$m[1]}}">{{config('erp.types')[$m[2]]}} #{{$m[1]}}</a></td>
<td>{{$entities[$m[3]]}}</td><td>{{$entities[$m[4]]}} @if($m[8]) ↔ {{$entities[$m[8]]}} @endif</td>
<td><bdi>{{$m[5]}}</bdi></td><td data-local><bdi>{{$fmt($m[6])}}</bdi></td><td data-local><bdi>{{$fmt($m[7])}}</bdi></td><td><bdi>{{$usdAt($m[7],$m[0],$m[1])}}</bdi></td></tr>
@endforeach
</tbody></table></div></section>
@elseif($page==='assets')
<section class="panel"><h2>سجل الأصول</h2>
<p>إهلاك بالقسط الثابت في نهاية كل شهر بدءًا من شهر التشغيل وحتى استنفاد التكلفة القابلة للإهلاك، مع مراعاة قيمة الخردة.</p>
<div class="scroll"><table><thead><tr><th>الأصل</th><th>بدء الاستخدام</th><th data-local>التكلفة</th><th data-local>الخردة</th><th>الأشهر</th><th data-local>إهلاك الفترة</th><th data-local>المجمع</th><th data-local>صافي الدفترية</th><th>صافي الدفترية USD</th></tr></thead><tbody>
@forelse($calc->assets as $code=>$a)
<tr><td>{{$code}} · {{$a['name']}} @if($a['doc'])<a href="{{$base}}/detail?id={{$a['doc']}}">#{{$a['doc']}}</a>@endif</td><td>{{$a['date']}}</td>
<td data-local>{{$fmt($a['cost'])}}</td><td data-local>{{$fmt($a['residual'])}}</td><td><bdi>{{$a['monthsUsed']}} / {{$a['months']}}</bdi></td>
<td data-local>{{$fmt($a['period'])}}</td><td data-local>{{$fmt($a['cum'])}}</td><td data-local>{{$fmt($a['book'])}}</td><td><bdi>{{$usdAt($a['book'])}}</bdi></td></tr>
@empty<tr><td colspan="9" class="empty">لا توجد أصول بدأ استخدامها حتى هذا التاريخ.</td></tr>@endforelse
</tbody></table></div></section>
@elseif($page==='exchange')
<section class="panel"><h2>إعادة تقييم الأرصدة بالعملات الأجنبية</h2><p>تُحوّل العمليات بسعر يومها، وتُقيّم الأرصدة النقدية بسعر الإقفال. يشمل صافي الفترة فروق التسوية وإعادة التقييم بعد استبعاد فرق أول المدة. تظهر التزامات الموردين بإشارة دائنة سالبة.</p>
<div class="scroll"><table><thead><tr><th>الحساب</th><th>رصيد العملة</th><th data-local>القيمة التاريخية</th><th data-local>قيمة الإقفال</th><th data-local>الفرق السابق</th><th data-local>فرق الإقفال</th><th data-local>أثر الفترة</th><th>أثر الفترة USD</th></tr></thead><tbody>
@foreach($calc->fx as $key=>$rateRow)
@php($name=(\App\Financials::MONEY[explode(':',$key)[0]]??$key).' · '.(explode(':',$key)[1]??'USD'))
@php($x=$calc->fx[$key]['after'])
@php($prev=$calc->fx[$key]['before'][3]??0)
<tr><td>{{$name}}</td>@foreach([$x[0],$x[1],$x[2],$prev,$x[3],$x[3]-$prev] as $value)<td @if(!$loop->first) data-local @endif><bdi>{{$fmt($value)}}</bdi></td>@endforeach<td><bdi>{{$usdAt($x[3]-$prev)}}</bdi></td></tr>
@endforeach
</tbody></table></div>
<small>يشمل صافي الفرق أيضًا فروق مرتجعات الشراء وأرباح وخسائر الصرف المسجلة في حساباتها المخصصة. راجع عدم تكرار الأثر الآلي.</small></section>
@endif
<section class="panel"><h2>تسويات التقارير · {{$unit}}</h2>
@foreach($calc->adjustments as $label=>$v)<div class="row"><span>{{$label}}</span><bdi data-local>{{$fmt($v)}}</bdi><bdi>{{$usdAt($v)}} USD</bdi></div>@endforeach
<small>تُستبعد المشتريات من مصروف الفترة ويُحمّل المباع بتكلفته. تبقى الكمية غير المباعة في المخزون.</small>
</section>
@endif
@if($group && $summary)
<section class="panel"><h2>مساهمات المنشآت قبل الاستبعاد · USD</h2>
<p>تُترجم الأصول والالتزامات بسعر الإقفال، والحركات بسعر يومها، ويُعرض فرق الترجمة منفصلًا عن صافي النتيجة. يجب مراجعة فروق الترجمة وأثر تحويل التدفقات البينية.</p>
<div class="scroll"><table><thead><tr><th>الفرع</th><th>النتيجة</th><th>النقدية</th><th>فرق الترجمة USD</th></tr></thead><tbody>
@foreach($members as $key=>$m)<tr><td>{{$m[0]}}</td>@foreach(array_slice($m,1) as $n)<td><bdi>{{$fmt($n)}}</bdi></td>@endforeach</tr>@endforeach
</tbody></table></div></section>
@endif
@if($manage && ($setup||$page==='assets'||$group))
@include('finance-inputs')
@endif
@endif
</div>

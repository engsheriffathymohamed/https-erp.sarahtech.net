<section class="panel">
<div class="section-head"><h2>{{$range->label}}</h2><span class="count-chip">{{$combined->count}} مركز تشغيل</span></div>
<p>حركات المراكز النشطة المصرّح بها بعد الترحيل فقط. لا تدخل السجلات غير المنسوبة إلى بطاقة. اختر منشأة لعرض سجلها الكامل.</p>
<form method="get" class="filters no-paper">
<input type="hidden" name="range" value="{{$range->key}}">
<label>من<input type="date" name="from" value="{{$combined->from}}"></label>
<label>إلى<input type="date" name="to" value="{{$combined->to}}"></label>
@if(!in_array($page,['inventory','documents']))
<label>رقم الحساب أو المجموعة<input name="gl" maxlength="10" inputmode="numeric" value="{{request('gl')}}"></label>
@endif
@if($page!=='inventory')
<label>عملة الحركة<input name="currency" maxlength="3" placeholder="جميع العملات" value="{{request('currency')}}"></label>
@endif
<label>بحث<input name="q" value="{{request('q')}}"></label>
<div class="actions"><button>تطبيق</button><a class="btn quiet" href="{{$base}}/{{$page}}?range={{urlencode($range->key)}}">مسح الفلاتر</a>
@if($combined->complete)<button class="quiet" name="export" value="1">تصدير CSV</button>@endif</div>
</form>
@if(!$combined->complete)<p role="alert" class="error">توجد معاملات تاريخية ناقصة. النتائج جزئية، وتوقف التصدير والإجمالي.</p>@endif
@foreach($combined->notes as $note)<p>{{$note}}</p>@endforeach
@if(!in_array($page,['inventory','documents']))
<p>المحلية تخص كل مركز. تُجمع مبالغ USD بعد تحويل كل سطر بمعامله المحفوظ. الرصيد المدين موجب والدائن سالب. الأرقام إدارية قبل الاستبعادات والتسويات.</p>
@if($page==='trial'&&$combined->summary&&$combined->complete)
<p role="status">فرق حركة الفترة بالدولار <bdi>{{$money($combined->totals[5]-$combined->totals[6])}}</bdi> · فرق الختامي <bdi>{{$money($combined->totals[7])}}</bdi> · تؤثر فلاتر الحساب والعملة والبحث وتقريب السنت على التوازن.</p>
@endif
@endif
</section>
@foreach($combined->tables() as [$columns,$listRows])
<section class="panel records"><h2>{{$loop->first?$title:'تفاصيل الحركات'}}</h2>
<div class="scroll"><table><thead><tr>@foreach($columns as $col)<th scope="col">{{$col}}</th>@endforeach</tr></thead>
<tbody>@forelse($listRows as $cells)<tr>@foreach($cells as $value)<td><bdi>{{$value}}</bdi></td>@endforeach</tr>
@empty<tr><td colspan="{{count($columns)}}">لا توجد حركات مرحّلة مطابقة في النطاق والفترة المحددين.</td></tr>@endforelse</tbody></table></div>
</section>
@endforeach

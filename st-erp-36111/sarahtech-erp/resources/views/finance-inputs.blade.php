@php
$forms=$group?['elim']:($setup?['rate','stock','class']:['asset']);
@endphp
@if($group)
<section class="panel"><h2>استبعادات المجموعة المسجلة · USD</h2><small>الاستبعاد قيد تجميعي واحد لكل مرجع، يسري من تاريخه. استخدم مرجعًا جديدًا وعكس الطرفين عند الرد. لا تُعدِّل هذه الاستبعادات حركة خزنة أي فرع. لإعادة تصنيف التدفقات البينية اختر فئتين من التدفقات، يزداد صافي الفئة المدينة وينقص صافي الدائنة.</small>
@forelse($facts['elim']??[] as $code=>$e)
<div class="row"><span>{{$code}} · {{$e['date']}} · {{$e['src']}} / {{$e['dst']}} · مدين {{\App\FinData::ELIM[$e['debit']]}} · دائن {{\App\FinData::ELIM[$e['credit']]}} · {{$e['memo']}}</span><bdi>{{$fmt($e['amount'])}}</bdi></div>
@empty<p>لم تُدخل استبعادات. يعرض التقرير مجموع الفروع قبل استبعاد العمليات البينية.</p>@endforelse
</section>
@endif
@foreach($forms as $form)
@continue($form==='rate' && ($unit==='USD'||(!empty($flow->active)&&!$user->owner)))
<section class="panel private">
<h2>{{\App\FinData::KINDS[$form]}} · {{$unit}}</h2>
@if($form==='rate')
<p>أدخل عدد وحدات العملة المحلية لكل دولار واحد في التاريخ المحدد. يعتمد التقرير سعر يوم الحركة ويطلب سعر نهاية الفترة واليوم السابق للبداية عند الحاجة. يحتاج التجميع كذلك أسعار تواريخ الحركات المحلية والإهلاك.</p>
@if($days)<p class="warning">تواريخ حركات بالدولار بلا سعر · {{implode('، ',array_slice($days,0,25))}}</p>@endif
@elseif($form==='stock')
<p>أدخل سعر الوحدة بالعملة المحلية لحركات الإدخال غير المفوترة. تظهر القيمة ضمن المخزون مقابل رصيد التأسيس.</p>
@elseif($form==='asset')
<p>للأصل الافتتاحي، أدخل تكلفته المحلية وتاريخ بدء استخدامه. لشراء أصل بإذن صرف على حساب الأصل أو بمستند مصروف، أدخل رقم المستند واترك التكلفة فارغة. حدّد تاريخ الجاهزية للاستخدام والعمر والقيمة المتبقية. لا تسجّل الأصل نفسه مرة أخرى كرصيد افتتاحي.</p>
@elseif($form==='class')
<p>أدخل رقم مستند الخزينة أو البنك أو التحويل البيني وحدد غرض التدفق. اختر التشغيل للتسويات التجارية، وراجع السلف والتمويل حسب العقد. يتبع العكس تصنيف المستند الأصلي ويُعد شراء الأصل استثماريًا.</p>
@endif
<form action="{{$base}}/finance" method="post" class="inputs">
@csrf
<input type="hidden" name="kind" value="{{$form}}"><input type="hidden" name="book" value="{{$book}}">
<input type="hidden" name="rev" value="{{$rev}}">
@if(in_array($form,['asset','elim']))
<label>المرجع الثابت<input name="code" required maxlength="30" pattern="[a-zA-Z0-9_\-]{1,30}" placeholder="A-001" dir="ltr"></label>
@endif
@if(in_array($form,['rate','asset','elim']))
<label>{{$form==='asset'?'بدء الاستخدام':'التاريخ'}}<input type="date" name="date" required max="{{date('Y-m-d')}}"></label>
@endif
@if($form==='rate')
@if($branch->closed && $user->owner)
<label class="check full"><input type="checkbox" name="supplement" value="1"> استكمال سعر مفقود لفترة مقفلة فقط. لا يستبدل سعرًا مسجلًا. اذكر المصدر في البيان.</label>
@endif
<label>السعر مقابل 1 USD<input type="number" name="rate" required step="0.00000001" min="0.00000001" inputmode="decimal"></label>
@elseif($form==='stock')
<label>بند الإدخال<select name="line" required><option value="">اختر البند</option>
@foreach($rawLines as $l)<option value="{{$l->id}}">#{{$l->doc}} · بند {{$l->id}} · {{$entities[$l->item]}} × {{$l->units}} · {{$l->date}} · {{isset($facts['stock'][$l->id])?$fmt($facts['stock'][$l->id]['unit']):'بلا تكلفة'}}</option>@endforeach
</select></label>
<label>تكلفة الوحدة<input type="number" name="amount" step="0.01" min="0.01" required inputmode="decimal"></label>
@elseif($form==='asset')
<label>اسم الأصل<input name="name" maxlength="80" required></label>
<label>رقم إذن شراء الأصل أو مستند المصروف إن وجد<input name="doc" type="number" min="1" step="1"></label>
<label>تكلفة الأصل الافتتاحي<input type="number" name="amount" step="0.01" min="0.01"></label>
<label>قيمة الخردة<input type="number" name="residual" step="0.01" min="0" value="0" required></label>
<label>العمر بالأشهر<input name="months" type="number" min="1" max="1200" required></label>
@elseif($form==='class')
<label>رقم المستند<input name="doc" type="number" required min="1" step="1"></label>
<label>التصنيف<select name="category" required>@foreach(\App\FinData::FLOWS as $k=>$name)<option value="{{$k}}">{{$name}}</option>@endforeach</select></label>
@else
@foreach(['src'=>'المنشأة الأولى','dst'=>'المنشأة المقابلة'] as $key=>$label)
<label>{{$label}}<select name="{{$key}}" required><option value="">اختر</option>@foreach($choices as $br)<option value="{{$br->slug}}">{{$br->name}}</option>@endforeach</select></label>
@endforeach
@foreach(['debit'=>'مدين','credit'=>'دائن'] as $key=>$label)
<label>{{$label}}<select name="{{$key}}" required><option value="">اختر</option>@foreach(\App\FinData::ELIM as $k=>$label2)<option value="{{$k}}">{{$label2}}</option>@endforeach</select></label>
@endforeach
<label>المبلغ USD<input type="number" name="amount" step=".01" min=".01" required></label>
@endif
<label>المصدر أو سبب التعديل<input name="memo" required maxlength="150"></label>
@if(in_array($form,['asset','elim']))<label class="check"><input type="checkbox" name="replace" value="1"> تأكيد استبدال بيانات مرجع قائم</label>@endif
<button>حفظ للتقارير</button>
</form>
</section>
@endforeach
@if($page==='assets' && !empty($facts['asset']))
<details class="panel private"><summary>تصحيح أصل سُجّل بالخطأ</summary>
<p>يلغي هذا الإجراء ربط الإهلاك في الفترات المفتوحة ويُبقي تكلفة إذن شراء الأصل في الأستاذ ويعيد المصروف المرتبط إلى تصنيفه الأصلي. يبقى سجل التعديلات محفوظًا. لا يُستخدم لبيع أصل أو تخريده.</p>
<form action="{{$base}}/finance" method="post" class="inputs">
@csrf
<input type="hidden" name="kind" value="asset"><input type="hidden" name="book" value="{{$book}}">
<input type="hidden" name="rev" value="{{$rev}}"><input type="hidden" name="cancel" value="1">
<label>المرجع<select name="code" required><option value="">اختر الأصل</option>
@foreach($facts['asset'] as $id=>$record)<option value="{{$id}}">{{$id}} · {{$record['name']}}</option>@endforeach</select></label>
<label>السبب<input name="memo" required maxlength="150"></label>
<label class="check"><input type="checkbox" required name="replace" value="1"> تأكيد إلغاء الإدراج</label>
<button>إلغاء إدراج الأصل</button>
</form>
</details>
@endif
@if($setup)
<section class="panel"><h2>الأسعار المعتمدة في الفرع</h2>
@forelse(collect($facts['rate']??[])->sortKeysDesc() as $day=>$rate)
<div class="row"><span>{{$day}} · {{$rate['memo']}}</span><bdi>1 USD = {{$rate['rate']}} {{$unit}}</bdi></div>
@empty<p>لم تُدخل أسعار لهذا الفرع.</p>@endforelse
</section>
@endif
<details class="panel private"><summary>آخر ٥٠ تعديلًا على مدخلات التقارير</summary>
@forelse($audit as $log)
@php($payload=json_decode($log->payload,true))
<div class="row"><span>{{$log->created_at}} UTC · {{$log->actor}} · {{\App\FinData::KINDS[$log->kind]}} · {{$log->ref}} · {{$payload['memo']}}</span>
<bdi>{{match($log->kind){'rate'=>$payload['rate'],'stock'=>$fmt($payload['unit']),'asset'=>$payload['name'],'elim'=>$fmt($payload['amount']),'class'=>\App\FinData::FLOWS[$payload['category']],'adjust'=>$fmt(array_sum(array_filter($payload['lines'],fn($a)=>$a>0))),'nrv'=>$fmt($payload['unit']),default=>'—'} }}</bdi></div>
@empty<p>لا تعديلات بعد.</p>@endforelse</details>
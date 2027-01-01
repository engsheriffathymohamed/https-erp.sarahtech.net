@if($page==='settings')
<section class="panel"><h2>{{$branch->name}} · {{implode(' / ',$currencies)}}</h2>
<p>الإقفال الحالي · {{$branch->closed??'لا يوجد إقفال'}}</p>
<form method="post" class="stack" action="{{$base}}/settings">@csrf
<input type="hidden" name="closed" value="{{$branch->closed}}">
<label><input type="checkbox" value="1" name="allow_negative" @checked($branch->allow_negative)> السماح بالمخزون السالب</label>
<button>حفظ إعداد المخزون</button></form></section>
<section class="panel"><h2>فحص ما قبل الإقفال</h2>
<p>يمكن للمدير إجراء الفحص. يعتمد المالك الإقفال بعد المراجعة. سيُمنع الترحيل في الفترة المقفلة وسيُحتفظ بنسخة احتياطية. يمكن للمالك فقط استكمال سعر صرف مفقود مع توثيق مصدره.</p>
<form class="grid" method="get">
<label>حتى تاريخ شامل<input type="date" required name="review" max="{{date('Y-m-d')}}" value="{{$review['day']??date('Y-m-d')}}"></label>
<button>فحص دون إقفال</button></form>
@if(isset($review))
<p>من {{$review['from']?:'بداية التسجيل'}} حتى {{$review['day']}} · {{$branch->currency}}</p>
@foreach($review['totals'] as $label=>$amount)<div class="row"><span>{{$label}}</span><bdi>{{$money($amount)}}</bdi></div>@endforeach
@foreach($review['blocks'] as $problem)<p class="error">{{$problem}}</p>@endforeach
@foreach($review['notices'] as $note)<p>{{$note}}</p>@endforeach
<div class="actions">
<a class="btn quiet" href="{{$base}}/annual?to={{$review['day']}}">مراجعة القوائم</a>
<a class="btn quiet" href="{{$base}}/closing?to={{$review['day']}}">التسويات والإيضاحات</a>
<a class="btn quiet" href="{{$base}}/finsetup">الأسعار والتكلفة</a>
</div>
@if(!$review['blocks'] && $user->owner)
<form class="stack" method="post" action="{{$base}}/settings">@csrf
<input type="hidden" name="closed" value="{{$review['day']}}">
<input type="hidden" name="stamp" value="{{$review['stamp']}}">
<input type="hidden" name="allow_negative" value="{{$branch->allow_negative}}">
@if($review['notices'])<label>سبب قبول التنبيهات لهذه الفترة<input name="reason" required maxlength="400"></label>@endif
<label><input type="checkbox" name="confirm" value="1" required> راجعت النتائج وأعتمد إقفال الحركات حتى {{$review['day']}}. لا يمكن التراجع من هذه الشاشة.</label>
<button>اعتماد الإقفال وحفظ نسخة</button></form>
@endif
@endif
</section>
@elseif($page==='overview')
<div class="panel scroll"><table><thead><tr><th>الفرع</th><th>العملة</th><th>المبيعات</th><th>المشتريات</th><th>الخزائن</th><th>العملاء والمندوبون</th><th>مبيعات USD</th><th>مشتريات USD</th><th>خزائن USD</th><th>ذمم USD</th></tr></thead><tbody>
@foreach($summary as $code=>$list)
@forelse($list as $x)<tr><td><a href="{{url('/b/'.$code.'/dashboard')}}">{{$branches[$code]->name}}</a></td><td>{{$x->currency}}</td><td>{{$money($x->sales)}}</td><td>{{$money($x->purchases)}}</td><td>{{$money($x->cash)}}</td><td>{{$money($x->due)}}</td>@foreach(['usd_sales','usd_purchases','usd_cash','usd_due'] as $col)<td><bdi>{{$x->$col===null?'—':$money($x->$col)}}</bdi></td>@endforeach</tr>
@empty<tr><td><a href="{{url('/b/'.$code.'/dashboard')}}">{{$branches[$code]->name}}</a></td><td colspan="9">لم تُسجّل حركات مالية</td></tr>@endforelse
@endforeach</tbody><tfoot><tr><th colspan="6">إجمالي الفروع بالدولار قبل الاستبعادات</th>
@foreach(['usd_sales','usd_purchases','usd_cash','usd_due'] as $metric)
@php($amounts=collect($summary)->collapse()->pluck($metric))
<th><bdi>{{$amounts->containsStrict(null)?'غير مكتمل':$money($amounts->sum())}}</bdi></th>
@endforeach
</tr></tfoot></table></div>
@else
<section class="panel"><h2>حساب جديد في {{$branch->name}}</h2>
<form class="grid" action="{{$base}}/staff" method="post">@csrf<label>اسم المستخدم<input name="login" required></label><label>كلمة المرور<input type="password" autocomplete="new-password" name="password" minlength="10" maxlength="72" required></label>
<label>الصلاحية<select name="role">@foreach(config('erp.roles') as $key=>$label)<option value="{{$key}}">{{$label}}</option>@endforeach</select></label><button>إنشاء حساب</button></form></section>
<section class="panel"><h2>صلاحيات فرع {{$branch->name}}</h2>
@forelse($staff as $s)<form class="row" method="post" action="{{$base}}/grant">@csrf<input type="hidden" name="staff_id" value="{{$s->id}}"><b>{{$s->login}}</b><label>صلاحية المستخدم<select name="role"><option value="none">بدون وصول</option>@foreach(config('erp.roles') as $key=>$label)<option value="{{$key}}" @selected($roles->get($s->id)===$key)>{{$label}}</option>@endforeach</select></label><button class="quiet">تحديث</button></form>@empty<p>لا توجد حسابات إضافية.</p>@endforelse</section>
<details class="panel"><summary>تفعيل أو تعطيل حساب في جميع المنشآت</summary>
<p>التعطيل ينهي صلاحية الجلسات السابقة. تظل قيود الموظف محفوظة، وعند التفعيل يستعيد أدواره المسجلة.</p>
@foreach($staff as $s)
<form class="grid" method="post" action="{{$base}}/access">@csrf
<input type="hidden" name="staff_id" value="{{$s->id}}"><input type="hidden" name="active" value="{{$s->active?0:1}}">
<label><input type="checkbox" name="confirm" value="1" required> تأكيد {{$s->active?'تعطيل':'تفعيل'}} {{$s->login}} لجميع الفروع</label>
<button class="quiet">{{$s->active?'تعطيل':'تفعيل'}} الحساب</button></form>
@endforeach</details>
<section class="panel"><h2>إضافة فرع مستقل</h2><form class="grid" method="post" action="{{$base}}/branch">@csrf<label>اسم الفرع<input name="name" required></label><label>الرمز الإنجليزي<input name="slug" pattern="[a-z][a-z0-9_]{1,39}" required placeholder="lusaka"></label><label>رمز العملة المحلية<input required name="currency" pattern="[A-Z]{3}" placeholder="ZMW"></label><button>إنشاء الفرع</button></form></section>
<section class="panel"><h2>النسخ الاحتياطي</h2><p>راجع النسخ المجدولة وأنشئ نسخة مشفّرة لكل المنشآت. آخر نسخة محلية بالطريقة السابقة <bdi>{{$lastBackup??'—'}}</bdi></p><a class="btn" href="{{$base}}/backups">إدارة النسخ الاحتياطي</a></section>
<section class="panel"><h2>آخر العمليات الإدارية</h2>@foreach($log as $l)<div class="row"><span>{{$l->actor}} · {{$l->event}}</span><small>{{$l->details}}</small><bdi>{{$l->created_at}} UTC</bdi></div>@endforeach</section>
@endif
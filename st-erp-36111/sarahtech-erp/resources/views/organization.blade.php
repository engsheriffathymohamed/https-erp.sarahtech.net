@php
$org=new \App\Organization;
$editOrg=$org->nodes[(int)request('orgEdit',0)]??null;
if($editOrg && !$editOrg->parent)$editOrg=null;
$parentOrg=$editOrg->parent??(string)(int)request('under',1);
$freeCards=array_diff_key($flow->cards,$org->linked[$flow->slug]??[]);
@endphp
<details id="org-tree" class="panel" @if(request()->hasAny(['under','orgEdit'])||session('ok')||$errors->any()) open @endif>
<summary>شجرة مراكز التكلفة · {{count($org->nodes)}} عقدة · {{count($freeCards)}} بطاقة غير مرتبطة هنا</summary>
<p>تجمع الإدارة العليا نتائج الورش المرتبطة فقط. سجّل المصروفات الإدارية على بطاقة مستقلة تحتها. يظل لكل ورشة دليلها التشغيلي وصلاحياتها داخل المنشأة.</p>
<div class="scroll"><table><thead><tr><th>الرمز</th><th>المركز</th><th>المجموعة الأم</th><th>المستوى</th><th>النطاق</th><th>الإجراءات</th></tr></thead><tbody>
@foreach($org->nodes as $no=>$node)
<tr><td><bdi>{{$no}}</bdi></td><td><div style="padding-inline-start:{{($node->level-1)*14}}px">
@if(!$node->branch)<strong>{{$node->name}}</strong>@else {{$node->name}} @endif
@if(!$node->active) · موقوف @endif</div></td>
<td>@if($node->parent)<bdi>{{$node->parent}}</bdi> · {{$org->nodes[$node->parent]->name}}@else جذر الشجرة @endif</td><td>{{$node->level}}</td><td>@if($node->branch)<bdi>{{$node->branch}} · {{\App\CenterSystem::name($node->center)}}</bdi>
@else {{array_sum(array_map('count',$org->members[$no]??[]))}} بطاقة @endif</td>
<td><div class="cc-row">
@if($node->parent)<a href="?orgEdit={{$no}}#org-form">تعديل</a>@endif
@if(!$node->branch && $node->active && $org->next((string)$no)!=='')<a href="?under={{$no}}#org-form">＋ فرع</a>@endif
@if(!empty($org->members[$no]))<a href="{{$base}}/valuation_usd?org={{$no}}">تقرير USD</a>@endif
</div></td></tr>
@endforeach
</tbody></table></div>
<form id="org-form" action="{{$base}}/organization" method="post">@csrf
<input type="hidden" name="op" value="{{$editOrg?'edit':'add'}}"><input type="hidden" name="revision" value="{{$org->revision}}">
<h3>{{$editOrg?'تعديل · '.$editOrg->path:'إضافة مجموعة أو ربط بطاقة من '.$branch->name}}</h3>
<div class="cc-grid">
@if($editOrg)
<input type="hidden" name="parent" value="{{$parentOrg}}">
<input type="hidden" name="code" value="{{$editOrg->code}}">
@else
<label>المجموعة الأم<select name="parent" required onchange="this.form.elements.code.placeholder=this.selectedOptions[0].dataset.next">
@foreach($org->groups as $no=>$group)
@if($group->active && $org->next((string)$no)!=='')
<option data-next="{{$org->next((string)$no)}}" value="{{$no}}" @selected($parentOrg==$no)>{{$no}} · {{$group->path}}</option>
@endif
@endforeach</select></label>
<label>الرمز التلقائي أو المخصص<input name="code" dir="ltr" inputmode="numeric" pattern="1[0-9]{1,9}" placeholder="{{$org->next($parentOrg)}}"><small>اتركه فارغًا للترقيم التلقائي</small></label>
<label>نوع الفرع<select name="center"><option value="">مجموعة تجميعية دون ترحيل مباشر</option>
@foreach($freeCards as $cid=>$profile)<option value="{{$cid}}">{{\App\CenterSystem::name($cid)}} · {{$profile['name']}}</option>@endforeach
</select></label>
@endif
<label>الاسم في الهيكل<input name="name" value="{{$editOrg->name??''}}" required maxlength="90"></label>
@if($editOrg && !$editOrg->branch && !collect($org->nodes)->contains(fn($m)=>$m->parent===$editOrg->code))
<label>الحالة<select name="active"><option value="1">نشط</option><option value="0" @selected(!$editOrg->active)>موقوف</option></select></label>
@else
<input type="hidden" name="active" value="1">
@endif
</div><p>الرمز والبطاقة والمجموعة الأم ثابتة بعد الحفظ. أنشئ البطاقة أدناه أولًا إذا لم تظهر في الاختيارات.</p>
<div class="cc-row"><button>حفظ في الهيكل</button>@if($editOrg)<a href="?under=1#org-tree">إلغاء</a>@endif</div>
</form></details>

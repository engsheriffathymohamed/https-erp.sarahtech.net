@php
$fmt=fn($t)=>$t?date('Y-m-d H:i:s',$t):'—';
$sizeOf=fn($n)=>$n>=1048576?number_format($n/1048576,2).' MB':number_format($n/1024,1).' KB';
$activeSet=basename(\App\Branches::root());
$types=\App\BackupVault::TYPES;
@endphp
<style>
.vault{display:grid;gap:16px;min-width:0}.vault .panel{margin:0;min-width:0}.vault p{line-height:1.95;margin:.45em 0}
.vault .v-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,260px),1fr));gap:12px}
.vault .v-card{border:1px solid #dbe5ec;border-radius:14px;padding:16px;background:#f6fafa;display:grid;gap:6px;color:#164551}
.v-card bdi{font-size:1.06rem;font-weight:800;font-variant-numeric:tabular-nums;direction:ltr;text-align:right}
.vault form,.vault label{display:grid;gap:10px;min-width:0}.vault form{margin-top:12px}
.vault input:not([type=checkbox]),.vault select,.vault button{width:100%;min-width:0;max-width:100%;min-height:44px}
.vault summary{cursor:pointer;font-weight:700;line-height:2}.vault code{overflow-wrap:anywhere;direction:ltr;display:block;text-align:right;font-size:12px}
.vault .warn{border:1px solid #d99464;background:#fffcf7}.vault .danger-btn{background:#932f2e;color:white}
.vault .ack{display:flex;align-items:center;gap:8px}.vault .ack input{width:20px;height:20px}
.vault .v-list{display:grid;gap:10px;min-width:0}.vault .v-action{align-self:end}.vault .v-action button{margin-top:10px}
.vault #confirm-restore{scroll-margin-top:100px}.vault h3{margin:0}.vault small{line-height:1.8}
</style>
<div class="vault">
@if($review)<p class="error" role="alert">تعذّر التحقّق من بعض ملفات الأرشيف. لم تُدرج ضمن الملفات المتاحة.</p>@endif
@if($preview)
<section id="confirm-restore" class="panel warn">
<h2>تأكيد الاستعادة · {{$preview['label']}}</h2>
<p>ستعود البيانات في النطاق المحدد إلى <bdi dir="ltr">{{$fmt($preview['created'])}}</bdi> بتوقيت القاهرة. ستُستبدل التعديلات اللاحقة في هذا النطاق وتُغلق الجلسات. يحتفظ النظام بسجل الإدارة ويحفظ نسخة أمان قبل تفعيل الاستعادة.</p>
<code>{{$preview['id']}}</code>
<form method="post" action="{{$base}}/vault" autocomplete="off">@csrf
<input type="hidden" name="op" value="confirm"><input type="hidden" name="ticket" value="{{$preview['ticket']}}">
<label>اكتب «{{$preview['phrase']}}» خلال خمس دقائق<input required name="phrase" autocomplete="off"></label>
<label>كلمة مرور المالك الحالية<input required type="password" name="current_password" autocomplete="current-password"></label>
<label class="ack"><input type="checkbox" required name="accept" value="1">فهمت أثر الاستعادة وراجعت المنشأة والتاريخ</label>
<button class="danger-btn">تأكيد استبدال البيانات</button></form>
<form method="post" action="{{$base}}/vault">@csrf<input type="hidden" name="op" value="cancel"><button class="quiet">إلغاء المعاينة</button></form>
</section>
@endif
<section class="panel">
<div class="section-head"><h2>حماية بيانات المجموعة</h2><span class="count-chip">توقيت القاهرة</span></div>
<p>قاعدة الإدارة و{{count($choices)}} منشأة، بما فيها المنشآت غير النشطة. تعمل الجدولة حتى مع خروج جميع المستخدمين.</p>
<div class="v-grid">
<div class="v-card"><span>آخر نسخة مجدولة اجتازت الفحص</span><bdi>{{$fmt($schedule['created']??null)}}</bdi><small>{{isset($schedule['count'])?$schedule['count'].' قاعدة · '.$sizeOf($schedule['size']):'بانتظار أول نسخة'}}</small></div>
<div class="v-card"><span>الموعد التالي</span><bdi>{{$fmt($next)}}</bdi><small>عند الانشغال تُعاد المحاولة تلقائيًا</small></div>
<div class="v-card"><span>آخر اتصال بالمجدول</span><bdi>{{$fmt($schedule['checked']??null)}}</bdi><small>{{count($archives)}} ملفًا · <bdi>{{$sizeOf(array_sum(array_column($archives,'size')))}}</bdi></small></div>
</div>
<details><summary>مواعيد النسخ ومُدد الاحتفاظ</summary>
<p>تُحفظ نسخ الساعة ٨ صباحًا و٢ ظهرًا و٨ مساءً لمدة ٤٨ ساعة. تُحفظ نسخة ٢ فجرًا ٣٠ يومًا، ونسخة الجمعة ٣ أشهر، وأول الشهر سنة. تبقى نسخة أول يناير والنسخ اليدوية ونسخ الأمان دون حذف تلقائي.</p>
<p>عند تزامن المواعيد يُحفظ ملف واحد بالمدة الأطول. عند تأخر المجدول تسجّل النسخة وقت إنشائها الفعلي. تظل نسخ أول استخدام والإقفال وإعادة الضبط السابقة في مساراتها المستقلة.</p></details>
</section>
<div class="v-grid">
<section class="panel"><h2>نسخة فورية</h2><p>احفظ كل المنشآت الآن في ملف ZIP مشفّر. قد يتوقف الدخول لفترة قصيرة أثناء التجميع.</p>
<form method="post" action="{{$base}}/vault">@csrf<input type="hidden" name="op" value="create">
<label>كلمة مرور المالك<input type="password" name="current_password" autocomplete="current-password" required></label>
<button>إنشاء نسخة وفحصها</button></form></section>
<section class="panel"><h2>مفتاح فك التشفير</h2><p>المفتاح مشترك لجميع هذه النسخ. خزّنه في مكان آمن منفصل عن ملفات ZIP. لا توجد نسخة خارج الاستضافة تلقائيًا.</p>
@if($archives)
<form id="vault-key" method="post" action="{{$base}}/vault">@csrf<input type="hidden" name="op" value="key">
<label>كلمة مرور المالك<input type="password" name="current_password" autocomplete="current-password" required></label>
</form><div class="v-action"><button class="quiet" form="vault-key">تنزيل المفتاح منفصلًا</button></div>
<small>انقل المفتاح من مجلد التنزيلات إلى مكان مستقل. يلزم الاحتفاظ بتهيئة النظام الأصلية أيضًا في حال فقد الاستضافة بالكامل.</small>
@endif</section>
</div>
@if($archives)
<section class="panel"><div class="section-head"><h2>سجل النسخ المجمّعة</h2><span class="count-chip">ZIP · AES-256</span></div>
<div class="v-list">
@foreach($archives as $a)
@php($expiry=\App\BackupVault::expires($a['type'],$a['created']))
<details class="v-card" @if($loop->first) open @endif>
<summary><bdi dir="ltr">{{$fmt($a['created'])}}</bdi> · {{$types[$a['type']]}} · {{$a['count']}} قاعدة · <bdi>{{$sizeOf($a['size'])}}</bdi> {{$activeSet!==$a['root']?'· مجموعة سابقة':''}}</summary>
<p>{{$expiry?'تُحفظ حتى '.$fmt($expiry).' على الأقل':'محفوظة دون حذف تلقائي'}} · فُحصت عند الإنشاء</p>
<code>{{$a['id']}}<br>SHA-256 · {{$a['sha']}}</code>
<div class="v-grid">
<div><form id="file-{{$a['id']}}" method="post" action="{{$base}}/vault">@csrf<input type="hidden" name="op" value="download"><input type="hidden" name="archive" value="{{$a['id']}}">
<label>كلمة مرور المالك<input type="password" name="current_password" autocomplete="current-password" required></label>
</form><div class="v-action"><button form="file-{{$a['id']}}">تنزيل النسخة المشفّرة</button></div></div>
<form method="post" action="{{$base}}/vault">@csrf<input type="hidden" name="op" value="preview"><input type="hidden" name="archive" value="{{$a['id']}}">
<label>نطاق الاستعادة<select required name="scope"><option value="">حدّد النطاق</option>
@foreach($choices as $key=>$name)<option value="{{$key}}">{{$name}}</option>@endforeach
<option value="*">كل المنشآت والقاعدة المركزية</option></select></label>
<button class="quiet">فحص ومعاينة فقط</button></form>
</div>
</details>
@endforeach
</div>
<p>الاستعادة من ملفات الخادم الموثّقة فقط. يتطلب التفعيل توافق المنشآت والصلاحيات والمستخدمين والإقفالات. تستلزم استعادة منشأة منفردة تطابق التعريفات المركزية أيضًا.</p>
</section>
@endif
</div>
<section class="panel" aria-labelledby="account-title">
    <div class="section-head"><h2 id="account-title">بيانات الدخول</h2><span class="tag">جميع الفروع</span></div>
    <p>يمكنك تغيير الاسم وحده أو كلمة المرور وحدها أو كليهما. بعد الحفظ ستبقى مسجّلًا على هذا الجهاز فقط.</p>
    <form class="stack" action="{{$base}}/owner" method="post">
        @csrf
        <input type="hidden" name="operation" value="update">
        <div class="row">
            <label>اسم المستخدم
                <input name="login" value="{{is_string(old('login')) ? old('login') : $user->login}}" autocomplete="username" dir="auto" maxlength="60" required>
            </label>
            <label>كلمة المرور الحالية
                <input type="password" name="current_password" autocomplete="current-password" maxlength="72" required>
            </label>
        </div>
        <div>
            <h2>تغيير كلمة المرور</h2>
            <p id="password-note">اترك الحقلين فارغين للاحتفاظ بكلمة المرور الحالية.</p>
            <div class="row">
                <label>كلمة المرور الجديدة
                    <input type="password" name="password" autocomplete="new-password" minlength="10" maxlength="72" placeholder="١٠ أحرف على الأقل" aria-describedby="password-note">
                </label>
                <label>تأكيد كلمة المرور الجديدة
                    <input type="password" name="password_confirmation" autocomplete="new-password" minlength="10" maxlength="72">
                </label>
            </div>
        </div>
        <div class="row">
            <button type="submit">حفظ التغييرات</button>
        </div>
    </form>
</section>
<section class="panel" aria-labelledby="devices-title">
    <h2 id="devices-title">الأجهزة الأخرى</h2>
    <p>يمكنك إنهاء جلسات المالك الأخرى مع الاحتفاظ باسم المستخدم وكلمة المرور.</p>
    <form action="{{$base}}/owner" method="post">
        @csrf
        <input type="hidden" name="operation" value="revoke">
        <input type="hidden" name="login" value="{{$user->login}}">
        <div class="row">
            <label>كلمة المرور الحالية<input type="password" name="current_password" autocomplete="current-password" required maxlength="72"></label>
            <button type="submit" class="quiet">تسجيل الخروج من الأجهزة الأخرى</button>
        </div>
    </form>
</section>
<section class="panel" aria-labelledby="changes-title">
    <h2 id="changes-title">آخر التغييرات على الحساب</h2>
    @forelse($changes as $change)
        <div class="row"><span>{{$change->details}}</span><bdi>{{\Illuminate\Support\Carbon::parse($change->created_at,'UTC')->setTimezone('Africa/Cairo')->format('Y-m-d H:i')}}</bdi></div>
    @empty
        <p>لم تُسجّل تغييرات على الحساب بعد.</p>
    @endforelse
    @if($changes->isNotEmpty())<small>الأوقات بتوقيت القاهرة</small>@endif
</section>

<style>
#factory-reset{border:1px solid #edc8cc;border-inline-start:5px solid #a31d38;scroll-margin-top:96px}
#factory-reset h2{color:#8b1631}
#factory-reset p{line-height:1.9;max-width:76ch}
#factory-reset .reset-fields{display:flex;flex-wrap:wrap;align-items:end;gap:14px;margin-top:16px}
#factory-reset label{flex:1 1 240px;min-width:0;max-width:380px}
#factory-reset input{width:100%;min-width:0}
#factory-reset button{white-space:normal;min-height:46px;max-width:100%;background:#a31d38;color:#fff;border-color:#a31d38}
#factory-reset button:hover{background:#81132b}
#factory-reset .reset-alert{font-weight:700;color:#8b1631}
@media(max-width:600px){#factory-reset label,#factory-reset button{width:100%;max-width:100%}}
@media print{#factory-reset{display:none!important}}
</style>
<section class="panel" id="factory-reset" aria-labelledby="factory-title">
<h2 id="factory-title">استعادة ضبط المصنع لجميع المنشآت</h2>
<p id="factory-warning"><strong>يشمل هذا الإجراء حساب المالك وجميع المستخدمين.</strong> ستنتهي الجلسات وتبدأ الفروع الافتراضية الـ١٩ بدفاتر فارغة، دون الحركات أو الأرصدة أو المراكز أو الإعدادات المخصّصة.</p>
<p id="factory-backup">يحفظ النظام نسخة مشفّرة ويتحقق منها قبل التبديل. تبقى النسخ والدفاتر السابقة محفوظة خارج التشغيل. بعد الضبط ستظهر شاشة إنشاء مالك جديد.</p>
<p class="reset-alert">يبدأ التنفيذ عند الضغط على الزر دون تأكيد إضافي.</p>
@error('reset')<p role="alert" class="reset-alert">{{$message}}</p>@enderror
<form method="post" class="reset-fields" action="{{$base}}/factory-reset" autocomplete="off">
@csrf
<label for="factory-pass">كلمة مرور المالك الحالية
<input id="factory-pass" type="password" name="current_password" autocomplete="off" required maxlength="72" aria-describedby="factory-warning factory-backup"></label>
<button type="submit">استعادة ضبط المصنع</button>
</form>
</section>
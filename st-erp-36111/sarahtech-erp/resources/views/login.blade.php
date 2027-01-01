@include('head')
<body class="login"><main>
<section class="signin">
@include('brand')
@if(isset($blocked))
<h1>لا يوجد فرع متاح لحسابك</h1><p>اطلب من مدير النظام إسناد فرع إلى حسابك.</p>
<form action="{{url('/logout')}}" method="post">@csrf<button>خروج</button></form>
@else
<h1>{{$setup?'إعداد حساب المالك':'تسجيل الدخول'}}</h1>
<p>{{!empty($trustedSetup)?'اختر اسم المالك الجديد وكلمة مروره. بعد انتهاء المهلة ستحتاج إلى رمز التفعيل الخاص.':($setup?'أدخل رمز التفعيل لإنشاء حساب المالك وتهيئة ١٩ فرعًا ببيانات فارغة.':'استخدم حسابك للانتقال إلى الفروع المتاحة لك.')}}</p>
@include('messages')
<form method="post" action="{{url('/login')}}" class="stack">@csrf
@if($setup&&empty($trustedSetup))<label>رمز التفعيل الخاص<input type="password" name="activation" required dir="ltr" autocomplete="off" maxlength="40"></label>@endif<label>اسم المستخدم<input required name="login" autocomplete="username" maxlength="60" value="{{old('login')}}"></label>
<label>كلمة المرور<span class="pass"><input required type="password" name="password" maxlength="72" autocomplete="{{$setup?'new-password':'current-password'}}" @if($setup) minlength="10" placeholder="١٠ أحرف على الأقل" @endif><button class="reveal" type="button" aria-pressed="false">عرض</button></span></label>
@if($setup)<input type="hidden" name="setup" value="1"><label>تأكيد كلمة المرور<input required type="password" name="password_confirmation" autocomplete="new-password" minlength="10" maxlength="72"></label>@endif
<button>{{$setup?'تفعيل النظام وإنشاء الحساب':'دخول'}} ←</button>
</form>@endif
<footer>نظام إدارة الفروع الموحد</footer>
</section>
<section class="cover"><svg class="architecture" viewBox="0 0 460 275" aria-hidden="true" dir="ltr">
<defs><linearGradient id="facade" x2="0" y2="1"><stop stop-color="#72dec3"/><stop offset="1" stop-color="#167568"/></linearGradient><linearGradient id="shadow" x2="1" y2="1"><stop stop-color="#206a71"/><stop offset="1" stop-color="#0e3846"/></linearGradient><pattern id="windows" width="12" height="11" patternUnits="userSpaceOnUse" patternTransform="skewY(-26.565)"><path d="M4 3v6" fill="none" stroke="#123a45" stroke-width="4"/></pattern></defs>
<g fill="none" stroke="#8acac3" stroke-width=".8" opacity=".35">
<path d="M-230 266l440-220m460 220L460 46"/><path d="M-192 266l440-220m384 220L422 46"/><path d="M-154 266l440-220m308 220L384 46"/><path d="M-116 266l440-220m232 220L346 46"/><path d="M-78 266l440-220m156 220L308 46"/><path d="M-40 266l440-220m80 220L270 46"/><path d="M-2 266l440-220m4 220L232 46"/><path d="M36 266l440-220m-72 220L194 46"/><path d="M74 266l440-220m-148 220L156 46"/><path d="M112 266l440-220m-224 220L118 46"/><path d="M150 266l440-220m-300 220L80 46"/><path d="M188 266l440-220m-376 220L42 46"/><path d="M226 266l440-220m-452 220L4 46"/>
</g>
<path d="M34 180 216 89l207 103-173 86z" fill="#0d303b" stroke="#52a59b" stroke-width="1"/>
<g transform="translate(96 175)"><path fill="url(#shadow)" d="M0 0l-38 -19v-39l38 19z"/><path fill="url(#facade)" d="M0 0l38 -19v-39l-38 19z"/><path fill="url(#windows)" d="M4 -6l30 -15v-28l-30 15z"/><path fill="#acead7" d="M0 -39l38 -19-38 -19-38 19z"/><path fill="none" stroke="#ecfffc" opacity=".7" d="M-38 -58l38 19V0"/></g><g transform="translate(176 174)"><path fill="url(#shadow)" d="M0 0l-57 -28.5v-113l57 28.5z"/><path fill="url(#facade)" d="M0 0l57 -28.5v-113l-57 28.5z"/><path fill="url(#windows)" d="M4 -6l49 -24.5v-102l-49 24.5z"/><path fill="#acead7" d="M0 -113l57 -28.5-57 -28.5-57 28.5z"/><path fill="none" stroke="#ecfffc" opacity=".7" d="M-57 -141.5l57 28.5V0"/></g><g transform="translate(270 167)"><path fill="url(#shadow)" d="M0 0l-45 -22.5v-65l45 22.5z"/><path fill="url(#facade)" d="M0 0l45 -22.5v-65l-45 22.5z"/><path fill="url(#windows)" d="M4 -6l37 -18.5v-54l-37 18.5z"/><path fill="#acead7" d="M0 -65l45 -22.5-45 -22.5-45 22.5z"/><path fill="none" stroke="#ecfffc" opacity=".7" d="M-45 -87.5l45 22.5V0"/></g><g transform="translate(218 216)"><path fill="url(#shadow)" d="M0 0l-48 -24v-85l48 24z"/><path fill="#e4b866" d="M0 0l48 -24v-85l-48 24z"/><path fill="url(#windows)" d="M4 -6l40 -20v-74l-40 20z"/><path fill="#ffe1a4" d="M0 -85l48 -24-48 -24-48 24z"/><path fill="none" stroke="#ecfffc" opacity=".7" d="M-48 -109l48 24V0"/></g><g transform="translate(342 200)"><path fill="url(#shadow)" d="M0 0l-36 -18v-45l36 18z"/><path fill="url(#facade)" d="M0 0l36 -18v-45l-36 18z"/><path fill="url(#windows)" d="M4 -6l28 -14v-34l-28 14z"/><path fill="#acead7" d="M0 -45l36 -18-36 -18-36 18z"/><path fill="none" stroke="#ecfffc" opacity=".7" d="M-36 -63l36 18V0"/></g><g transform="translate(145 215)"><path fill="url(#shadow)" d="M0 0l-31 -15.5v-26l31 15.5z"/><path fill="url(#facade)" d="M0 0l31 -15.5v-26l-31 15.5z"/><path fill="url(#windows)" d="M4 -6l23 -11.5v-15l-23 11.5z"/><path fill="#acead7" d="M0 -26l31 -15.5-31 -15.5-31 15.5z"/><path fill="none" stroke="#ecfffc" opacity=".7" d="M-31 -41.5l31 15.5V0"/></g>
<path d="M38 139l53-48 45 8 69-55 72 16 108-41" stroke="#e9bf72" stroke-width="2.4" fill="none" stroke-linecap="round"/>
<g fill="#ffe0a4"><circle cx="38" cy="139" r="4"/><circle cx="91" cy="91" r="4"/><circle cx="136" cy="99" r="4"/><circle cx="205" cy="44" r="4"/><circle cx="277" cy="60" r="4"/><circle cx="385" cy="19" r="4"/></g></svg><h2>سارة تك</h2><p>الحسابات والمبيعات وإدارة الفروع</p><span dir="ltr">SARAH TECH &nbsp; / &nbsp; ERP</span></section>
</main></body></html>
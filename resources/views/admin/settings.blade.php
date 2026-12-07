@extends('layouts.admin')
@section('title', 'إعدادات العيادة')

@section('content')
<form method="POST" action="{{ route('admin.settings.update') }}" class="max-w-3xl space-y-4">
    @csrf @method('PUT')

    <div class="card space-y-4">
        <h2 class="flex items-center gap-2 text-base font-extrabold text-slate-900"><x-icon name="building" class="h-5 w-5 text-brand-600" /> بيانات العيادة (بتظهر في الموقع)</h2>
        <div class="grid gap-4 sm:grid-cols-2">
            <div><label class="label" for="f-clinic-name">اسم العيادة</label><input id="f-clinic-name" name="clinic_name" class="input" value="{{ old('clinic_name', $s('clinic_name')) }}">@error('clinic_name')<p class="err">{{ $message }}</p>@enderror</div>
            <div><label class="label" for="f-currency">العملة</label><input id="f-currency" name="currency" class="input" value="{{ old('currency', $s('currency', 'جنيه')) }}" required>@error('currency')<p class="err">{{ $message }}</p>@enderror</div>

        </div>

        <div>
        <label class="label" for="reminder_template">قالب رسالة التذكير على واتساب</label>
        <textarea id="reminder_template" name="reminder_template" rows="2" class="input" placeholder="أهلًا {اسم}، تفكير بميعادك يوم {يوم} الساعة {ساعة} مع {دكتور}. كود الحجز: {كود}">{{ old('reminder_template', \App\Models\Setting::get('reminder_template')) }}</textarea>
        <p class="mt-1 text-xs text-slate-500">البدائل المتاحة: {اسم} {دكتور} {يوم} {ساعة} {كود} — بيستخدموا تلقائيًا في زرار "تذكير" في الحجوزات. لو فاضي بتستخدم الرسالة الافتراضية.</p>
        @error('reminder_template')<p class="err">{{ $message }}</p>@enderror
        </div>

        <div><label class="label" for="f-clinic-tagline">جملة تعريفية قصيرة</label><input id="f-clinic-tagline" name="clinic_tagline" class="input" value="{{ old('clinic_tagline', $s('clinic_tagline')) }}">@error('clinic_tagline')<p class="err">{{ $message }}</p>@enderror</div>
        <div class="grid gap-4 sm:grid-cols-2">
            <div><label class="label" for="f-clinic-phone">تليفون العيادة</label><input id="f-clinic-phone" name="clinic_phone" class="input" dir="ltr" value="{{ old('clinic_phone', $s('clinic_phone')) }}">@error('clinic_phone')<p class="err">{{ $message }}</p>@enderror</div>
            <div><label class="label" for="f-clinic-whatsapp">رقم واتساب (بكود الدولة بدون +)</label><input id="f-clinic-whatsapp" name="clinic_whatsapp" class="input" dir="ltr" placeholder="2010xxxxxxxx" value="{{ old('clinic_whatsapp', $s('clinic_whatsapp')) }}">@error('clinic_whatsapp')<p class="err">{{ $message }}</p>@enderror</div>
        </div>
        <div><label class="label" for="f-clinic-address">العنوان</label><input id="f-clinic-address" name="clinic_address" class="input" value="{{ old('clinic_address', $s('clinic_address')) }}">@error('clinic_address')<p class="err">{{ $message }}</p>@enderror</div>
        <div><label class="label" for="f-clinic-hours-text">مواعيد العمل (نص يظهر في الموقع)</label><input id="f-clinic-hours-text" name="clinic_hours_text" class="input" value="{{ old('clinic_hours_text', $s('clinic_hours_text')) }}">@error('clinic_hours_text')<p class="err">{{ $message }}</p>@enderror</div>
    </div>

    <div class="card space-y-4">
        <h2 class="flex items-center gap-2 text-base font-extrabold text-slate-900"><x-icon name="clock" class="h-5 w-5 text-brand-600" /> قواعد الحجز</h2>
        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label class="label" for="f-cancel-hours-before">الإلغاء متاح قبل الميعاد بـ (ساعة)</label>
                <input type="number" min="0" max="240" id="f-cancel-hours-before" name="cancel_hours_before" class="input" value="{{ old('cancel_hours_before', $s('cancel_hours_before', 2)) }}" required>
                <p class="mt-1 text-xs text-slate-500">صفر يعني الإلغاء متاح لآخر لحظة.</p>
                @error('cancel_hours_before')<p class="err">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="label" for="f-reschedule-hours-before">تغيير الميعاد متاح قبل الموعد بـ (ساعة)</label>
                <input type="number" min="0" max="240" id="f-reschedule-hours-before" name="reschedule_hours_before" class="input" value="{{ old('reschedule_hours_before', $s('reschedule_hours_before', 12)) }}" required>
                @error('reschedule_hours_before')<p class="err">{{ $message }}</p>@enderror
            </div>
        </div>
        <div>
            <label class="label">أيام الأسبوع المغلقة (العيادة كلها)</label>
            <div class="flex flex-wrap gap-1.5">
                @foreach (\App\Models\WorkingHour::DAYS as $wd => $label)
                    <label><input type="checkbox" name="closed_weekdays[]" value="{{ $wd }}" class="peer peer-toggle" @checked(in_array($wd, \App\Models\Setting::closedWeekdays()))><span class="day-chip">{{ $label }}</span></label>
                @endforeach
            </div>
            <p class="mt-1 text-xs text-slate-500">اليوم المغلق مش بيتختار في صفحة الحجز خالص (مثلاً الجمعة). اليوم الاستثنائي للدكتور بيقدر يفتح يوم مغلق.</p>
        </div>
        <div data-holidays>
            <label class="label">أجازات العيادة الرسمية</label>
            <div class="flex items-center gap-2">
                <input type="date" aria-label="يوم الأجازة" class="input !w-auto" data-holidays-date min="{{ today()->toDateString() }}">
                <button type="button" class="btn btn-secondary btn-sm" data-holidays-add><x-icon name="plus" class="h-4 w-4" /> إضافة اليوم</button>
            </div>
            <div class="mt-2 flex min-h-[2.5rem] flex-wrap items-center gap-1.5 rounded-xl border border-slate-200 p-2" data-holidays-list></div>
            <textarea name="holidays" class="hidden">{{ old('holidays', $s('holidays')) }}</textarea>
            <p class="mt-1 text-xs text-slate-500">في الأيام دي مش هيظهر أي ميعاد للحجز لأي دكتور.</p>
            @error('holidays')<p class="err">{{ $message }}</p>@enderror
        </div>
    </div>

    {{-- v53: قواعد إعادة الكشف --}}
    <div class="card max-w-3xl space-y-4" id="reexam">
        <h2 class="flex items-center gap-2 text-base font-extrabold text-slate-900"><x-icon name="repeat" class="h-5 w-5 text-brand-600" /> إعادة الكشف</h2>
        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label class="label" for="f-reexam-days">صلاحية إعادة الكشف (يوم)</label>
                <input type="number" min="0" max="365" id="f-reexam-days" name="reexam_validity_days" class="input" value="{{ old('reexam_validity_days', $s('reexam_validity_days', 14)) }}" required>
                <p class="mt-1 text-xs text-slate-500">بعد كده لازم كشف جديد. صفر = إعادة الكشف مقفولة.</p>
                @error('reexam_validity_days')<p class="err">{{ $message }}</p>@enderror
            </div>
            <div class="space-y-2 pt-6">
                <label class="flex items-center gap-2 text-sm font-semibold"><input type="checkbox" name="reexam_enabled" value="1" class="h-5 w-5 accent-brand-600" @checked(old('reexam_enabled', $s('reexam_enabled', '1') === '1'))> إعادة الكشف متاحة</label>
                <label class="flex items-center gap-2 text-sm font-semibold"><input type="checkbox" name="reexam_link_previous_doctor" value="1" class="h-5 w-5 accent-brand-600" @checked(old('reexam_link_previous_doctor', $s('reexam_link_previous_doctor', '1') === '1'))> الإعادة تروح لنفس الدكتور</label>
                <label class="flex items-center gap-2 text-sm font-semibold"><input type="checkbox" name="reexam_require_completed" value="1" class="h-5 w-5 accent-brand-600" @checked(old('reexam_require_completed', $s('reexam_require_completed', '1') === '1'))> لازم الكشف السابق يكون «تم الكشف»</label>
            </div>
        </div>
        <p class="text-xs leading-6 text-slate-500">الإعادة بتتربط بالحجز السابق بكوده، وبنتأكد إنه بتاع نفس المريض (بالحساب أو بنفس الموبايل) وإنه في مدة الصلاحية.</p>
    </div>

    @if (auth('staff')->user()->isOwner())
    <div class="card max-w-3xl space-y-4" id="retention">
        <input type="hidden" name="retention_form" value="1">
        <h2 class="flex items-center gap-2 text-base font-extrabold text-slate-900"><x-icon name="database" class="h-5 w-5 text-rose-600" /> الاحتفاظ بالبيانات</h2>
        <div class="rounded-xl bg-rose-50 p-3 text-sm font-bold leading-7 text-rose-800 ring-1 ring-rose-200" role="alert">تحذير: الحذف نهائي ولا يمكن التراجع عنه. الأرشفة بتخفي البيانات من القوائم من غير ما تمسحها. السياسة مقفولة افتراضيًا ومفيش حاجة بتتمسح لحد ما تفعّلها بنفسك.</div>
        <label class="flex cursor-pointer items-center gap-3">
            <input type="checkbox" name="retention_enabled" value="1" class="peer peer-toggle" @checked(\App\Support\Retention::enabled())>
            <span class="switch-track"></span>
            <span class="text-sm font-bold">تفعيل التنفيذ اليومي التلقائي (3:30 ص)</span>
        </label>
        <div class="space-y-3">
            @foreach (\App\Support\Retention::TYPES as $t => [$defDays, $defMode, $canArchive, $label])
                <div class="grid items-end gap-2 rounded-xl border border-slate-200 p-3 sm:grid-cols-[1fr_8rem_11rem]">
                    <div class="text-sm font-bold">{{ $label }}</div>
                    <div><label class="mb-1 block text-xs text-slate-500" for="ret_{{ $t }}_d">بعد كام يوم</label><input id="ret_{{ $t }}_d" type="number" min="30" max="3650" name="retention_{{ $t }}_days" class="input" value="{{ old('retention_'.$t.'_days', \App\Support\Retention::days($t)) }}"></div>
                    <div>
                        @if ($canArchive)
                            <label class="mb-1 block text-xs text-slate-500" for="ret_{{ $t }}_m">الإجراء</label>
                            <select id="ret_{{ $t }}_m" name="retention_{{ $t }}_mode" class="input">
                                <option value="archive" @selected(old('retention_'.$t.'_mode', \App\Support\Retention::mode($t)) === 'archive')>أرشفة فقط</option>
                                <option value="delete" @selected(old('retention_'.$t.'_mode', \App\Support\Retention::mode($t)) === 'delete')>حذف نهائي</option>
                            </select>
                        @else
                            <span class="text-xs font-bold text-rose-700">مسح نهائي</span>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
        <div><label class="mb-1.5 block text-sm font-bold text-slate-700" for="retention_confirm">كلمة التأكيد (اكتب: حذف) لازمة عند التفعيل أو اختيار الحذف النهائي</label><input id="retention_confirm" name="retention_confirm" class="input" autocomplete="off" value="">@error('retention_confirm')<p class="err">{{ $message }}</p>@enderror</div>
        <p class="text-xs leading-6 text-slate-500">حدود الأمان: أقصى 500 صف لكل نوع في اليوم، بياخد نسخة احتياطية قبل أي حذف نهائي، الحجوزات الجاية أو اللي لسه مفتوحة ما بتتلمسش، والروشتات ما بتتلمسش طول ما وحدة الروشتات مش في وضع «شغّال». تقدر تجرّب من غير تنفيذ بأمر: <span dir="ltr">php artisan clinic:retention --dry-run</span></p>
    </div>
    @endif

    @if (auth('staff')->user()->isOwner())
    <div class="card max-w-3xl space-y-4">
        <h2 class="flex items-center gap-2 text-base font-extrabold text-slate-900"><x-icon name="calendar" class="h-5 w-5 text-rose-600" /> إجازات الأطباء</h2>
        <label class="flex cursor-pointer items-center gap-3">
            <input type="checkbox" name="vacation_self_enabled" value="1" class="peer peer-toggle" @checked($s('vacation_self_enabled', '1') === '1')>
            <span class="switch-track"></span>
            <span class="text-sm font-bold">الدكتور يقدر يضيف إجازته بنفسه</span>
        </label>
        <div class="grid gap-3 sm:grid-cols-2">
            <div><label class="mb-1.5 block text-sm font-bold text-slate-700">أقصى عدد أيام في الطلب الواحد</label><input type="number" name="vacation_max_days" min="1" max="30" class="input" value="{{ old('vacation_max_days', $s('vacation_max_days', '3')) }}">@error('vacation_max_days')<p class="err">{{ $message }}</p>@enderror</div>
            <div><label class="mb-1.5 block text-sm font-bold text-slate-700">أقصى أيام في الشهر (0 = من غير حد)</label><input type="number" name="vacation_monthly_cap" min="0" max="31" class="input" value="{{ old('vacation_monthly_cap', $s('vacation_monthly_cap', '0')) }}">@error('vacation_monthly_cap')<p class="err">{{ $message }}</p>@enderror</div>
        </div>
        <div><label class="mb-1.5 block text-sm font-bold text-slate-700">منع تضارب الإجازات بين الأطباء</label>
            <select name="vacation_overlap_scope" class="input">
                @foreach (['same_specialty' => 'نفس التخصص بس (الموصى بيه)', 'all' => 'كل الأطباء', 'off' => 'من غير منع'] as $k => $label)<option value="{{ $k }}" @selected(old('vacation_overlap_scope', $s('vacation_overlap_scope', 'same_specialty')) === $k)>{{ $label }}</option>@endforeach
            </select></div>
        <p class="text-xs text-slate-500">القيود دي على الدكتور بس. المالك والمدير يضيفوا ويعدّلوا أي إجازة من غير قيود. الإجازة بتمنع الحجوزات الجديدة بس ومبتلغيش حجز موجود.</p>
        <hr class="border-slate-200 dark:border-navy-700">
        <label class="flex cursor-pointer items-center gap-3">
            <input type="checkbox" name="doctors_edit_hours" value="1" class="peer peer-toggle" @checked($s('doctors_edit_hours', '1') === '1')>
            <span class="switch-track"></span>
            <span class="text-sm font-bold">الأطباء يعدّلوا ساعات عملهم بنفسهم</span>
        </label>
        <p class="text-xs text-slate-500">لما يتقفل، قسم ساعات العمل بيختفي خالص من صفحة جدول الدكتور، وأي محاولة تعديل من الدكتور بترجع مرفوضة.</p>
        <hr class="border-slate-200 dark:border-navy-700">
        <label class="flex cursor-pointer items-center gap-3">
            <input type="checkbox" name="schedule_lock_all" value="1" class="peer peer-toggle" @checked($s('schedule_lock_all', '0') === '1')>
            <span class="switch-track"></span>
            <span class="text-sm font-bold">قفل جدول كل الأطباء</span>
        </label>
        <hr class="border-slate-200 dark:border-navy-700">
        <div>
            <label class="mb-1.5 block text-sm font-bold text-slate-700 dark:text-slate-300">نسبة العيادة من قيمة الكشف (%)</label>
            <div class="flex items-center gap-3">
                <input type="number" name="clinic_share_percent" min="0" max="100" step="1" class="input !w-24 text-center" value="{{ old('clinic_share_percent', $s('clinic_share_percent', '30')) }}" data-percent-number>
                <input type="range" min="0" max="100" step="1" class="flex-1 accent-brand-600" value="{{ old('clinic_share_percent', $s('clinic_share_percent', '30')) }}" data-percent-range aria-label="نسبة العيادة">
                <span class="text-sm font-black text-brand-700"><span data-percent-out>{{ old('clinic_share_percent', $s('clinic_share_percent', '30')) }}</span>%</span>
            </div>
            @error('clinic_share_percent')<p class="err">{{ $message }}</p>@enderror
            <p class="mt-1 text-xs text-slate-500">الافتراضي 30% للعيادة و70% للدكتور. تقدر تغيّرها لكل دكتور لوحده من صفحة تعديل الدكتور. بتتحسب في التقارير على الحجوزات «تم الكشف» بس.</p>
        </div>
        <div>
            <label class="mb-1.5 block text-sm font-bold text-slate-700 dark:text-slate-300">صيغة الوقت في الموقع</label>
            @php $tf = old('time_format', $s('time_format', '12')); @endphp
            <select name="time_format" class="input !w-56">
                <option value="12" @selected($tf === '12')>12 ساعة (2:30 م)</option>
                <option value="24" @selected($tf === '24')>24 ساعة (14:30)</option>
            </select>
            @error('time_format')<p class="err">{{ $message }}</p>@enderror
            <p class="mt-1 text-xs text-slate-500">بيتطبّق على كل الموقع: الحجز والمواعيد والتقويم والتقارير والإشعارات. الافتراضي 12 ساعة.</p>
        </div>
        <p class="text-xs text-slate-500">لما يكون مقفول، الدكتور مبيشوفش أزرار تعديل ساعاته أو إجازاته، والإدارة هي اللي بتعدّل جدول كل دكتور من صفحة جدوله. تقدر كمان تقفل دكتور واحد بس من زرار القفل في صفحة جدوله.</p>
    </div>
    @endif

    @if (auth('staff')->user()->isOwner())
    <div class="card max-w-3xl">
        <h2 class="mb-3 flex items-center gap-2 text-base font-extrabold text-slate-900"><x-icon name="shield" class="h-5 w-5 text-brand-600" /> الخصوصية والصلاحيات</h2>
        <label class="flex cursor-pointer items-center gap-3">
            <input type="checkbox" name="owner_can_view_prescriptions" value="1" class="peer peer-toggle" @checked($s('owner_can_view_prescriptions', '0') === '1')>
            <span class="switch-track"></span>
            <span class="text-sm font-bold">صاحب العيادة يقدر يشوف محتوى الروشتات (عرض فقط)</span>
        </label>
        <p class="mt-1.5 text-xs text-slate-500">الافتراضي مقفول: الروشتة بيانات صحية حساسة، ميكتبها ويشوفها الدكتور المعالج بس (والمريض نفسه).</p>
        <label class="mt-4 flex cursor-pointer items-center gap-3 border-t border-slate-100 pt-4 dark:border-navy-700">
            <input type="checkbox" name="receptionist_can_view_prescriptions" value="1" class="peer peer-toggle" @checked($s('receptionist_can_view_prescriptions', '0') === '1')>
            <span class="switch-track"></span>
            <span class="text-sm font-bold">الاستقبال يقدر يشوف الروشتة</span>
        </label>
        <p class="mt-1.5 text-xs text-slate-500">الافتراضي مقفول. لو اتفعّل، الاستقبال بيفتح الروشتة من «... المزيد» ← «الروشتة» بنفس الشكل اللي المريض بيشوفه. صاحب العيادة بيشوفها دايمًا مهما كان الاختيار ده.</p>
    </div>
    @endif

    <div class="card max-w-3xl space-y-4">
        <h2 class="flex items-center gap-2 text-base font-extrabold text-slate-900"><x-icon name="bell" class="h-5 w-5 text-brand-600" /> الرسائل والتذكيرات (OTP)</h2>
        @php
            $otpDriver = app(\App\Contracts\MessageProvider::class)->driver();
            $otpChannel = \App\Support\Otp::channel();
            $noProvider = $otpChannel === null;
        @endphp
        {{-- v33: الإيميل مش متظبط — سطر هادي هنا بس، مفيش بانر أحمر في أي صفحة (طلب عمر 3:42 م) --}}
        @if (! \App\Services\Messaging\EmailChannel::available())
            <p class="flex items-center gap-2 rounded-lg bg-slate-50 px-3 py-2 text-xs font-semibold text-slate-500 ring-1 ring-slate-200 dark:bg-white/5 dark:text-slate-400 dark:ring-white/10" data-mail-note>
                <x-icon name="info" class="h-4 w-4 shrink-0" />
                <span>الإيميل مش متظبط (الدرايفر: {{ config('mail.default') }}) — تأكيدات الحجز وروابط استعادة كلمة السر مش بتوصل. ظبّط <code class="font-mono">MAIL_*</code> في <code class="font-mono">.env</code>.</span>
            </p>
        @endif
        {{-- لو مفيش مزوّد حقيقي الخيار بيتقفل (والقيمة المخزّنة بتتحفظ زي ما هي) --}}
        @if ($noProvider)
            <input type="hidden" name="booking_otp_enabled" value="{{ $s('booking_otp_enabled', '0') === '1' ? '1' : '0' }}">
        @endif
        <label class="flex items-center gap-3 {{ $noProvider ? 'cursor-not-allowed opacity-60' : 'cursor-pointer' }}">
            <input type="checkbox" {!! $noProvider ? '' : 'name="booking_otp_enabled" value="1"' !!} class="peer peer-toggle" @checked($s('booking_otp_enabled', '0') === '1') @disabled($noProvider)>
            <span class="switch-track"></span>
            <span class="text-sm font-bold">تأكيد موبايل الزائر بكود (OTP) قبل إتمام الحجز</span>
        </label>
        @if ($noProvider)
            <div id="otp-no-provider" class="rounded-xl border border-amber-300 bg-amber-50 p-3 text-xs leading-6 text-amber-800 dark:border-amber-500/40 dark:bg-amber-500/10 dark:text-amber-300">
                <b>الخيار مقفول:</b> مفيش مزوّد رسائل حقيقي متوصل (الدرايفر الحالي: log). الكود هيتسجّل في ملف اللوج بس ومش هيوصل لأي مريض، فالحجز هيقف عند خطوة الكود. اظبط إعدادات الإيميل <code>MAIL_*</code> في .env (أي SMTP مجاني) وبعدها الخيار هيتفتح.
            </div>
        @else
            <p class="text-xs text-slate-500">قناة الكود الحالية: {{ $otpChannel === 'email' ? 'الإيميل (SMTP)، الإيميل هيبقى إجباري في فورم الحجز' : 'مزوّد الرسائل ('.$otpDriver.')' }}.</p>
        @endif
        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label class="label" for="f-reminder-hours-before">التذكير التلقائي قبل الميعاد بـ (ساعة)</label>
                <input type="number" min="1" max="168" id="f-reminder-hours-before" name="reminder_hours_before" class="input" value="{{ old('reminder_hours_before', $s('reminder_hours_before', 24)) }}" required>
                <p class="mt-1 text-xs text-slate-500">بيشتغل بالـ scheduler (شوف README قسم التذكيرات) وبنفس قالب التذكير فوق، وبرضه عن طريق مزوّد الرسائل الحالي.</p>
                @error('reminder_hours_before')<p class="err">{{ $message }}</p>@enderror
            </div>
        </div>
    </div>

    <div class="card max-w-3xl space-y-4">
        <h2 class="flex items-center gap-2 text-base font-extrabold text-slate-900"><x-icon name="database" class="h-5 w-5 text-brand-600" /> النسخ الاحتياطي التلقائي</h2>
        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label class="label" for="f-backup-retention-days">الاحتفاظ بالنسخ لمدة (يوم)</label>
                <input type="number" min="1" max="365" id="f-backup-retention-days" name="backup_retention_days" class="input" value="{{ old('backup_retention_days', $s('backup_retention_days', 14)) }}" required>
                <p class="mt-1 text-xs text-slate-500">النسخة اليومية (3:00 ص) بتمسح الأقدم من المدة دي مع الاحتفاظ بآخر 3 نسخ على الأقل.</p>
                @error('backup_retention_days')<p class="err">{{ $message }}</p>@enderror
            </div>
        </div>
        <label class="flex cursor-pointer items-center gap-3">
            <input type="checkbox" name="backup_include_uploads" value="1" class="peer peer-toggle" @checked($s('backup_include_uploads', '0') === '1')>
            <span class="switch-track"></span>
            <span class="text-sm font-bold">النسخة المجدولة تضمّن الملفات المرفوعة (zip)</span>
        </label>
    </div>

    <div class="card max-w-3xl space-y-3">
        <h2 class="flex items-center gap-2 text-base font-extrabold text-slate-900"><x-icon name="shield" class="h-5 w-5 text-brand-600" /> سياسة الخصوصية والشروط</h2>
        <div>
            <label class="label" for="privacy_policy">نص الصفحة (يظهر في /privacy وعلى الزائر/المريض الموافقة عليه)</label>
            <textarea id="privacy_policy" name="privacy_policy" rows="6" class="input" placeholder="اكتب سياسة الخصوصية هنا...">{{ old('privacy_policy', $s('privacy_policy')) }}</textarea>
            <p class="mt-1 text-xs text-slate-500">لو فاضي بيتعرض نص افتراضي عام. الموافقة إجبارية في نموذج الحجز وإنشاء الحساب، ووقت الموافقة بيتخزن.</p>
            @error('privacy_policy')<p class="err">{{ $message }}</p>@enderror
        </div>
    </div>

    <div class="flex gap-3">
        <button class="btn btn-primary"><x-icon name="check" class="h-5 w-5" /> حفظ الإعدادات</button>
    </div>
</form>

{{-- لوجو العيادة: فورم مستقل (رفع ملف) --}}
@php $logo = \App\Models\Setting::logoUrl(); @endphp
<div class="card mt-4 max-w-3xl space-y-3">
    <h2 class="flex items-center gap-2 text-base font-extrabold text-slate-900"><x-icon name="image" class="h-5 w-5 text-brand-600" /> لوجو العيادة</h2>
    <p class="text-sm text-slate-500">بيظهر في الموقع ولوحة التحكم وصفحة الدخول والطباعة. PNG أو JPG أو WebP، أقل من 1 ميجا.</p>
    <div class="flex flex-wrap items-center gap-4">
        @if ($logo)
            <img src="{{ $logo }}" alt="اللوجو الحالي" width="64" height="64" class="h-16 w-16 rounded-2xl bg-white object-contain ring-1 ring-slate-200">
        @else
            <span class="grid h-16 w-16 place-items-center rounded-2xl bg-slate-100 text-slate-400"><x-icon name="image" class="h-7 w-7" /></span>
        @endif
        <form method="POST" action="{{ route('admin.settings.logo') }}" enctype="multipart/form-data" class="flex flex-wrap items-center gap-2">
            @csrf
            <input type="file" aria-label="لوجو العيادة" name="logo" accept="image/png,image/jpeg,image/webp" class="text-sm" required>
            <button class="btn btn-primary btn-sm"><x-icon name="check" class="h-4 w-4" /> رفع اللوجو</button>
        </form>
        @if ($logo)
            <form method="POST" action="{{ route('admin.settings.logo.delete') }}" data-confirm="حذف اللوجو الحالي؟">@csrf @method('DELETE')<button class="btn btn-danger btn-sm"><x-icon name="trash" class="h-4 w-4" /> حذف</button></form>
        @endif
    </div>
    @error('logo')<p class="err">{{ $message }}</p>@enderror
</div>
@if (auth('staff')->user()->isOwner())
@php $pm = \App\Support\Prescriptions::mode(); @endphp
<div class="card mt-4 max-w-3xl space-y-4" id="rx-module">
    <div class="flex items-center justify-between gap-3">
        <h2 class="flex items-center gap-2 text-base font-extrabold text-slate-900 dark:text-white"><x-icon name="pill" class="h-5 w-5 text-brand-600" /> وحدة الروشتات</h2>
        <span class="rounded-full px-3 py-1 text-xs font-black {{ ['on' => 'bg-emerald-50 text-emerald-700', 'frozen' => 'bg-amber-50 text-amber-800', 'off' => 'bg-rose-50 text-rose-700'][$pm] }}">{{ \App\Support\Prescriptions::label($pm) }}</span>
    </div>
    @unless (\App\Support\Prescriptions::layer1())
        <p class="rounded-xl bg-rose-50 p-3 text-sm font-bold text-rose-800">الوحدة متوقفة بمفتاح المطوّر (PRESCRIPTIONS_ENABLED=false في .env). مينفعش تتفتح من هنا.</p>
    @endunless
    @php $rxStats = ['pending' => \App\Models\PrescriptionRequest::where('status', 'pending')->count(), 'expired' => \App\Models\PrescriptionRequest::where('status', 'expired')->where('resolved_at', '>=', now()->subDays(7))->count(), 'sent' => \App\Models\PrescriptionDelivery::where('created_at', '>=', now()->subDays(7))->count()]; @endphp
    <div class="grid grid-cols-3 gap-2 text-center text-xs">
        <div class="rounded-xl bg-slate-50 p-2 dark:bg-navy-800"><div class="text-lg font-black">{{ $rxStats['pending'] }}</div>طلبات مفتوحة</div>
        <div class="rounded-xl bg-slate-50 p-2 dark:bg-navy-800"><div class="text-lg font-black">{{ $rxStats['expired'] }}</div>انتهت (7 أيام)</div>
        <div class="rounded-xl bg-slate-50 p-2 dark:bg-navy-800"><div class="text-lg font-black">{{ $rxStats['sent'] }}</div>تعليمات اتجهزت (7 أيام)</div>
    </div>
    <form method="POST" action="{{ route('admin.settings.prescriptions') }}" class="space-y-3">
        @csrf
        <div class="grid gap-2 sm:grid-cols-3">
            @foreach (['on' => ['تشغيل', 'الوضع الطبيعي.'], 'frozen' => ['تجميد', 'مفيش كتابة ولا نشر. المرضى لسه بيشوفوا روشتاتهم.'], 'off' => ['إيقاف', 'قفل شامل. مفيش بيانات بتتمسح.']] as $k => [$t, $h])
                <label class="flex cursor-pointer items-start gap-2 rounded-xl border border-slate-200 p-3 text-sm dark:border-navy-700">
                    <input type="radio" name="mode" value="{{ $k }}" class="mt-1" @checked(old('mode', $pm) === $k) required>
                    <span><b class="block text-slate-900 dark:text-white">{{ $t }}</b><span class="text-xs text-slate-500">{{ $h }}</span></span>
                </label>
            @endforeach
        </div>
        <div><label class="label" for="rx_reason">السبب (إجباري للتجميد والإيقاف، من غير أي معلومة طبية)</label><input id="rx_reason" name="reason" class="input" maxlength="200" value="{{ old('reason') }}">@error('reason')<p class="err">{{ $message }}</p>@enderror</div>
        <div><label class="label" for="rx_word">لتأكيد الإيقاف اكتب كلمة: إيقاف</label><input id="rx_word" name="confirm_word" class="input" autocomplete="off">@error('confirm_word')<p class="err">{{ $message }}</p>@enderror @error('mode')<p class="err">{{ $message }}</p>@enderror</div>
        @if ($at = \App\Models\Setting::get('prescriptions_changed_at'))
            <p class="text-xs text-slate-500">آخر تغيير: {{ \Illuminate\Support\Carbon::parse($at)->format('Y/m/d H:i') }} بواسطة {{ \App\Models\Setting::get('prescriptions_changed_by') }} — {{ \App\Models\Setting::get('prescriptions_changed_reason') }}</p>
        @endif
        <button class="btn btn-primary"><x-icon name="check" class="h-5 w-5" /> حفظ الوضع</button>
    </form>
</div>
@endif
@endsection

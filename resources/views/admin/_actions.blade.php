@php
    // زرار أساسي واضح + تواصل سريع + قائمة "المزيد" منظمة. كل زرار ليه تولتيب و aria-label.
    $me = auth('staff')->user();
    $isOwner = $me->isOwner();
    $upcoming = in_array($a->status, ['pending', 'confirmed'], true) && $a->isUpcoming();

    // زرار روشتة واضح في القائمة — للدكتور صاحب الحجز (مؤكد/تم الكشف) وللمالك عرض-فقط بالإعداد
    $rxAllowed = \App\Support\Prescriptions::canRead() && (($me->isDoctor() && $a->doctor->user_id === $me->id && $a->status === 'completed')
        || ($isOwner && \App\Models\Setting::get('owner_can_view_prescriptions', '0') === '1'));

    // Rx-2: الاستقبال بيشوف حالة الروشتة بس (مفيش محتوى) + إرسال تعليمات الاستلام / طلب من الدكتور
    $rxDesk = \App\Support\Prescriptions::canRead() && ! $me->isDoctor() && in_array($a->status, ['confirmed', 'completed'], true);
    $rxPending = $rxDesk && in_array($a->id, \App\Models\PrescriptionRequest::pendingAppointmentIds(), true);

    // مسار 4: بعد «تم الكشف» الدكتور صاحب الحجز يلاقي زرار كتابة/رفع الروشتة وتعديلها قدامه مباشرة (الكتابة للدكتور بس، ومقفولة لو الوحدة مش on أو الدكتور مسحوب منه التصريح)
    $rxQuick = $me->isDoctor() && $a->doctor->user_id === $me->id && $a->status === 'completed' && \App\Support\Prescriptions::canWrite($me);
    $rxExists = $rxQuick && \App\Models\Prescription::latestFor($a->id) !== null;

    // «تم الكشف» للمالك أو الدكتور صاحب الحالة بس (الاستقبال والمدير مالهمش الزرار خالص)
    $canComplete = $isOwner || ($me->isDoctor() && $a->doctor?->user_id === $me->id);

    // الزرار الأساسي حسب الحالة
    $primary = null;
    if ($a->canTransitionTo('confirmed')) {
        $primary = ['m-confirm-'.$a->id, 'تأكيد الحجز', 'check', 'primary'];
    } elseif ($a->canTransitionTo('completed') && $canComplete) {
        $primary = ['m-complete-'.$a->id, 'تم الكشف', 'clipboard-check', 'primary'];
    }

    // عناصر قائمة "المزيد"
    $menu = [];
    if ($upcoming) {
        $menu[] = ['m-reschedule-'.$a->id, 'تغيير الميعاد', 'calendar', 'text-amber-700'];
    }
    if ($a->canTransitionTo('no_show')) {
        $menu[] = ['m-no-show-'.$a->id, 'تسجيل عدم الحضور', 'ban', 'text-orange-600'];
    }
    if ($a->canTransitionTo('rejected')) {
        $menu[] = ['m-reject-'.$a->id, 'رفض الحجز', 'x', 'text-rose-600'];
    } elseif ($a->canTransitionTo('cancelled')) {
        $menu[] = ['m-cancel-'.$a->id, 'إلغاء الحجز', 'x', 'text-rose-600'];
    }
    // الدكتور ممنوع يشوف أو يتواصل مع المريض برا العيادة (قرار المالك): مفيش تواصل ولا واتساب ولا اتصال للدكتور
    $contactable = ! $me->isDoctor() && in_array($a->status, ['pending', 'confirmed', 'completed', 'no_show'], true);
@endphp
@php
    $inPage = $inPage ?? false;
    $act = function (string $act, string $to, string $title, string $label, string $variant) use ($a) {
        $hint = match (true) {
            $act === 'complete' => 'بيتسجل إنه اتكشف عليه.',
            $act === 'no-show' => 'الميعاد مش بيفضى تلقائيًا في نفس اليوم.',
            (bool) $a->user_id => 'المريض هيستلم إشعار في حسابه'.($act === 'confirm' ? ' بالتأكيد.' : ($act === 'reject' ? ' بالرفض، والميعاد بيفضى.' : ' بالإلغاء، والميعاد بيفضى.')),
            default => 'المريض حجز كزائر من غير حساب، فمش هيوصله إشعار تلقائي. بعد الإجراء ابعتله رسالة جاهزة على واتساب من أيقونة الواتساب.',
        };

        return 'data-act data-act-url="'.e(route('admin.appointments.transition', [$a, $act])).'" data-act-title="'.e($title).'؟" data-act-label="'.e($label).'" data-act-variant="'.$variant.'" data-act-hint="'.e($hint).'" data-act-summary="'.e($a->patient_name.' · '.$a->date_label.' '.$a->time_label).'"';
    };
@endphp
<div class="row-actions" dir="rtl">
    {{-- v48: خانة الأكشن عرضها ثابت — الأيقونات و«المزيد» مش بيتزحزحوا مهما اختلف نص الزرار --}}
    <div class="row-act-slot">
    @if ($primary)
        @php
            [$pAct, $pTitle, $pLabel, $pIcon] = $primary[0] === 'm-confirm-'.$a->id
                ? ['confirm', 'تأكيد الحجز', 'تأكيد', 'check']
                : ['complete', 'تسجيل إنه تم الكشف', 'تسجيل كشف', 'clipboard-check'];
        @endphp
        @if ($pAct === 'complete' && $me->isDoctor() && now()->lt($a->completableAt()))
            {{-- الدكتور: «تم الكشف» مقفول لحد 10 دقايق بعد ميعاد الكشف (السيرفر بيرفض كمان) --}}
            <button type="button" class="btn btn-secondary btn-sm" disabled aria-disabled="true" title="متاح الساعة {{ $a->completableAt()->format('H:i') }}" data-complete-locked>
                <x-icon name="clock" class="h-4 w-4" /> تم الكشف · من {{ $a->completableAt()->format('H:i') }}
            </button>
        @else
            <button type="button" class="row-act" {!! $act($pAct, '', $pTitle, $pLabel, 'primary') !!}>
                <x-icon name="{{ $pIcon }}" class="h-4 w-4" /> {{ $pLabel }}
            </button>
        @endif
    @endif
    @if ($rxQuick)
        @if ($rxExists)
            <a href="{{ route('admin.appointments.prescription', $a) }}" class="btn btn-primary btn-sm" data-rx-edit><x-icon name="pencil" class="h-4 w-4" /> تعديل الروشتة</a>
        @else
            <a href="{{ route('admin.appointments.prescription', $a) }}" class="btn btn-primary btn-sm" data-rx-quick><x-icon name="pill" class="h-4 w-4" /> كتابة / رفع روشتة</a>
        @endif
    @endif
    @if ($rxExists && $a->status === 'completed' && ! $a->closed_by_doctor_at)
        <form method="POST" action="{{ route('admin.appointments.close-case', $a) }}" data-confirm="تقفل الحالة وتخرج من قائمتك؟ لسه هتفضل ظاهرة للاستقبال والإدارة." data-confirm-title="إغلاق الحالة">
            @csrf @method('PATCH')
            <button class="btn btn-secondary btn-sm" data-close-case><x-icon name="check-circle" class="h-4 w-4" /> إغلاق الحالة</button>
        </form>
    @endif
    </div>
    @if ($contactable)
        {{-- v47: أيقونتي الاتصال والواتساب ظاهرين دايمًا في الصف (مش مستخبيين جوه «المزيد») — والدكتور مالوش تواصل مع المريض خالص --}}
        <a href="{{ \App\Support\WhatsApp::telUrl($a->patient_phone) }}" class="row-phone icon-btn !h-9 !w-9 text-brand-600" data-tip="{{ $a->patient_phone }}" data-tip-show title="{{ $a->patient_phone }}" aria-label="اتصال بالمريض: {{ $a->patient_phone }}"><x-icon name="phone" class="h-5 w-5" /></a>
        <a href="{{ \App\Support\WhatsApp::chatUrl($a) }}" target="_blank" rel="noopener noreferrer" class="row-wa icon-btn !h-9 !w-9 text-emerald-600" data-tip="واتساب: رسالة جاهزة" aria-label="واتساب برسالة جاهزة"><x-icon name="whatsapp" class="h-5 w-5" /></a>
    @endif
    <div class="row-more relative" data-menu>
        <button type="button" class="row-menu-btn" aria-haspopup="menu" aria-expanded="false" data-menu-toggle aria-label="المزيد" data-tip="المزيد">
            <x-icon name="dots" class="h-4 w-4" /><span class="row-menu-txt">المزيد</span>
        </button>
        <div class="menu-panel hidden" role="menu">
            @unless ($inPage)
                <button type="button" role="menuitem" class="menu-item" data-panel data-panel-url="{{ route('admin.appointments.panel', [$a, 'details']) }}"><x-icon name="eye" class="h-4 w-4" /> كل التفاصيل</button>
            @endunless
            @if ($rxAllowed)
                <a role="menuitem" class="menu-item" href="{{ route('admin.appointments.prescription', $a) }}"><x-icon name="pill" class="h-4 w-4" /> الروشتة</a>
            @endif
            @if ($rxDesk)
                <a role="menuitem" class="menu-item" href="{{ route('admin.appointments.rx-desk', $a) }}"><x-icon name="pill" class="h-4 w-4" /> الروشتة (استلام){!! $rxPending ? '<span class="ms-auto rounded-full bg-amber-100 px-2 text-[10px] font-black text-amber-800">طلب مفتوح</span>' : '' !!}</a>
            @endif
            @if ($contactable)
                <a role="menuitem" class="menu-item" href="{{ \App\Support\WhatsApp::chatUrl($a) }}" target="_blank" rel="noopener noreferrer"><x-icon name="whatsapp" class="h-4 w-4" /> واتساب برسالة جاهزة</a>
                <a role="menuitem" class="menu-item" href="{{ \App\Support\WhatsApp::telUrl($a->patient_phone) }}"><x-icon name="phone" class="h-4 w-4" /> اتصال بالمريض</a>
            @endif
            @if ($upcoming)
                <button type="button" role="menuitem" class="menu-item" data-panel data-panel-url="{{ route('admin.appointments.panel', [$a, 'reschedule']) }}"><x-icon name="calendar" class="h-4 w-4" /> تغيير الميعاد</button>
            @endif
            @if ($a->canTransitionTo('no_show'))
                <button type="button" role="menuitem" class="menu-item text-orange-600" {!! $act('no-show', '', 'تسجيل إن المريض ما حضرش', 'تسجيل عدم الحضور', 'secondary') !!}><x-icon name="ban" class="h-4 w-4" /> تسجيل عدم الحضور</button>
            @endif
            @if ($a->canTransitionTo('rejected'))
                <button type="button" role="menuitem" class="menu-item text-rose-600" {!! $act('reject', '', 'رفض الحجز', 'رفض', 'danger') !!}><x-icon name="x" class="h-4 w-4" /> رفض الحجز</button>
            @elseif ($a->canTransitionTo('cancelled'))
                <button type="button" role="menuitem" class="menu-item text-rose-600" {!! $act('cancel', '', 'إلغاء الحجز', 'إلغاء', 'danger') !!}><x-icon name="x" class="h-4 w-4" /> إلغاء الحجز</button>
            @endif
            <a role="menuitem" class="menu-item" href="{{ route('admin.appointments.slip', $a) }}" target="_blank" rel="noopener noreferrer"><x-icon name="print" class="h-4 w-4" /> طباعة إيصال الحجز</a>
            @if ($isOwner)
                <div class="my-1 border-t border-slate-100 dark:border-navy-700"></div>
                <form method="POST" action="{{ route('admin.appointments.destroy', $a) }}" data-confirm="حذف الحجز ده نهائيًا؟ مفيش تراجع." data-confirm-title="حذف حجز">
                    @csrf @method('DELETE')
                    <button role="menuitem" class="menu-item text-rose-600"><x-icon name="trash" class="h-4 w-4" /> حذف نهائي</button>
                </form>
            @endif
        </div>
    </div>
</div>

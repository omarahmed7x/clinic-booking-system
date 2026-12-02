@php
    // زرار أساسي واضح + تواصل سريع + قائمة "المزيد" منظمة. كل زرار ليه تولتيب و aria-label.
    $me = auth('staff')->user();
    $isOwner = $me->isOwner();
    $upcoming = in_array($a->status, ['pending', 'confirmed'], true) && $a->isUpcoming();

    // زرار روشتة واضح في القائمة — للدكتور صاحب الحجز (مؤكد/تم الكشف) وللمالك عرض-فقط بالإعداد
    $rxAllowed = \App\Support\Prescriptions::canRead() && (($me->isDoctor() && $a->doctor->user_id === $me->id && in_array($a->status, ['confirmed', 'completed'], true))
        || ($isOwner && \App\Models\Setting::get('owner_can_view_prescriptions', '0') === '1'));

    // Rx-2: الاستقبال بيشوف حالة الروشتة بس (مفيش محتوى) + إرسال تعليمات الاستلام / طلب من الدكتور
    $rxDesk = \App\Support\Prescriptions::canRead() && ! $me->isDoctor() && in_array($a->status, ['confirmed', 'completed'], true);
    $rxPending = $rxDesk && \App\Models\PrescriptionRequest::where('appointment_id', $a->id)->where('status', 'pending')->exists();

    // الزرار الأساسي حسب الحالة
    $primary = null;
    if ($a->canTransitionTo('confirmed')) {
        $primary = ['m-confirm-'.$a->id, 'تأكيد الحجز', 'check', 'primary'];
    } elseif ($a->canTransitionTo('completed')) {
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
    $contactable = in_array($a->status, ['pending', 'confirmed', 'completed', 'no_show'], true);
@endphp
@php
    $inPage = $inPage ?? false;
    $act = function (string $act, string $to, string $title, string $label, string $variant) use ($a) {
        $hint = match (true) {
            $act === 'complete' => 'بيتحسب في إيراد التقارير بعد تسجيل الدفع.',
            $act === 'no-show' => 'الميعاد مش بيفضى تلقائيًا في نفس اليوم.',
            (bool) $a->user_id => 'المريض هيستلم إشعار في حسابه'.($act === 'confirm' ? ' بالتأكيد.' : ($act === 'reject' ? ' بالرفض، والميعاد بيفضى.' : ' بالإلغاء، والميعاد بيفضى.')),
            default => 'المريض حجز كزائر من غير حساب، فمش هيوصله إشعار تلقائي. بعد الإجراء ابعتله رسالة جاهزة على واتساب من زرار «تواصل».',
        };

        return 'data-act data-act-url="'.e(route('admin.appointments.transition', [$a, $act])).'" data-act-title="'.e($title).'؟" data-act-label="'.e($label).'" data-act-variant="'.$variant.'" data-act-hint="'.e($hint).'" data-act-summary="'.e($a->patient_name.' · '.$a->date_label.' '.$a->time_label).'"';
    };
@endphp
<div class="row-actions" dir="rtl">
    @if ($primary)
        @php
            [$pAct, $pTitle, $pLabel, $pIcon] = $primary[0] === 'm-confirm-'.$a->id
                ? ['confirm', 'تأكيد الحجز', 'تأكيد', 'check']
                : ['complete', 'تسجيل إنه تم الكشف', 'تم الكشف', 'clipboard-check'];
        @endphp
        <button type="button" class="btn btn-primary btn-sm" {!! $act($pAct, '', $pTitle, $pLabel, 'primary') !!}>
            <x-icon name="{{ $pIcon }}" class="h-4 w-4" /> {{ $pLabel }}
        </button>
    @endif
    @if ($contactable)
        <div class="relative" data-menu>
            <button type="button" class="btn btn-secondary btn-sm" aria-haspopup="menu" aria-expanded="false" data-menu-toggle>
                <x-icon name="whatsapp" class="h-4 w-4" /> تواصل
            </button>
            <div class="menu-panel hidden" role="menu">
                @if ($a->status === 'confirmed')
                    <a role="menuitem" class="menu-item" target="_blank" rel="noopener noreferrer" href="{{ \App\Support\WhatsApp::chatUrl($a, \App\Support\WhatsApp::confirmMessage($a)) }}"><x-icon name="check-circle" class="h-4 w-4" /> واتساب: رسالة تأكيد</a>
                    <a role="menuitem" class="menu-item" target="_blank" rel="noopener noreferrer" href="{{ \App\Support\WhatsApp::chatUrl($a, \App\Support\WhatsApp::reminderMessage($a)) }}"><x-icon name="bell" class="h-4 w-4" /> واتساب: تذكير واتساب بالميعاد</a>
                @endif
                <a role="menuitem" class="menu-item" target="_blank" rel="noopener noreferrer" href="{{ \App\Support\WhatsApp::chatUrl($a) }}"><x-icon name="whatsapp" class="h-4 w-4" /> واتساب: رسالة عامة</a>
                <a role="menuitem" class="menu-item" href="{{ \App\Support\WhatsApp::telUrl($a->patient_phone) }}"><x-icon name="phone" class="h-4 w-4" /> اتصال</a>
                <p class="px-3 pb-1 pt-1.5 text-[11px] leading-5 text-slate-400">واتساب بيتفتح برسالة جاهزة والإرسال بيدك، مش تلقائي.</p>
            </div>
        </div>
    @endif
    <div class="relative" data-menu>
        <button type="button" class="btn btn-secondary btn-sm" aria-haspopup="menu" aria-expanded="false" data-menu-toggle>
            <x-icon name="dots" class="h-4 w-4" /> المزيد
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

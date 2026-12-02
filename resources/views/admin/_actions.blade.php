@php
    // زرار أساسي واضح + تواصل سريع + قائمة "المزيد" منظمة. كل زرار ليه تولتيب و aria-label.
    $me = auth('staff')->user();
    $isOwner = $me->isOwner();
    $upcoming = in_array($a->status, ['pending', 'confirmed'], true) && $a->isUpcoming();

    // زرار روشتة واضح في القائمة — للدكتور صاحب الحجز (مؤكد/تم الكشف) وللمالك عرض-فقط بالإعداد
    $rxAllowed = \App\Support\Prescriptions::canRead() && (($me->isDoctor() && $a->doctor->user_id === $me->id && in_array($a->status, ['confirmed', 'completed'], true))
        || ($isOwner && \App\Models\Setting::get('owner_can_view_prescriptions', '0') === '1'));

    // الزرار الأساسي حسب الحالة
    $primary = null;
    if ($a->canTransitionTo('confirmed')) {
        $primary = ['m-confirm-'.$a->id, 'تأكيد الحجز', 'check', 'act-primary'];
    } elseif ($a->canTransitionTo('completed')) {
        $primary = ['m-complete-'.$a->id, 'تم الكشف', 'clipboard-check', 'act-primary'];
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
<div class="flex items-center gap-1" dir="rtl">
    @if ($primary)
        <button type="button" class="act {{ $primary[3] }}" data-tip="{{ $primary[1] }}" aria-label="{{ $primary[1] }}" data-modal-open="{{ $primary[0] }}">
            <x-icon name="{{ $primary[2] }}" class="h-5 w-5" />
        </button>
    @endif
    @if ($rxAllowed)
        <a href="{{ route('admin.appointments.prescription', $a) }}" class="act act-success" data-tip="الروشتة" aria-label="الروشتة">
            <x-icon name="pill" class="h-4.5 w-4.5" />
        </a>
    @endif
    <button type="button" class="act act-outline" data-tip="كل تفاصيل الحجز" aria-label="كل تفاصيل الحجز" data-modal-open="m-details-{{ $a->id }}">
        <x-icon name="eye" class="h-4.5 w-4.5" />
    </button>
    @if ($a->status === 'confirmed')
        <a href="{{ \App\Support\WhatsApp::chatUrl($a, \App\Support\WhatsApp::confirmMessage($a)) }}" target="_blank" rel="noopener noreferrer" class="act act-primary" data-tip="رسالة تأكيد جاهزة على واتساب — بتتفتح في واتساب والإرسال بيدك، مش تلقائي" aria-label="إرسال تأكيد الحجز واتساب (يدوي)">
            <x-icon name="check-circle" class="h-4.5 w-4.5" />
        </a>
    @endif
    @if ($contactable)
        <a href="{{ \App\Support\WhatsApp::chatUrl($a) }}" target="_blank" rel="noopener noreferrer" class="act act-success" data-tip="مراسلة المريض واتساب (رسالة جاهزة — الإرسال يدوي)" aria-label="مراسلة المريض واتساب">
            <x-icon name="whatsapp" class="h-4.5 w-4.5" />
        </a>
        <a href="{{ \App\Support\WhatsApp::telUrl($a->patient_phone) }}" class="act act-call" data-tip="اتصال بالمريض" aria-label="اتصال بالمريض">
            <x-icon name="phone" class="h-4.5 w-4.5" />
        </a>
        <a href="{{ \App\Support\WhatsApp::chatUrl($a, \App\Support\WhatsApp::reminderMessage($a)) }}" target="_blank" rel="noopener noreferrer" class="act act-remind" data-tip="إرسال تذكير بالميعاد (قالب الإعدادات)" aria-label="تذكير واتساب">
            <x-icon name="bell" class="h-4.5 w-4.5" />
        </a>
    @endif
    @if ($menu || $isOwner)
        <div class="relative" data-menu>
            <button type="button" class="act act-outline" data-tip="المزيد من الإجراءات" aria-label="المزيد من الإجراءات" aria-haspopup="menu" data-menu-toggle>
                <x-icon name="dots" class="h-4.5 w-4.5" />
            </button>
            <div class="menu-panel hidden" role="menu">
                @foreach ($menu as [$modalId, $label, $ic, $cls])
                    <button type="button" role="menuitem" class="menu-item {{ $cls }}" data-modal-open="{{ $modalId }}">
                        <x-icon name="{{ $ic }}" class="h-4 w-4" /> {{ $label }}
                    </button>
                @endforeach
                <a role="menuitem" class="menu-item" href="{{ route('admin.appointments.slip', $a) }}" target="_blank" rel="noopener noreferrer">
                    <x-icon name="print" class="h-4 w-4" /> طباعة إيصال الحجز
                </a>
                @if ($isOwner)
                    @if ($menu)<div class="my-1 border-t border-slate-100 dark:border-navy-700"></div>@endif
                    <form method="POST" action="{{ route('admin.appointments.destroy', $a) }}" data-confirm="حذف الحجز ده نهائيًا؟ مفيش تراجع." data-confirm-title="حذف حجز">
                        @csrf @method('DELETE')
                        <button role="menuitem" class="menu-item text-rose-600"><x-icon name="trash" class="h-4 w-4" /> حذف نهائي</button>
                    </form>
                @endif
            </div>
        </div>
    @endif
</div>

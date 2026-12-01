@php
    // أزرار أيقونات فقط: كل زرار ليه تولتيب و aria-label. التأكيد/الإلغاء/الرفض/عدم الحضور بتفتح مودال تأكيد.
    $isOwner = auth('staff')->user()->isOwner();
    $upcoming = in_array($a->status, ['pending', 'confirmed'], true) && $a->isUpcoming();
    $onShowPage = request()->routeIs('admin.appointments.show');
@endphp
<div class="flex flex-wrap items-center gap-1.5">
    @if ($a->canTransitionTo('confirmed'))
        <button type="button" class="act act-primary" data-tip="تأكيد الحجز" aria-label="تأكيد الحجز" data-modal-open="m-confirm-{{ $a->id }}">
            <x-icon name="check" class="h-4.5 w-4.5" />
        </button>
    @endif
    @if ($a->canTransitionTo('completed'))
        <button type="button" class="act act-primary" data-tip="تم الكشف" aria-label="تم الكشف" data-modal-open="m-complete-{{ $a->id }}">
            <x-icon name="clipboard-check" class="h-4.5 w-4.5" />
        </button>
    @endif
    @if ($a->canTransitionTo('no_show'))
        <button type="button" class="act act-outline" data-tip="لم يحضر" aria-label="لم يحضر" data-modal-open="m-noshow-{{ $a->id }}">
            <x-icon name="ban" class="h-4.5 w-4.5" />
        </button>
    @endif
    @if ($upcoming)
        <button type="button" class="act act-outline" data-tip="تغيير الميعاد" aria-label="تغيير الميعاد" data-modal-open="m-reschedule-{{ $a->id }}">
            <x-icon name="calendar" class="h-4.5 w-4.5" />
        </button>
    @endif
    @if ($a->canTransitionTo('rejected'))
        <button type="button" class="act act-danger" data-tip="رفض الحجز" aria-label="رفض الحجز" data-modal-open="m-reject-{{ $a->id }}">
            <x-icon name="x" class="h-4.5 w-4.5" />
        </button>
    @elseif ($a->canTransitionTo('cancelled'))
        <button type="button" class="act act-danger" data-tip="إلغاء الحجز" aria-label="إلغاء الحجز" data-modal-open="m-cancel-{{ $a->id }}">
            <x-icon name="x" class="h-4.5 w-4.5" />
        </button>
    @endif
    <button type="button" class="act act-outline" data-tip="التفاصيل" aria-label="التفاصيل" data-modal-open="m-details-{{ $a->id }}">
        <x-icon name="eye" class="h-4.5 w-4.5" />
    </button>
    @if (in_array($a->status, ['pending', 'confirmed', 'completed', 'no_show'], true))
        <a href="{{ \App\Support\WhatsApp::chatUrl($a) }}" target="_blank" rel="noopener noreferrer" class="act act-success" data-tip="واتساب المريض" aria-label="واتساب المريض">
            <x-icon name="whatsapp" class="h-4.5 w-4.5" />
        </a>
        <a href="{{ \App\Support\WhatsApp::telUrl($a->patient_phone) }}" class="act act-outline" data-tip="اتصال بالمريض" aria-label="اتصال بالمريض">
            <x-icon name="phone" class="h-4.5 w-4.5" />
        </a>
    @endif
    @if ($isOwner)
        <form method="POST" action="{{ route('admin.appointments.destroy', $a) }}" data-confirm="حذف الحجز نهائيًا؟">@csrf @method('DELETE')
            <button class="act act-danger" data-tip="حذف نهائي" aria-label="حذف نهائي"><x-icon name="trash" class="h-4.5 w-4.5" /></button>
        </form>
    @endif
</div>

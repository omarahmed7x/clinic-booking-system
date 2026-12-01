@php $isOwner = auth('staff')->user()->isOwner(); $t = fn ($act) => route('admin.appointments.transition', [$a, $act]); @endphp
<div class="flex flex-wrap gap-1.5">
    @if ($a->canTransitionTo('confirmed'))
        <form method="POST" action="{{ $t('confirm') }}">@csrf @method('PATCH')<button class="btn btn-primary btn-sm"><x-icon name="check" class="h-4 w-4" /> تأكيد</button></form>
    @endif
    @if ($a->canTransitionTo('completed'))
        <form method="POST" action="{{ $t('complete') }}">@csrf @method('PATCH')<button class="btn btn-outline btn-sm"><x-icon name="clipboard-check" class="h-4 w-4" /> تم الكشف</button></form>
    @endif
    @if ($a->canTransitionTo('no_show'))
        <form method="POST" action="{{ $t('no-show') }}" data-confirm="تسجيل إن المريض ما حضرش؟">@csrf @method('PATCH')<button class="btn btn-outline btn-sm"><x-icon name="ban" class="h-4 w-4" /> لم يحضر</button></form>
    @endif
    @if ($a->canTransitionTo('rejected'))
        <form method="POST" action="{{ $t('reject') }}" data-confirm="رفض الحجز؟">@csrf @method('PATCH')<button class="btn btn-danger btn-sm"><x-icon name="x" class="h-4 w-4" /> رفض</button></form>
    @elseif ($a->canTransitionTo('cancelled'))
        <form method="POST" action="{{ $t('cancel') }}" data-confirm="إلغاء الحجز؟">@csrf @method('PATCH')<button class="btn btn-danger btn-sm"><x-icon name="x" class="h-4 w-4" /> إلغاء</button></form>
    @endif
    @unless (request()->routeIs('admin.appointments.show'))
        <a href="{{ route('admin.appointments.show', $a) }}" class="btn btn-outline btn-sm"><x-icon name="eye" class="h-4 w-4" /> تفاصيل</a>
    @endunless
    @if (in_array($a->status, ['pending', 'confirmed'], true) && $a->isUpcoming())
        <a href="{{ route('admin.appointments.reschedule.form', $a) }}" class="btn btn-outline btn-sm"><x-icon name="calendar" class="h-4 w-4" /> تغيير الميعاد</a>
    @endif
    <a target="_blank" rel="noopener noreferrer" class="btn btn-success btn-sm" href="https://wa.me/20{{ ltrim($a->patient_phone, '0') }}"><x-icon name="whatsapp" class="h-4 w-4" /> واتساب</a>
    @if ($isOwner)
        <form method="POST" action="{{ route('admin.appointments.destroy', $a) }}" data-confirm="حذف الحجز نهائيًا؟">@csrf @method('DELETE')<button class="icon-btn text-rose-500" title="حذف"><x-icon name="trash" class="h-5 w-5" /></button></form>
    @endif
</div>

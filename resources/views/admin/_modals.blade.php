@php
    // مودالات الحجز الواحد: تأكيد/كشف/لم يحضر/رفض/إلغاء + تغيير ميعاد + تفاصيل
    $t = fn ($act) => route('admin.appointments.transition', [$a, $act]);
    $upcoming = in_array($a->status, ['pending', 'confirmed'], true) && $a->isUpcoming();
    $currency = \App\Models\Setting::get('currency', 'جنيه');
    $summary = $a->patient_name.' · '.$a->date_label.' '.$a->time_label;
@endphp

{{-- مودالات تأكيد الإجراءات --}}
@foreach ([
    ['confirm', 'confirmed', 'تأكيد الحجز', 'تأكيد', 'check', 'btn-primary', 'المريض هيستلم إشعار بالتأكيد.'],
    ['complete', 'completed', 'تسجيل إنه تم الكشف', 'تم الكشف', 'clipboard-check', 'btn-primary', 'بيتحسب في إيراد التقارير بعد تسجيل الدفع.'],
    ['no-show', 'no_show', 'تسجيل إن المريض ما حضرش', 'تسجيل عدم الحضور', 'ban', 'btn-outline', 'الميعاد مش بيفضى تلقائيًا في نفس اليوم.'],
    ['reject', 'rejected', 'رفض الحجز', 'رفض', 'x', 'btn-danger', 'المريض هيستلم إشعار بالرفض والميعاد بيفضى.'],
    ['cancel', 'cancelled', 'إلغاء الحجز', 'إلغاء', 'x', 'btn-danger', 'المريض هيستلم إشعار بالإلغاء والميعاد بيفضى.'],
] as [$act, $to, $title, $btnLabel, $ic, $btnClass, $hint])
    @if ($a->canTransitionTo($to))
        <div id="m-{{ $act }}-{{ $a->id }}" class="modal-backdrop hidden" role="dialog" aria-modal="true" aria-label="{{ $title }}">
            <div class="modal-card">
                <div class="flex items-center gap-3">
                    <span class="grid h-11 w-11 shrink-0 place-items-center rounded-2xl {{ $btnClass === 'btn-danger' ? 'bg-rose-50 text-rose-600 ring-1 ring-rose-200' : 'bg-brand-50 text-brand-600 ring-1 ring-brand-100' }}"><x-icon name="{{ $ic }}" class="h-5.5 w-5.5" /></span>
                    <div>
                        <h3 class="font-extrabold text-slate-900">{{ $title }}؟</h3>
                        <p class="mt-0.5 text-xs text-slate-500">{{ $summary }}</p>
                    </div>
                </div>
                <p class="mt-3 rounded-xl bg-slate-50 p-3 text-xs leading-6 text-slate-500">{{ $hint }}</p>
                <form method="POST" action="{{ $t($act) }}" data-ajax class="mt-4 flex gap-2">
                    @csrf @method('PATCH')
                    <button class="btn {{ $btnClass }} flex-1"><x-icon name="{{ $ic }}" class="h-4.5 w-4.5" /> {{ $btnLabel }}</button>
                    <button type="button" class="btn btn-outline" data-modal-close>رجوع</button>
                </form>
            </div>
        </div>
    @endif
@endforeach

{{-- مودال تغيير الميعاد --}}
@if ($upcoming)
    <div id="m-reschedule-{{ $a->id }}" class="modal-backdrop hidden" role="dialog" aria-modal="true" aria-label="تغيير الميعاد">
        <div class="modal-card">
            <div class="flex items-center gap-3">
                <span class="grid h-11 w-11 shrink-0 place-items-center rounded-2xl bg-brand-50 text-brand-600 ring-1 ring-brand-100"><x-icon name="calendar" class="h-5.5 w-5.5" /></span>
                <div>
                    <h3 class="font-extrabold text-slate-900">تغيير الميعاد</h3>
                    <p class="mt-0.5 text-xs text-slate-500">{{ $summary }}</p>
                </div>
            </div>
            <form method="POST" action="{{ route('admin.appointments.reschedule.update', $a) }}" data-ajax class="mt-4 space-y-3"
                data-reschedule data-slots-url="{{ route('booking.slots') }}" data-doctor-id="{{ $a->doctor_id }}">
                @csrf @method('PUT')
                <div>
                    <label class="label">اليوم الجديد</label>
                    <input type="date" name="date" data-slot-date class="input" min="{{ today()->toDateString() }}" value="{{ $a->date->toDateString() }}" required>
                </div>
                <div>
                    <label class="label">اختار الميعاد الجديد</label>
                    <div data-slot-box class="flex max-h-40 flex-wrap gap-2 overflow-y-auto text-sm"><span class="text-slate-400">اختار اليوم الأول.</span></div>
                    <input type="hidden" name="time" data-slot-time required>
                </div>
                <div class="flex gap-2 border-t border-slate-100 pt-3">
                    <button class="btn btn-primary flex-1"><x-icon name="check" class="h-4.5 w-4.5" /> تأكيد الميعاد الجديد</button>
                    <button type="button" class="btn btn-outline" data-modal-close>رجوع</button>
                </div>
            </form>
        </div>
    </div>
@endif

{{-- مودال التفاصيل --}}
<div id="m-details-{{ $a->id }}" class="modal-backdrop hidden" role="dialog" aria-modal="true" aria-label="تفاصيل الحجز">
    <div class="modal-card !max-w-lg">
        <div class="flex flex-wrap items-start justify-between gap-3 border-b border-slate-100 pb-3">
            <div>
                <div class="text-xs text-slate-400">كود الحجز</div>
                <div class="font-mono text-lg font-black" dir="ltr">{{ $a->code }}</div>
            </div>
            <span data-status-cell>@include('partials.status-badge', ['status' => $a->status, 'label' => $a->status_label])</span>
        </div>
        <dl class="mt-3 grid grid-cols-2 gap-x-4 gap-y-3 text-sm">
            <div><dt class="text-xs text-slate-400">المريض</dt><dd class="font-bold">{{ $a->patient_name }}</dd></div>
            <div><dt class="text-xs text-slate-400">الموبايل</dt><dd><a dir="ltr" class="font-semibold text-brand-700" href="{{ \App\Support\WhatsApp::telUrl($a->patient_phone) }}">{{ $a->patient_phone }}</a></dd></div>
            <div><dt class="text-xs text-slate-400">الدكتور</dt><dd class="font-semibold">{{ $a->doctor->name }}</dd></div>
            <div><dt class="text-xs text-slate-400">الخدمة</dt><dd class="font-semibold">{{ $a->service?->name ?? 'كشف عادي' }}</dd></div>
            <div><dt class="text-xs text-slate-400">الموعد</dt><dd class="font-semibold" data-when-cell>{{ $a->date_label }} <span class="font-bold text-brand-700">{{ $a->time_label }}</span></dd></div>
            <div><dt class="text-xs text-slate-400">النوع</dt><dd class="font-semibold">{{ $a->user_id ? 'حجز بحساب' : 'حجز بدون حساب' }}</dd></div>
            <div><dt class="text-xs text-slate-400">المطلوب</dt><dd class="font-black">{{ $a->amount_due }} {{ $currency }}</dd></div>
            <div><dt class="text-xs text-slate-400">المدفوع / المتبقي</dt><dd class="font-semibold"><span class="text-emerald-700">{{ $a->paid }}</span> / <span class="{{ $a->remaining > 0 ? 'text-rose-600' : 'text-emerald-700' }}">{{ $a->remaining }}</span></dd></div>
            <div class="col-span-2"><dt class="text-xs text-slate-400">طريقة الدفع المختارة</dt><dd class="font-semibold">{{ $a->payment_method_label }}
                @if ($a->payment_reference)<span class="text-xs text-slate-400">· مرجع: <b dir="ltr">{{ $a->payment_reference }}</b></span>@endif
                @if ($a->payment_receipt_path)<a href="{{ route('admin.appointments.receipt', $a) }}" target="_blank" class="ms-1 text-xs font-bold text-brand-700 underline">عرض الإيصال</a>@endif
            </dd></div>
        </dl>
        @if ($a->notes)<p class="mt-3 rounded-xl bg-slate-50 p-3 text-xs leading-6 text-slate-600">ملاحظة: {{ $a->notes }}</p>@endif
        <div class="mt-4 flex gap-2 border-t border-slate-100 pt-3">
            <a href="{{ route('admin.appointments.show', $a) }}" class="btn btn-outline btn-sm flex-1"><x-icon name="eye" class="h-4 w-4" /> صفحة التفاصيل الكاملة</a>
            <button type="button" class="btn btn-outline btn-sm" data-modal-close>قفل</button>
        </div>
    </div>
</div>

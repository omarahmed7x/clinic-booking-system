@php
    // مودالات الحجز الواحد: تأكيد/كشف/لم يحضر/رفض/إلغاء + تغيير ميعاد + تفاصيل
    $t = fn ($act) => route('admin.appointments.transition', [$a, $act]);
    $upcoming = in_array($a->status, ['pending', 'confirmed'], true) && $a->isUpcoming();
    $currency = \App\Models\Setting::get('currency', 'جنيه');
    $summary = $a->patient_name.' · '.$a->date_label.' '.$a->time_label;
@endphp

{{-- مودالات تأكيد الإجراءات --}}
@foreach ([
    ['confirm', 'confirmed', 'تأكيد الحجز', 'تأكيد', 'check', 'btn-primary', 'confirmed'],
    ['complete', 'completed', 'تسجيل إنه تم الكشف', 'تم الكشف', 'clipboard-check', 'btn-primary', ''],
    ['no-show', 'no_show', 'تسجيل إن المريض ما حضرش', 'تسجيل عدم الحضور', 'ban', 'btn-outline', ''],
    ['reject', 'rejected', 'رفض الحجز', 'رفض', 'x', 'btn-danger', 'rejected'],
    ['cancel', 'cancelled', 'إلغاء الحجز', 'إلغاء', 'x', 'btn-danger', 'cancelled'],
] as [$act, $to, $title, $btnLabel, $ic, $btnClass, $hint])
    @if ($a->canTransitionTo($to))
        @php
            // صدق الإشعارات: صاحب الحساب بيوصله إشعار في حسابه. الزائر مفيش إشعار تلقائي — واتساب يدوي بزرار جاهز.
            $hint = match (true) {
                $act === 'complete' => 'بيتحسب في إيراد التقارير بعد تسجيل الدفع.',
                $act === 'no-show' => 'الميعاد مش بيفضى تلقائيًا في نفس اليوم.',
                $a->user_id => 'المريض هيستلم إشعار في حسابه'.($act === 'confirm' ? ' بالتأكيد.' : ($act === 'reject' ? ' بالرفض، والميعاد بيفضى.' : ' بالإلغاء، والميعاد بيفضى.')),
                default => 'المريض حجز كزائر من غير حساب، فمش هيوصله إشعار تلقائي — بعد الإجراء ابعتله رسالة جاهزة على واتساب من زرار الواتساب (الإرسال بيدك، مش تلقائي).',
            };
        @endphp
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

{{-- مودال التفاصيل: كل بيانات الحجز جوّه المودال (بيسكرول) من غير أي لينك لصفحة تانية --}}
@php
    $cell = 'rounded-xl bg-slate-50 p-3 ring-1 ring-slate-200/60 dark:bg-navy-800 dark:ring-navy-700';
@endphp
<div id="m-details-{{ $a->id }}" class="modal-backdrop hidden" role="dialog" aria-modal="true" aria-label="تفاصيل الحجز">
    <div class="modal-card !max-w-xl">
        <div class="flex flex-wrap items-start justify-between gap-3 border-b border-slate-100 pb-3 dark:border-navy-700">
            <div>
                <div class="text-xs text-slate-400">كود الحجز</div>
                <div class="font-mono text-lg font-black" dir="ltr">{{ $a->code }}</div>
            </div>
            <span data-status-cell>@include('partials.status-badge', ['status' => $a->status, 'label' => $a->status_label])</span>
        </div>
        <div class="modal-body mt-3 space-y-4">
            <div class="grid grid-cols-2 gap-2.5">
                <div class="{{ $cell }}"><div class="text-[10px] font-bold text-slate-400">المريض</div><div class="mt-0.5 break-words text-[13px] font-extrabold">{{ $a->patient_name }}</div></div>
                <div class="{{ $cell }}"><div class="text-[10px] font-bold text-slate-400">الموبايل</div><div class="mt-0.5 text-[13px] font-extrabold" dir="ltr" style="text-align:right">{{ $a->patient_phone }}</div></div>
                <div class="{{ $cell }}"><div class="text-[10px] font-bold text-slate-400">الدكتور</div><div class="mt-0.5 text-[13px] font-extrabold">{{ $a->doctor->name }}</div></div>
                <div class="{{ $cell }}"><div class="text-[10px] font-bold text-slate-400">الخدمة</div><div class="mt-0.5 text-[13px] font-extrabold">{{ $a->service?->name ?? 'كشف عادي' }}</div></div>
                <div class="{{ $cell }} col-span-2"><div class="text-[10px] font-bold text-slate-400">الموعد</div><div class="mt-0.5 text-[13px] font-extrabold" data-when-cell>{{ $a->date_label }} <span class="text-brand-700">{{ $a->time_label }}</span></div></div>
                <div class="{{ $cell }}"><div class="text-[10px] font-bold text-slate-400">نوع الحجز</div><div class="mt-0.5 text-[13px] font-extrabold">{{ $a->user_id ? 'حجز بحساب' : 'حجز بدون حساب' }}</div></div>
                <div class="{{ $cell }}"><div class="text-[10px] font-bold text-slate-400">طريقة الدفع</div><div class="mt-0.5 text-[13px] font-extrabold">{{ $a->payment_method_label }}</div></div>
            </div>

            <div class="grid grid-cols-3 gap-2 rounded-xl bg-slate-50 p-3 text-center ring-1 ring-slate-200/60 dark:bg-navy-800 dark:ring-navy-700">
                <div><div class="text-[10px] font-bold text-slate-400">المطلوب</div><div class="mt-0.5 text-[13px] font-black">{{ $a->amount_due }} {{ $currency }}</div></div>
                <div><div class="text-[10px] font-bold text-slate-400">المدفوع</div><div class="mt-0.5 text-[13px] font-black text-emerald-700">{{ $a->paid }}</div></div>
                <div><div class="text-[10px] font-bold text-slate-400">المتبقي</div><div class="mt-0.5 text-[13px] font-black {{ $a->remaining > 0 ? 'text-rose-600' : 'text-emerald-700' }}">{{ $a->remaining }}</div></div>
            </div>

            @if ($a->payments->isNotEmpty())
                <div>
                    <div class="mb-1.5 text-[11px] font-extrabold text-slate-400">سجل المدفوعات</div>
                    <div class="overflow-hidden rounded-xl ring-1 ring-slate-200/70 dark:ring-navy-700">
                        <table class="w-full text-[12px]">
                            <thead><tr class="bg-slate-50 text-slate-500 dark:bg-navy-800"><th class="px-3 py-2 text-start font-bold">المبلغ</th><th class="px-3 py-2 text-start font-bold">الطريقة</th><th class="px-3 py-2 text-start font-bold">استلمها</th><th class="px-3 py-2 text-start font-bold">التاريخ</th></tr></thead>
                            <tbody class="divide-y divide-slate-100 dark:divide-navy-800">
                                @foreach ($a->payments->sortByDesc('id') as $p)
                                    <tr>
                                        <td class="px-3 py-2 font-extrabold">{{ $p->amount }} {{ $currency }}</td>
                                        <td class="px-3 py-2">{{ $p->method ?? '—' }}</td>
                                        <td class="px-3 py-2 text-slate-500">{{ $p->receiver?->name ?? '—' }}</td>
                                        <td class="px-3 py-2 text-slate-500">{{ $p->created_at?->format('Y/m/d H:i') ?? '—' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @endif

            @if ($a->notes)
                <div class="{{ $cell }}"><div class="text-[10px] font-bold text-slate-400">ملاحظات المريض</div><div class="mt-1 whitespace-pre-line text-[13px] leading-6">{{ $a->notes }}</div></div>
            @endif

            <form method="POST" action="{{ route('admin.appointments.staff-notes', $a) }}" class="{{ $cell }}">
                @csrf @method('PATCH')
                <div class="text-[10px] font-bold text-slate-400">ملاحظة داخلية (للموظفين بس)</div>
                <div class="mt-1.5 flex gap-2">
                    <input name="staff_notes" value="{{ $a->staff_notes }}" maxlength="500" class="input !py-2 text-[13px]" placeholder="مثال: مريض تحويل، حساسية دواء...">
                    <button class="btn btn-outline btn-sm shrink-0">حفظ</button>
                </div>
            </form>

            @if ($a->statusLogs->isNotEmpty())
                <div>
                    <div class="mb-2 text-[11px] font-extrabold text-slate-400">سجل الحالة</div>
                    <ol class="relative space-y-3 border-s-2 border-slate-200 ps-4 dark:border-navy-700">
                        @foreach ($a->statusLogs as $log)
                            <li class="relative">
                                <span class="absolute -start-[21px] top-1 h-2.5 w-2.5 rounded-full bg-brand-500 ring-4 ring-brand-500/15"></span>
                                <div class="text-[12px] font-extrabold">{{ \App\Models\Appointment::STATUS_LABELS[$log->to_status] ?? $log->to_status }}
                                    @if ($log->from_status)<span class="font-normal text-slate-400">(كان: {{ \App\Models\Appointment::STATUS_LABELS[$log->from_status] ?? $log->from_status }})</span>@endif
                                </div>
                                <div class="text-[11px] text-slate-500">{{ $log->created_at?->format('Y/m/d H:i') }} · {{ $log->actor?->name ?? ($log->actor_type === 'patient' ? 'المريض' : 'النظام') }}</div>
                            </li>
                        @endforeach
                    </ol>
                </div>
            @endif

            <div class="flex flex-wrap gap-x-4 gap-y-1 border-t border-slate-100 pt-3 text-[11px] text-slate-400 dark:border-navy-800">
                <span>اتعمل: {{ $a->created_at?->format('Y/m/d H:i') }}</span>
                @if ($a->updated_at && $a->created_at && $a->created_at->ne($a->updated_at))<span>آخر تعديل: {{ $a->updated_at->format('Y/m/d H:i') }}</span>@endif
                @if ($a->confirmed_at)<span>اتأكد: {{ $a->confirmed_at->format('Y/m/d H:i') }}</span>@endif
            </div>
        </div>
        @php
            // زرار الروشتة في نافذة التفاصيل — للدكتور صاحب الحجز (مؤكد/تم الكشف) وللمالك عرض-فقط بالإعداد
            $meModal = auth('staff')->user();
            $rxAllowedModal = \App\Support\Prescriptions::canRead() && (($meModal->isDoctor() && $a->doctor->user_id === $meModal->id && in_array($a->status, ['confirmed', 'completed'], true))
                || ($meModal->isOwner() && \App\Models\Setting::get('owner_can_view_prescriptions', '0') === '1'));
        @endphp
        <div class="mt-4 flex gap-2 border-t border-slate-100 pt-3 dark:border-navy-700">
            @if ($rxAllowedModal)
                <a href="{{ route('admin.appointments.prescription', $a) }}" class="btn btn-primary flex-1"><x-icon name="pill" class="h-4.5 w-4.5" /> الروشتة</a>
            @endif
            <button type="button" class="btn btn-outline flex-1" data-modal-close>قفل</button>
        </div>
    </div>
</div>

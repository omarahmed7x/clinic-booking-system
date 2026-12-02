@php
    $currency = \App\Models\Setting::get('currency', 'جنيه');
    $summary = $a->patient_name.' · '.$a->date_label.' '.$a->time_label;
@endphp
@php
    $cell = 'rounded-xl bg-slate-50 p-3 ring-1 ring-slate-200/60 dark:bg-navy-800 dark:ring-navy-700';
@endphp
<div>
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
                    <button class="btn btn-secondary btn-sm shrink-0">حفظ</button>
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
            <button type="button" class="btn btn-secondary flex-1" data-modal-close>قفل</button>
        </div>
    </div>

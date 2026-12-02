@php
    $currency = \App\Models\Setting::get('currency', 'جنيه');
    $summary = $a->patient_name.' · '.$a->date_label.' '.$a->time_label;
@endphp
<div>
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
                    <label class="label" for="f-date">اليوم الجديد</label>
                    <input type="date" id="f-date" name="date" data-slot-date class="input" min="{{ today()->toDateString() }}" value="{{ $a->date->toDateString() }}" required>
                </div>
                <div>
                    <label class="label">اختار الميعاد الجديد</label>
                    <div data-slot-box class="flex max-h-40 flex-wrap gap-2 overflow-y-auto text-sm"><span class="text-slate-400">اختار اليوم الأول.</span></div>
                    <input type="hidden" name="time" data-slot-time required>
                </div>
                <div class="flex gap-2 border-t border-slate-100 pt-3">
                    <button class="btn btn-primary flex-1"><x-icon name="check" class="h-4.5 w-4.5" /> تأكيد الميعاد الجديد</button>
                    <button type="button" class="btn btn-secondary" data-modal-close>رجوع</button>
                </div>
            </form>
</div>

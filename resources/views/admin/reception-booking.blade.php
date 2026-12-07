@extends('layouts.admin')
@section('title', 'حجز جديد من الاستقبال')

@section('content')
<div class="mx-auto w-full max-w-3xl">
    {{-- رأس الصفحة --}}
    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="flex items-center gap-2 text-xl font-black text-slate-900 dark:text-white"><x-icon name="plus" class="h-5 w-5 text-brand-600" /> حجز ميعاد لمريض</h1>
            <p class="mt-1 text-sm text-slate-500">الحجز من هنا بيتأكد على طول. الدفع كاش في العيادة.</p>
        </div>
        <span class="badge bg-emerald-50 text-emerald-700 ring-1 ring-emerald-100 dark:bg-emerald-500/10 dark:text-emerald-300 dark:ring-emerald-900">تأكيد فوري</span>
    </div>

    @php
        // v57: سعر المقدم المعروض = سعر الخدمة المختارة عنده (مش fee الدكتور)
        $initService = $services->firstWhere('id', (int) old('service_id')) ?? $services->first();
        $docPrices = $doctors->mapWithKeys(fn ($d) => [$d->id => $initService
            ? \App\Support\BookingRules::price($initService, $d)
            : ['amount' => null, 'state' => 'unset']]);
    @endphp
    <form method="POST" action="{{ route('admin.bookings.store') }}" class="space-y-4" data-recep data-slots-url="{{ route('booking.slots') }}">
        @csrf

        {{-- الخطوة 1: الميعاد --}}
        <section class="card">
            <div class="mb-4 flex items-center gap-2">
                <span class="grid h-7 w-7 place-items-center rounded-full bg-brand-600 text-sm font-black text-white">1</span>
                <h2 class="text-base font-extrabold text-slate-900 dark:text-white">الميعاد</h2>
            </div>
            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label class="label" for="service_id">الكشف / الخدمة</label>
                    <select id="service_id" name="service_id" class="input">
                        @foreach ($services->groupBy(fn ($s) => $s->categoryLabel()) as $group => $items)
                            <optgroup label="{{ $group }}">
                                @foreach ($items as $sv)
                                    <option value="{{ $sv->id }}" data-price="{{ $sv->price_set ? (int) $sv->price : '' }}" data-doc-prices="{{ $sv->providers->mapWithKeys(fn ($pr) => [$pr->id => $pr->pivot->price])->filter(fn ($v) => $v !== null)->toJson() }}" data-checkup="{{ $sv->isCheckup() ? '1' : '0' }}" data-req-spec="{{ $sv->requires_specialty ? '1' : '0' }}" data-price-set="{{ $sv->price_set ? '1' : '0' }}" @selected(old('service_id') == $sv->id)>{{ $sv->name }}{{ $sv->isCheckup() ? ' — حسب الدكتور' : ($sv->price_set ? ($sv->price ? ' — '.$sv->price.' جنيه' : ' — مجاني') : '') }}</option>
                                @endforeach
                            </optgroup>
                        @endforeach
                    </select>
                </div>
                <div id="specialtyWrap">
                    <label class="label" for="specialty_pick">التخصص</label>
                    <select id="specialty_pick" class="input" data-doctor-filter data-target="#doctor_id">
                        <option value="">كل التخصصات</option>
                        @foreach ($specialties as $sp)<option value="{{ $sp->id }}" @selected((string) old('specialty_id') === (string) $sp->id)>{{ $sp->name }}</option>@endforeach
                    </select>
                    <p class="mt-1.5 text-xs font-semibold text-slate-400">اختار التخصص الأول عشان تشوف دكاترته بس.</p>
                </div>
                <div class="sm:col-span-2" id="doctorWrap">
                    <label class="label" for="doctor_id">الدكتور</label>
                    <select id="doctor_id" name="doctor_id" class="input" required>
                        <option value="">اختار الدكتور</option>
                        @foreach ($doctors as $d)<option value="{{ $d->id }}" data-fee="{{ $d->fee }}" data-name="{{ $d->displayName() }}" data-specialty-id="{{ $d->specialties->pluck('id')->implode(' ') }}" data-services="{{ $d->services->pluck('id')->implode(' ') }}" @selected(old('doctor_id', null) == $d->id)>{{ $d->displayName() }}@if (($docPrices[$d->id]['state'] ?? 'unset') === 'paid') — {{ (int) $docPrices[$d->id]['amount'] }} {{ __('جنيه') }}@elseif (($docPrices[$d->id]['state'] ?? 'unset') === 'free') — {{ __('مجاني') }}@endif</option>@endforeach
                    </select>
                    @error('doctor_id')<p class="err">{{ $message }}</p>@enderror
                </div>
                <div class="sm:col-span-2 hidden" id="reexamWrap">
                    <label class="label" for="previous_code">كود الكشف السابق</label>
                    <input id="previous_code" name="previous_code" dir="ltr" class="input text-end" value="{{ old('previous_code') }}" placeholder="ABC123" autocomplete="off">
                    <p class="mt-1.5 text-xs font-semibold text-slate-400">اكتب كود الكشف السابق — لازم يكون «تم الكشف» وفي مدة الصلاحية.</p>
                    @error('previous_code')<p class="err">{{ $message }}</p>@enderror
                </div>
                <div class="sm:col-span-2" data-price-box data-currency="{{ \App\Models\Setting::get('currency', 'جنيه') }}">
                    <label class="label">السعر المستحق</label>
                    <div class="flex items-center gap-2 rounded-xl bg-brand-50 px-4 py-2.5 text-sm font-extrabold text-brand-800 ring-1 ring-brand-100 dark:bg-brand-500/10 dark:text-brand-200 dark:ring-brand-500/30">
                        <x-icon name="wallet" class="h-4.5 w-4.5" />
                        <span data-price-out>—</span>
                        <span class="text-xs font-semibold opacity-70">(يتحدد من الخدمة والدكتور)</span>
                    </div>
                </div>
                <div class="sm:col-span-2">
                    <label class="label" for="date">اليوم</label>
                    <input type="date" id="date" name="date" value="{{ old('date', today()->toDateString()) }}" min="{{ today()->toDateString() }}" class="input sm:max-w-xs" required>
                    @error('date')<p class="err">{{ $message }}</p>@enderror
                </div>
                <div class="sm:col-span-2">
                    <label class="label">الميعاد المتاح</label>
                    <div id="slotsBox" class="slots-box" aria-live="polite">اختار الدكتور واليوم الأول.</div>
                    <input type="hidden" name="time" id="timeInput" value="{{ old('time') }}">
                    @error('time')<p class="err">{{ $message }}</p>@enderror
                </div>
            </div>
        </section>

        {{-- الخطوة 2: بيانات المريض --}}
        <section class="card">
            <div class="mb-4 flex items-center gap-2">
                <span class="grid h-7 w-7 place-items-center rounded-full bg-brand-600 text-sm font-black text-white">2</span>
                <h2 class="text-base font-extrabold text-slate-900 dark:text-white">بيانات المريض</h2>
            </div>
            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label class="label" for="patient_name">اسم المريض</label>
                    <input id="patient_name" name="patient_name" value="{{ old('patient_name', null) }}" class="input" required>
                    @error('patient_name')<p class="err">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="label" for="patient_phone">موبايل المريض</label>
                    <input id="patient_phone" name="patient_phone" value="{{ old('patient_phone', null) }}" dir="ltr" class="input text-right" placeholder="01012345678" required>
                    @error('patient_phone')<p class="err">{{ $message }}</p>@enderror
                </div>
                <div class="sm:col-span-2">
                    <label class="label" for="staff_notes">ملاحظة داخلية <span class="font-normal text-slate-400">(بيشوفها الموظفين بس)</span></label>
                    <input id="staff_notes" name="staff_notes" value="{{ old('staff_notes') }}" class="input" placeholder="مثال: مريض تحويل من د. سمير">
                    @error('staff_notes')<p class="err">{{ $message }}</p>@enderror
                </div>
            </div>
        </section>

        {{-- الأزرار --}}
        <div class="flex flex-wrap items-center gap-3">
            <button class="btn btn-primary"><x-icon name="check" class="h-5 w-5" /> تأكيد الحجز</button>
            <a href="{{ route('admin.dashboard') }}" class="btn btn-secondary">رجوع</a>
        </div>
    </form>
</div>

<script nonce="{{ request()->attributes->get('csp_nonce') }}">
    // v53: وضع الخدمة (تخصص/دكتور مطلوبين، إعادة كشف) — نفس عناصر الصفحة، إظهار وإخفاء بس
    (function () {
        const cfg = @json($serviceConfig);
        const sel = document.getElementById('service_id');
        const specWrap = document.getElementById('specialtyWrap');
        const specSel = document.getElementById('specialty_pick');
        const docWrap = document.getElementById('doctorWrap');
        const docSel = document.getElementById('doctor_id');
        const reexamWrap = document.getElementById('reexamWrap');
        if (!sel) return;
        function apply() {
            const c = cfg[sel.value] || { spec: false, doc: true, reexam: false, specialties: [] };
            if (specWrap) specWrap.classList.toggle('hidden', !c.spec);
            if (specSel) {
                // v55: خانة «اختار التخصص» بتفضل ظاهرة ومتاحة دايمًا، وعنوانها بيتغيّر في app.js
                Array.from(specSel.options).forEach((o) => {
                    if (!o.value) return;
                    const ok = !c.specialties || !c.specialties.length || c.specialties.map(Number).includes(Number(o.value));
                    o.hidden = !ok; o.disabled = !ok;
                });
                if (specSel.value && specSel.selectedOptions[0] && specSel.selectedOptions[0].disabled) specSel.value = '';
            }
            if (docWrap) docWrap.classList.toggle('hidden', !c.doc);
            if (docSel) { docSel.required = !!c.doc; if (!c.doc) docSel.value = ''; }
            if (reexamWrap) reexamWrap.classList.toggle('hidden', !c.reexam);
            // نعيد فلترة الدكاترة بنفس فلتر app.js
            if (specSel) specSel.dispatchEvent(new Event('change', { bubbles: true }));
        }
        sel.addEventListener('change', apply);
        apply();
    })();
</script>
@endsection

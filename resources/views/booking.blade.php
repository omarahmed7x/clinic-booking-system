@extends('layouts.app')
@section('title', 'احجز ميعاد - '.config('clinic.name'))
@section('inline_errors', true)

@section('content')
<div class="mx-auto max-w-3xl px-4 py-10 sm:py-14">
    <div class="text-center">
        <span class="badge bg-brand-50 text-brand-700 ring-1 ring-brand-100"><x-icon name="calendar-check" class="h-4 w-4" /> {{ __('حجز أونلاين') }}</span>
        <h1 class="mt-3 text-3xl font-black text-slate-900">{{ __('احجز ميعادك') }}</h1>
        <p class="mt-2 text-slate-500">{{ __('اختار الدكتور واليوم والميعاد المتاح — الحجز بيفضل قيد الانتظار لحد ما العيادة تأكده.') }}</p>
    </div>

    @guest('web')
        <div class="mt-6 flex items-start gap-3 rounded-2xl bg-gradient-to-l from-brand-50 to-cyan-50 p-4 ring-1 ring-brand-100">
            <x-icon name="info" class="mt-0.5 h-5 w-5 shrink-0 text-brand-600" />
            <div class="text-sm leading-7 text-brand-900">
                {{ __('بتحجز') }} <b>{{ __('كزائر') }}</b> {{ __('— كده كده حجزك هيتسجل وهيتأكد من العيادة.
                الأفضل') }} <a href="{{ route('register') }}" class="font-extrabold text-brand-700 underline decoration-brand-300 underline-offset-4 hover:text-brand-800">{{ __('تعمل حساب مجاني') }}</a>
                {{ __('عشان تتابع حجوزاتك وتاريخك في العيادة ويوصلك إشعار بكل تحديث.') }}
            </div>
        </div>
    @endguest

    {{-- شريط التقدّم: بيتلوّن حسب اللي اختاره المريض (aria-live للقارئ) --}}
    <ol class="mt-6 grid grid-cols-4 gap-1 rounded-2xl bg-white/95 p-2 text-center text-[11px] font-bold text-slate-400 shadow-sm ring-1 ring-slate-200 sm:text-xs" id="bookingSteps" aria-label="{{ __('خطوات الحجز') }}">
        @foreach (['الدكتور', 'اليوم', 'الوقت', 'بياناتك'] as $i => $s)
            <li data-step="{{ $i }}" class="rounded-xl px-1 py-1.5 transition"><span class="step-n me-1 inline-grid h-5 w-5 place-items-center rounded-full bg-slate-100 text-[10px]">{{ $i + 1 }}</span>{{ $s }}</li>
        @endforeach
    </ol>
    <span class="sr-only" aria-live="polite" id="stepsLive"></span>

    <form method="POST" action="{{ route('booking.store') }}" id="bookingForm" class="mt-5 space-y-5">
        {{-- مصيدة بوتات: خانة مخفية عن الناس، أي حد يملأها بيترفض --}}
        <div class="hidden" aria-hidden="true"><label for="website">موقع</label><input id="website" name="website" tabindex="-1" autocomplete="off"></div>
        @csrf
        <input type="hidden" name="time" id="timeInput" value="{{ old('time', $presetTime) }}">

        {{-- 1. الدكتور --}}
        <div class="card">
            <div class="mb-4 flex items-center gap-3 font-extrabold text-slate-900">
                <span class="grid h-8 w-8 place-items-center rounded-xl bg-gradient-to-br from-brand-500 to-brand-700 text-sm text-white shadow-md shadow-brand-600/25">1</span>
                {{ __('اختار الدكتور') }}
            </div>
            {{-- الترتيب المطلوب: الكشف/الخدمة ← التخصص ← الدكتور --}}
            <div class="mb-4 grid gap-3 sm:grid-cols-2">
                <div>
                    <label class="label" for="service_id">{{ __('الكشف / الخدمة') }}</label>
                    <select id="service_id" name="service_id" class="input">
                        @foreach ($services->groupBy(fn ($s) => $s->categoryLabel()) as $group => $items)
                            <optgroup label="{{ $group }}">
                                @foreach ($items as $s)
                                    <option value="{{ $s->id }}" data-price="{{ $s->price_set ? (int) $s->price : '' }}" data-doc-prices="{{ $s->providers->mapWithKeys(fn ($pr) => [$pr->id => $pr->pivot->price])->filter(fn ($v) => $v !== null)->toJson() }}" data-checkup="{{ $s->isCheckup() ? '1' : '0' }}" data-req-spec="{{ $s->requires_specialty ? '1' : '0' }}" data-price-set="{{ $s->price_set ? '1' : '0' }}" @selected(old('service_id', $selectedService) == $s->id)>{{ $s->name }}{{ $s->isCheckup() ? ' - حسب الدكتور' : ($s->price_set ? ($s->price ? ' - '.$s->price.' جنيه' : ' - مجاني') : '') }}</option>
                                @endforeach
                            </optgroup>
                        @endforeach
                    </select>
                    <div class="mt-2 flex items-center gap-2 rounded-xl bg-brand-50 px-3 py-2 text-xs font-extrabold text-brand-800 ring-1 ring-brand-100 dark:bg-brand-500/10 dark:text-brand-200 dark:ring-brand-500/30"
                         data-price-box data-currency="{{ __('جنيه') }}">
                        <x-icon name="wallet" class="h-4 w-4" />
                        <span>{{ __('السعر المستحق') }}:</span>
                        <span data-price-out>—</span>
                    </div>
                </div>
                <div id="specialtyWrap">
                    <label class="label" for="specialty_pick">{{ __('التخصص') }}</label>
                    <select id="specialty_pick" name="specialty_id" class="input" data-doctor-filter>
                        <option value="">{{ __('كل التخصصات') }}</option>
                        @foreach ($specialties as $sp)
                            <option value="{{ $sp->id }}" @selected((string) old('specialty_id') === (string) $sp->id)>{{ $sp->name }}</option>
                        @endforeach
                    </select>
                    <p class="mt-1.5 text-xs font-semibold text-slate-400">{{ __('اختار التخصص وهتشوف دكاترته بس تحت.') }}</p>
                </div>
            </div>

            {{-- إعادة الكشف: كود الحجز السابق (بيظهر بس لما الخدمة تكون إعادة كشف) --}}
            <div class="mb-4 hidden" id="reexamWrap">
                <label class="label" for="previous_code">{{ __('كود الكشف السابق') }}</label>
                <input id="previous_code" name="previous_code" dir="ltr" class="input text-end" value="{{ old('previous_code') }}" placeholder="ABC123" autocomplete="off">
                <p class="mt-1 text-xs font-semibold text-slate-400" id="reexamHint">{{ __('اكتب كود الحجز السابق — هنتأكد إنه مؤهل ونوجّهك لنفس الدكتور.') }}</p>
                @error('previous_code') <p class="err"><x-icon name="warning" class="h-4 w-4" /> {{ $message }}</p> @enderror
            </div>

            <div id="doctorWrap">
            @php
                // v57: سعر الكارت = سعر الخدمة المختارة عند المقدم ده (مش fee الدكتور)
                $initService = $services->firstWhere('id', (int) old('service_id', $selectedService)) ?? $services->first();
                $docPrices = $doctors->mapWithKeys(fn ($d) => [$d->id => $initService
                    ? \App\Support\BookingRules::price($initService, $d)
                    : ['amount' => null, 'state' => 'unset']]);
            @endphp
            <div class="grid gap-3 sm:grid-cols-2" id="doctorGrid">
                @foreach ($doctors as $doctor)
                    <label class="doctor-card cursor-pointer" @if ($loop->index >= 6) data-extra @endif data-specialty="{{ $doctor->specialty }}" data-specialty-id="{{ $doctor->specialties->pluck('id')->implode(' ') }}" data-services="{{ $doctor->services->pluck('id')->implode(' ') }}">
                        <input type="radio" name="doctor_id" value="{{ $doctor->id }}" data-fee="{{ (int) $doctor->fee }}" data-doctor-radio class="peer peer-toggle"
                            @checked(old('doctor_id', $selectedDoctor) == $doctor->id)>
                        <div class="flex items-center gap-3 rounded-2xl border-2 border-slate-200 p-3.5 transition peer-checked:border-brand-600 peer-checked:bg-brand-50/60 peer-checked:shadow-md peer-checked:shadow-brand-600/10 hover:border-brand-300">
                            @if ($doctor->photo_url)
                                <img src="{{ $doctor->photo_url }}" alt="" width="48" height="48" loading="lazy" class="h-12 w-12 shrink-0 rounded-full object-cover">
                            @else
                                <span class="dcol-{{ $doctor->id }} grid h-12 w-12 shrink-0 place-items-center rounded-full text-lg font-black text-white">{{ $doctor->initial }}</span>
                            @endif
                            <span>
                                <span class="block font-bold text-slate-900">{{ $doctor->name }}</span>
                                <span class="mt-0.5 block text-xs font-semibold text-slate-500">{{ $doctor->specialty }}<span data-doc-price-wrap @if (($docPrices[$doctor->id]['state'] ?? 'unset') === 'unset') hidden @endif> · <span data-doc-price="{{ $doctor->id }}" data-fee="{{ (int) $doctor->fee }}">@if (($docPrices[$doctor->id]['state'] ?? 'unset') === 'free'){{ __('مجاني') }}@elseif (($docPrices[$doctor->id]['state'] ?? 'unset') === 'paid'){{ (int) $docPrices[$doctor->id]['amount'] }} {{ __('جنيه') }}@endif</span></span></span>
                            </span>
                        </div>
                    </label>
                @endforeach
            </div>
            @if ($doctors->count() > 6)
                <p class="mt-4 text-center text-slate-500" data-more-hint>{{ __('أكيد في دكاترة تانيين تقدر تشوفهم وانت بتحجز') }}</p>
            @endif
            <p class="mt-3 hidden rounded-xl bg-amber-50 px-3 py-2 text-xs font-bold text-amber-800 ring-1 ring-amber-200 dark:bg-amber-500/10 dark:text-amber-200 dark:ring-amber-500/30" data-doctor-empty hidden>{{ __('مفيش دكاترة متاحين في التخصص ده دلوقتي — جرّب تخصص تاني.') }}</p>
            </div>
            @error('doctor_id') <p class="err"><x-icon name="warning" class="h-4 w-4" /> {{ __('اختار دكتور') }}</p> @enderror
        </div>

        {{-- 2. اليوم: شريط أيام سريع + اختيار يوم بعيد --}}
        <div class="card">
            <div class="mb-4 flex items-center gap-3 font-extrabold text-slate-900">
                <span class="grid h-8 w-8 place-items-center rounded-xl bg-gradient-to-br from-brand-500 to-brand-700 text-sm text-white shadow-md shadow-brand-600/25">2</span>
                {{ __('اختار اليوم') }}
            </div>
            <div class="-mx-1 flex gap-2 overflow-x-auto px-1 pb-2" data-day-strip="#dateInput" data-days-url="{{ route('booking.days') }}">
                @foreach ($dayStates as $ds)
                    <button type="button" class="day-pick" data-day="{{ $ds['date'] }}" @disabled($ds['state'] !== 'open')
                        aria-pressed="{{ old('date', $presetDate) === $ds['date'] ? 'true' : 'false' }}"
                        @if($ds['state'] !== 'open') data-tip="{{ $ds['label'] }}" @endif>
                        <span class="day-pick-name">{{ \App\Models\WorkingHour::DAYS[$ds['day']] }}</span>
                        <span class="day-pick-num">{{ \Carbon\Carbon::parse($ds['date'])->day }}</span>
                        <span class="text-[10px] font-semibold opacity-70">{{ \Carbon\Carbon::parse($ds['date'])->locale('ar')->isoFormat('MMM') }}</span>
                        <span class="day-pick-state">{{ $ds['state'] === 'open' ? '' : $ds['label'] }}</span>
                    </button>
                @endforeach
            </div>
            <div class="mt-2 flex items-center gap-2">
                <span class="text-xs font-bold text-slate-400">{{ __('يوم تاني؟') }}</span>
                <input type="date" name="date" id="dateInput" aria-label="{{ __('اليوم') }}" class="input !w-auto !px-3" value="{{ old('date', $presetDate) }}"
                    min="{{ now()->toDateString() }}" max="{{ $maxDate }}">
            </div>
            @error('date') <p class="err"><x-icon name="warning" class="h-4 w-4" /> {{ $message }}</p> @enderror
        </div>

        {{-- 3. الميعاد --}}
        <div class="card">
            <div class="mb-4 flex items-center gap-3 font-extrabold text-slate-900">
                <span class="grid h-8 w-8 place-items-center rounded-xl bg-gradient-to-br from-brand-500 to-brand-700 text-sm text-white shadow-md shadow-brand-600/25">3</span>
                {{ __('اختار الميعاد المتاح') }}
            </div>
            <div id="slotsBox" class="flex flex-wrap gap-2 text-sm text-slate-500">{{ __('اختار الدكتور واليوم الأول لعرض المواعيد المتاحة.') }}</div>
            @error('time') <p class="err"><x-icon name="warning" class="h-4 w-4" /> {{ $message }}</p> @enderror
        </div>

        {{-- 4. بياناتك --}}
        <div class="card space-y-4">
            <div class="flex items-center gap-3 font-extrabold text-slate-900">
                <span class="grid h-8 w-8 place-items-center rounded-xl bg-gradient-to-br from-brand-500 to-brand-700 text-sm text-white shadow-md shadow-brand-600/25">4</span>
                {{ __('بيانات المريض') }}
            </div>
            @auth('web')
                <p class="-mt-2 flex items-center gap-1.5 text-xs font-semibold text-slate-400"><x-icon name="check-circle" class="h-4 w-4 text-emerald-500" /> {{ __('بياناتك متعبية من حسابك — غيّرها لو الحجز لشخص تاني.') }}</p>
            @endauth
            <div>
                <label class="label" for="patient_name">{{ __('الاسم بالكامل') }}</label>
                <input id="patient_name" name="patient_name" class="input" value="{{ old('patient_name', $user?->name) }}" required placeholder="{{ __('مثال: أحمد محمد علي') }}">
                @error('patient_name') <p class="err"><x-icon name="warning" class="h-4 w-4" /> {{ $message }}</p> @enderror
            </div>
            <div>
                <label class="label" for="patient_phone">{{ __('رقم الموبايل') }}</label>
                <input id="patient_phone" name="patient_phone" dir="ltr" inputmode="tel" placeholder="01012345678" class="input text-end" value="{{ old('patient_phone', $user?->phone) }}" required>
                @error('patient_phone') <p class="err"><x-icon name="warning" class="h-4 w-4" /> {{ $message }}</p> @enderror
            </div>
            @unless ($user)
            @php($emailRequired = \App\Support\Otp::enabled() && \App\Support\Otp::channel() === 'email')
            <div>
                <label class="label" for="patient_email">الإيميل {{ $emailRequired ? '' : '(اختياري)' }}</label>
                <input id="patient_email" type="email" name="patient_email" dir="ltr" inputmode="email" autocomplete="email" placeholder="name@example.com" class="input text-end" value="{{ old('patient_email') }}" @required($emailRequired)>
                <p class="mt-1 text-xs text-slate-500">{{ $emailRequired ? 'هيوصلك عليه كود تأكيد الحجز.' : 'لو كتبته هيوصلك تأكيد الحجز وتذكير بالميعاد.' }}</p>
                @error('patient_email') <p class="err"><x-icon name="warning" class="h-4 w-4" /> {{ $message }}</p> @enderror
            </div>
            @endunless
            <div>
                <label class="label" for="notes">{{ __('ملاحظات للدكتور (اختياري)') }}</label>
                <textarea id="notes" name="notes" rows="3" class="input" placeholder="{{ __('أي حاجة تحب الدكتور يعرفها قبل الكشف') }}">{{ old('notes') }}</textarea>
                @error('notes') <p class="err"><x-icon name="warning" class="h-4 w-4" /> {{ $message }}</p> @enderror
            </div>
        </div>

        {{-- الدفع كاش عند الزيارة بس --}}
        <p class="flex items-center gap-2 rounded-2xl bg-slate-50 px-4 py-3 text-sm font-bold text-slate-600 dark:bg-slate-800/60 dark:text-slate-300"><x-icon name="wallet" class="h-4.5 w-4.5 text-emerald-600" /> {{ __('الدفع كاش في العيادة عند الزيارة.') }}</p>

        <div>
            <label class="flex cursor-pointer items-start gap-2.5 rounded-2xl bg-slate-50 px-4 py-3 text-sm font-bold text-slate-600 dark:bg-slate-800/60 dark:text-slate-300">
                <input type="checkbox" name="privacy" value="1" class="mt-0.5 h-4 w-4 rounded border-slate-300 text-brand-600" @checked(old('privacy'))>
                <span>{{ __('أوافق على') }} <a href="{{ route('privacy') }}" target="_blank" class="text-brand-600 underline">{{ __('سياسة الخصوصية والشروط') }}</a>{{ __('، وإن بياناتي (الاسم والموبايل) تتخزن عند العيادة لغرض إدارة الحجز.') }}</span>
            </label>
            @error('privacy') <p class="err mt-1"><x-icon name="warning" class="h-4 w-4" /> {{ $message }}</p> @enderror
        </div>

        <button class="btn btn-primary btn-lg w-full" id="submitBtn">
            <x-icon name="check" class="h-5 w-5" /> {{ __('تأكيد الحجز') }}
        </button>
        <p class="flex items-center justify-center gap-1.5 text-center text-xs font-semibold text-slate-400">
            <x-icon name="shield" class="h-4 w-4" /> {{ __('بياناتك محمية ومشفّرة ولا تُعرض لأي جهة خارج العيادة') }}
        </p>
    </form>
</div>

<script nonce="{{ request()->attributes->get('csp_nonce') }}">
    const slotsUrl = @json(route('booking.slots'));
    const box = document.getElementById('slotsBox');
    const timeInput = document.getElementById('timeInput');
    const dateInput = document.getElementById('dateInput');
    const doctorRadios = document.querySelectorAll('input[name=doctor_id]');
    // v53: إعدادات الخدمة (تخصص/دكتور مطلوبين، إعادة كشف، سعر، مدة)
    const serviceCfg = @json($serviceConfig);
    const reexamUrl = @json(route('booking.reexam'));
    const serviceSel = document.getElementById('service_id');
    const specWrap = document.getElementById('specialtyWrap');
    const specSel = document.getElementById('specialty_pick');
    const doctorWrap = document.getElementById('doctorWrap');
    const reexamWrap = document.getElementById('reexamWrap');
    const cfgNow = () => serviceCfg[serviceSel ? serviceSel.value : ''] || { spec: false, doc: true, reexam: false, specialties: [], providers: [] };

    function selectedDoctor() {
        const r = document.querySelector('input[name=doctor_id]:checked');
        return r ? r.value : null;
    }

    let slotsCtl = null; // نلغي طلب المواعيد القديم لو المريض غيّر اختياره بسرعة
    async function loadSlots(keepTime = false) {
        const doctor = selectedDoctor();
        const date = dateInput.value;
        const cfg = cfgNow();
        if (!keepTime) timeInput.value = '';
        if (!date) return;
        // الخدمة اللي مش طالبة دكتور: المواعيد بتتحسب على وحدة العيادة من السيرفر
        if (!doctor && cfg.doc) return;

        box.innerHTML = '<div class="skeleton h-9 w-24"></div>'.repeat(6);
        slotsCtl?.abort(); slotsCtl = new AbortController();
        let slots;
        try {
            const guard = withTimeout(8000);
            const q = `doctor_id=${doctor || ''}&service_id=${serviceSel ? serviceSel.value : ''}&date=${date}`;
            const res = await fetch(`${slotsUrl}?${q}`, { headers: { Accept: 'application/json' }, signal: guard.signal });
            ({ slots } = await res.json());
            guard.done();
        } catch (err) { if (err.name !== 'AbortError') box.textContent = 'حصلت مشكلة في تحميل المواعيد. حاول تاني.'; return; }

        if (!slots.length) {
            box.innerHTML = '<span class="flex items-center gap-2 rounded-xl bg-amber-50 px-4 py-3 font-semibold text-amber-800 ring-1 ring-amber-200">مفيش مواعيد متاحة في اليوم ده، جرّب يوم تاني.</span>';
            return;
        }
        box.innerHTML = '';
        slots.forEach(s => {
            const b = document.createElement('button');
            b.type = 'button';
            b.textContent = s.label;
            b.dataset.value = s.value;
            b.className = 'slot rounded-xl border-2 border-slate-200 bg-white px-4 py-2 font-bold text-slate-700 transition hover:border-brand-400 hover:text-brand-700';
            b.onclick = () => pick(b);
            box.appendChild(b);
            if (keepTime && timeInput.value === s.value) pick(b);
        });
    }

    function pick(btn) {
        document.querySelectorAll('.slot').forEach(x => x.classList.remove('!border-brand-600', '!bg-brand-600', '!text-white', 'shadow-lg'));
        btn.classList.add('!border-brand-600', '!bg-brand-600', '!text-white', 'shadow-lg');
        timeInput.value = btn.dataset.value;
        document.getElementById('bookingForm').dispatchEvent(new Event('change'));
    }

    // v7: شريط الأيام بيتبني حسب الدكتور المختار (إجازة الدكتور / العيادة مغلقة / مكتمل)
    const strip = document.querySelector('[data-day-strip]');
    const esc = (t) => { const d = document.createElement('div'); d.textContent = t; return d.innerHTML; };
    // مهلة قصوى لأي طلب: مفيش صفحة تفضل «بتحمّل» للأبد (عمر 3:46 م)
    const withTimeout = (ms) => {
        const ctl = new AbortController();
        const t = setTimeout(() => ctl.abort(), ms);
        return { signal: ctl.signal, done: () => clearTimeout(t) };
    };
    async function refreshDays() {
        if (!strip || !strip.dataset.daysUrl) return;
        const doctor = selectedDoctor();
        const cfg = cfgNow();
        // مفيش دكتور مختار والخدمة بتطلب دكتور؟ الشريط متولّد من السيرفر أصلًا — مفيش داعي لأي طلب
        if (!doctor && cfg.doc) return;
        const guard = withTimeout(8000);
        let days;
        try {
            const res = await fetch(`${strip.dataset.daysUrl}?doctor_id=${doctor || ''}&service_id=${serviceSel ? serviceSel.value : ''}`, { headers: { Accept: 'application/json' }, signal: guard.signal });
            ({ days } = await res.json());
        } catch (err) {
            return; // الشريط القديم بيفضل زي ما هو، مفيش تعليق للصفحة
        } finally { guard.done(); }
        const current = dateInput.value;
        let stillOpen = false;
        strip.innerHTML = '';
        days.forEach(d => {
            const b = document.createElement('button');
            b.type = 'button';
            b.className = 'day-pick';
            b.dataset.day = d.date;
            b.disabled = d.state !== 'open';
            b.setAttribute('aria-pressed', current === d.date ? 'true' : 'false');
            if (d.state !== 'open') b.setAttribute('data-tip', d.label);
            b.innerHTML = `<span class="day-pick-name">${esc(d.day_name)}</span><span class="day-pick-num">${d.num}</span><span class="text-[10px] font-semibold opacity-70">${esc(d.month)}</span><span class="day-pick-state">${d.state === 'open' ? '' : esc(d.label)}</span>`;
            strip.appendChild(b);
            if (current === d.date && d.state === 'open') stillOpen = true;
        });
        // لو اليوم المختار بقى مش متاح للدكتور ده، امسحه
        if (current && !stillOpen) { dateInput.value = ''; timeInput.value = ''; box.textContent = 'اختار الدكتور واليوم الأول لعرض المواعيد المتاحة.'; }
    }

    // v53: الخدمة بتحدد الخطوات: تخصص؟ دكتور؟ إعادة كشف؟ — نفس العناصر، بس إظهار/إخفاء
    function applyServiceMode(initial = false) {
        const cfg = cfgNow();

        // التخصص: يظهر بس لو الخدمة طالباه، والتخصصات المرتبطة بالخدمة بس
        if (specWrap) specWrap.classList.toggle('hidden', !cfg.spec);
        if (specSel) {
            specSel.required = !!cfg.spec;
            // v55: خانة «اختار التخصص» بتفضل ظاهرة ومتاحة دايمًا، وعنوانها بيتغيّر في app.js
            Array.from(specSel.options).forEach(o => {
                if (!o.value) return;
                const ok = !cfg.specialties || !cfg.specialties.length || cfg.specialties.map(Number).includes(Number(o.value));
                o.hidden = !ok; o.disabled = !ok;
            });
            if (specSel.value && specSel.selectedOptions[0] && specSel.selectedOptions[0].disabled) specSel.value = '';
        }

        // الدكتور: يختفي خالص لو الخدمة مش طالباه (مش بنعرض دكاترة عشوائيين)
        if (doctorWrap) doctorWrap.classList.toggle('hidden', !cfg.doc);
        if (!cfg.doc) {
            doctorRadios.forEach(r => { r.checked = false; });
            if (timeInput) timeInput.value = '';
        }

        // إعادة الكشف: كود الحجز السابق
        if (reexamWrap) reexamWrap.classList.toggle('hidden', !cfg.reexam);

        // إعادة فلترة الكروت بنفس فلتر التخصص الموجود في app.js
        if (specSel) specSel.dispatchEvent(new Event('change', { bubbles: true }));
        if (!initial) { refreshDays(); loadSlots(); }
    }

    // التحقق من كود الكشف السابق: بيوجّه المريض لنفس الدكتور بدل ما نعرضله كل الدكاترة
    let reexamCtl = null;
    async function checkReexam() {
        const codeEl = document.getElementById('previous_code');
        const phoneEl = document.getElementById('patient_phone');
        const hint = document.getElementById('reexamHint');
        const code = (codeEl ? codeEl.value : '').trim();
        const phone = (phoneEl ? phoneEl.value : '').trim();
        if (!code || !phone) return;
        reexamCtl?.abort(); reexamCtl = new AbortController();
        try {
            const res = await fetch(`${reexamUrl}?code=${encodeURIComponent(code)}&phone=${encodeURIComponent(phone)}`, { headers: { Accept: 'application/json' }, signal: reexamCtl.signal });
            const d = await res.json();
            if (hint) {
                hint.textContent = d.ok ? `هيتم توجيهك لـ ${d.doctor_name} (آخر كشف ${d.date}).` : (d.reason || '');
                hint.classList.toggle('text-emerald-600', !!d.ok);
                hint.classList.toggle('text-amber-700', !d.ok);
            }
            if (d.ok && d.doctor_id) {
                const r = document.querySelector(`input[name=doctor_id][value="${d.doctor_id}"]`);
                if (r) { r.checked = true; r.dispatchEvent(new Event('change', { bubbles: true })); }
            }
        } catch (err) { /* الشكوى بتظهر من السيرفر وقت التأكيد */ }
    }
    document.getElementById('previous_code')?.addEventListener('change', checkReexam);
    document.getElementById('patient_phone')?.addEventListener('change', checkReexam);
    if (serviceSel) serviceSel.addEventListener('change', () => applyServiceMode());

    doctorRadios.forEach(r => r.addEventListener('change', () => { refreshDays(); loadSlots(); }));
    dateInput.addEventListener('change', () => loadSlots());
    document.getElementById('bookingForm').addEventListener('submit', e => {
        if (!timeInput.value) {
            e.preventDefault();
            box.scrollIntoView({ behavior: 'smooth', block: 'center' });
            box.insertAdjacentHTML('beforeend', '<p class="err w-full">اختار ميعاد الأول</p>');
        }
    });
    // شريط التقدّم
    const stepEls = document.querySelectorAll('#bookingSteps [data-step]');
    function updateSteps() {
        const f = document.getElementById('bookingForm');
        const done = [!!selectedDoctor() || !cfgNow().doc, !!dateInput.value, !!timeInput.value, !!(f.patient_name?.value && f.patient_phone?.value)];
        let current = done.findIndex((d) => !d); if (current < 0) current = 3;
        stepEls.forEach((el, i) => {
            el.classList.toggle('text-brand-700', i === current && !done[i]);
            el.classList.toggle('bg-brand-50', i === current && !done[i]);
            el.classList.toggle('text-emerald-600', done[i]);
            el.querySelector('.step-n').textContent = done[i] ? '✓' : String(i + 1);
        });
        document.getElementById('stepsLive').textContent = done.every(Boolean) ? 'كل الخطوات اكتملت' : `الخطوة ${current + 1} من 4`;
    }
    ['change', 'input', 'click'].forEach((ev) => document.getElementById('bookingForm').addEventListener(ev, () => setTimeout(updateSteps, 0)));
    updateSteps();
    applyServiceMode(true); // وضع الخدمة أول (تخصص/دكتور/إعادة كشف)
    refreshDays(); loadSlots(true); // لو الصفحة رجعت بأخطاء، نرجّع الاختيارات

    // فلتر التخصص بقى في app.js (data-doctor-filter) عشان يشتغل في الموقع والاستقبال بنفس الكود
</script>
@endsection

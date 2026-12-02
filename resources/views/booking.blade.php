@extends('layouts.app')
@section('title', 'احجز ميعاد - '.config('clinic.name'))
@section('inline_errors', true)

@section('content')
<div class="mx-auto max-w-3xl px-4 py-10 sm:py-14">
    <div class="text-center">
        <span class="badge bg-brand-50 text-brand-700 ring-1 ring-brand-100"><x-icon name="calendar-check" class="h-4 w-4" /> حجز أونلاين</span>
        <h1 class="mt-3 text-3xl font-black text-slate-900">احجز ميعادك</h1>
        <p class="mt-2 text-slate-500">اختار الدكتور واليوم والميعاد المتاح — الحجز بيفضل قيد الانتظار لحد ما العيادة تأكده.</p>
    </div>

    @guest('web')
        <div class="mt-6 flex items-start gap-3 rounded-2xl bg-gradient-to-l from-brand-50 to-cyan-50 p-4 ring-1 ring-brand-100">
            <x-icon name="info" class="mt-0.5 h-5 w-5 shrink-0 text-brand-600" />
            <div class="text-sm leading-7 text-brand-900">
                بتحجز <b>كزائر</b> — كده كده حجزك هيتسجل وهيتأكد من العيادة.
                الأفضل <a href="{{ route('register') }}" class="font-extrabold text-brand-700 underline decoration-brand-300 underline-offset-4 hover:text-brand-800">تعمل حساب مجاني</a>
                عشان تتابع حجوزاتك وتاريخك في العيادة ويوصلك إشعار بكل تحديث.
            </div>
        </div>
    @endguest

    <form method="POST" action="{{ route('booking.store') }}" id="bookingForm" class="mt-8 space-y-5">
        @csrf
        <input type="hidden" name="time" id="timeInput" value="{{ old('time', $presetTime) }}">

        {{-- 1. الدكتور --}}
        <div class="card">
            <div class="mb-4 flex items-center gap-3 font-extrabold text-slate-900">
                <span class="grid h-8 w-8 place-items-center rounded-xl bg-gradient-to-br from-brand-500 to-brand-700 text-sm text-white shadow-md shadow-brand-600/25">1</span>
                اختار الدكتور
            </div>
            @if ($specialties->count() > 1)
                <div class="mb-4 flex flex-wrap gap-2" id="specialtyFilter">
                    <button type="button" data-spec="" class="spec-chip rounded-full bg-brand-600 px-4 py-1.5 text-xs font-bold text-white ring-2 ring-brand-600">الكل</button>
                    @foreach ($specialties as $sp)
                        <button type="button" data-spec="{{ $sp->name }}" class="spec-chip rounded-full bg-white px-4 py-1.5 text-xs font-bold text-slate-600 ring-1 ring-slate-200 transition hover:ring-brand-300">{{ $sp->name }}</button>
                    @endforeach
                </div>
            @endif
            <div class="grid gap-3 sm:grid-cols-2" id="doctorGrid">
                @foreach ($doctors as $doctor)
                    <label class="doctor-card cursor-pointer" data-specialty="{{ $doctor->specialty }}">
                        <input type="radio" name="doctor_id" value="{{ $doctor->id }}" class="peer sr-only"
                            @checked(old('doctor_id', $selectedDoctor) == $doctor->id)>
                        <div class="flex items-center gap-3 rounded-2xl border-2 border-slate-200 p-3.5 transition peer-checked:border-brand-600 peer-checked:bg-brand-50/60 peer-checked:shadow-md peer-checked:shadow-brand-600/10 hover:border-brand-300">
                            @if ($doctor->photo_url)
                                <img src="{{ $doctor->photo_url }}" alt="" loading="lazy" class="h-12 w-12 shrink-0 rounded-xl object-cover ring-1 ring-slate-200">
                            @else
                                <span class="grid h-12 w-12 shrink-0 place-items-center rounded-xl text-lg font-black text-white" style="background: {{ $doctor->color }}">{{ $doctor->initial }}</span>
                            @endif
                            <span>
                                <span class="block font-bold text-slate-900">{{ $doctor->name }}</span>
                                <span class="mt-0.5 block text-xs font-semibold text-slate-500">{{ $doctor->specialty }} · {{ $doctor->fee }} جنيه</span>
                            </span>
                        </div>
                    </label>
                @endforeach
            </div>
            @error('doctor_id') <p class="err"><x-icon name="warning" class="h-4 w-4" /> اختار دكتور</p> @enderror
        </div>

        {{-- 2. اليوم: شريط أيام سريع + اختيار يوم بعيد --}}
        <div class="card">
            <div class="mb-4 flex items-center gap-3 font-extrabold text-slate-900">
                <span class="grid h-8 w-8 place-items-center rounded-xl bg-gradient-to-br from-brand-500 to-brand-700 text-sm text-white shadow-md shadow-brand-600/25">2</span>
                اختار اليوم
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
                <span class="text-xs font-bold text-slate-400">يوم تاني؟</span>
                <input type="date" name="date" id="dateInput" aria-label="اليوم" class="input !w-auto !px-3" value="{{ old('date', $presetDate) }}"
                    min="{{ now()->toDateString() }}" max="{{ $maxDate }}">
            </div>
            @error('date') <p class="err"><x-icon name="warning" class="h-4 w-4" /> {{ $message }}</p> @enderror
        </div>

        {{-- 3. الميعاد --}}
        <div class="card">
            <div class="mb-4 flex items-center gap-3 font-extrabold text-slate-900">
                <span class="grid h-8 w-8 place-items-center rounded-xl bg-gradient-to-br from-brand-500 to-brand-700 text-sm text-white shadow-md shadow-brand-600/25">3</span>
                اختار الميعاد المتاح
            </div>
            <div id="slotsBox" class="flex flex-wrap gap-2 text-sm text-slate-500">اختار الدكتور واليوم الأول لعرض المواعيد المتاحة.</div>
            @error('time') <p class="err"><x-icon name="warning" class="h-4 w-4" /> {{ $message }}</p> @enderror
        </div>

        {{-- 4. بياناتك --}}
        <div class="card space-y-4">
            <div class="flex items-center gap-3 font-extrabold text-slate-900">
                <span class="grid h-8 w-8 place-items-center rounded-xl bg-gradient-to-br from-brand-500 to-brand-700 text-sm text-white shadow-md shadow-brand-600/25">4</span>
                بيانات المريض
            </div>
            @auth('web')
                <p class="-mt-2 flex items-center gap-1.5 text-xs font-semibold text-slate-400"><x-icon name="check-circle" class="h-4 w-4 text-emerald-500" /> بياناتك متعبية من حسابك — غيّرها لو الحجز لشخص تاني.</p>
            @endauth
            <div>
                <label class="label" for="patient_name">الاسم بالكامل</label>
                <input id="patient_name" name="patient_name" class="input" value="{{ old('patient_name', $user?->name) }}" required placeholder="مثال: أحمد محمد علي">
                @error('patient_name') <p class="err"><x-icon name="warning" class="h-4 w-4" /> {{ $message }}</p> @enderror
            </div>
            <div>
                <label class="label" for="patient_phone">رقم الموبايل</label>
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
                <label class="label" for="service_id">نوع الخدمة (اختياري)</label>
                <select id="service_id" name="service_id" class="input">
                    <option value="">كشف عادي</option>
                    @foreach ($services as $s)
                        <option value="{{ $s->id }}" @selected(old('service_id', $selectedService) == $s->id)>{{ $s->name }}{{ $s->price ? ' - '.$s->price.' جنيه' : '' }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="label" for="notes">ملاحظات للدكتور (اختياري)</label>
                <textarea id="notes" name="notes" rows="3" class="input" placeholder="أي حاجة تحب الدكتور يعرفها قبل الكشف">{{ old('notes') }}</textarea>
                @error('notes') <p class="err"><x-icon name="warning" class="h-4 w-4" /> {{ $message }}</p> @enderror
            </div>
        </div>

        {{-- الدفع حاليًا كاش عند الزيارة بس — اختيار طرق الدفع متعطّل (v7) والكود موجود للمستقبل --}}
        <input type="hidden" name="payment_method" value="cash">
        <p class="flex items-center gap-2 rounded-2xl bg-slate-50 px-4 py-3 text-sm font-bold text-slate-600 dark:bg-slate-800/60 dark:text-slate-300"><x-icon name="wallet" class="h-4.5 w-4.5 text-emerald-600" /> الدفع كاش في العيادة عند الزيارة.</p>

        <div>
            <label class="flex cursor-pointer items-start gap-2.5 rounded-2xl bg-slate-50 px-4 py-3 text-sm font-bold text-slate-600 dark:bg-slate-800/60 dark:text-slate-300">
                <input type="checkbox" name="privacy" value="1" class="mt-0.5 h-4 w-4 rounded border-slate-300 text-brand-600" @checked(old('privacy'))>
                <span>أوافق على <a href="{{ route('privacy') }}" target="_blank" class="text-brand-600 underline">سياسة الخصوصية والشروط</a>، وإن بياناتي (الاسم والموبايل) تتخزن عند العيادة لغرض إدارة الحجز.</span>
            </label>
            @error('privacy') <p class="err mt-1"><x-icon name="warning" class="h-4 w-4" /> {{ $message }}</p> @enderror
        </div>

        <button class="btn btn-primary btn-lg w-full" id="submitBtn">
            <x-icon name="check" class="h-5 w-5" /> تأكيد الحجز
        </button>
        <p class="flex items-center justify-center gap-1.5 text-center text-xs font-semibold text-slate-400">
            <x-icon name="shield" class="h-4 w-4" /> بياناتك محمية ومشفّرة ولا تُعرض لأي جهة خارج العيادة
        </p>
    </form>
</div>

<script nonce="{{ request()->attributes->get('csp_nonce') }}">
    const slotsUrl = @json(route('booking.slots'));
    const box = document.getElementById('slotsBox');
    const timeInput = document.getElementById('timeInput');
    const dateInput = document.getElementById('dateInput');
    const doctorRadios = document.querySelectorAll('input[name=doctor_id]');

    function selectedDoctor() {
        const r = document.querySelector('input[name=doctor_id]:checked');
        return r ? r.value : null;
    }

    async function loadSlots(keepTime = false) {
        const doctor = selectedDoctor();
        const date = dateInput.value;
        if (!keepTime) timeInput.value = '';
        if (!doctor || !date) return;

        box.innerHTML = '<div class="skeleton h-9 w-24"></div>'.repeat(6);
        const res = await fetch(`${slotsUrl}?doctor_id=${doctor}&date=${date}`, { headers: { Accept: 'application/json' } });
        const { slots } = await res.json();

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
    }

    // v7: شريط الأيام بيتبني حسب الدكتور المختار (إجازة الدكتور / العيادة مغلقة / مكتمل)
    const strip = document.querySelector('[data-day-strip]');
    const esc = (t) => { const d = document.createElement('div'); d.textContent = t; return d.innerHTML; };
    async function refreshDays() {
        if (!strip || !strip.dataset.daysUrl) return;
        const doctor = selectedDoctor();
        const res = await fetch(`${strip.dataset.daysUrl}${doctor ? '?doctor_id=' + doctor : ''}`, { headers: { Accept: 'application/json' } });
        const { days } = await res.json();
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

    doctorRadios.forEach(r => r.addEventListener('change', () => { refreshDays(); loadSlots(); }));
    dateInput.addEventListener('change', () => loadSlots());
    document.getElementById('bookingForm').addEventListener('submit', e => {
        if (!timeInput.value) {
            e.preventDefault();
            box.scrollIntoView({ behavior: 'smooth', block: 'center' });
            box.insertAdjacentHTML('beforeend', '<p class="err w-full">اختار ميعاد الأول</p>');
        }
    });
    refreshDays(); loadSlots(true); // لو الصفحة رجعت بأخطاء، نرجّع الاختيارات

    // فلتر التخصص: يخبي ويظهر كروت الدكاترة
    const chips = document.querySelectorAll('.spec-chip');
    chips.forEach(c => c.addEventListener('click', () => {
        chips.forEach(x => {
            x.className = 'spec-chip rounded-full bg-white px-4 py-1.5 text-xs font-bold text-slate-600 ring-1 ring-slate-200 transition hover:ring-brand-300';
        });
        c.className = 'spec-chip rounded-full bg-brand-600 px-4 py-1.5 text-xs font-bold text-white ring-2 ring-brand-600';
        const spec = c.dataset.spec;
        document.querySelectorAll('.doctor-card').forEach(card => {
            card.classList.toggle('hidden', spec !== '' && card.dataset.specialty !== spec);
        });
    }));
</script>
@endsection

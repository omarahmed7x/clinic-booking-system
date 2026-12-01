@extends('layouts.app')
@section('title', 'احجز ميعاد - '.config('clinic.name'))

@section('content')
<div class="mx-auto max-w-3xl px-4 py-12">
    <h1 class="text-3xl font-extrabold text-slate-900">احجز ميعادك</h1>
    <p class="mt-2 text-slate-500">اختار الدكتور واليوم، وبعدين الميعاد المتاح. الحجز بيتأكد من العيادة وهيوصلك إشعار.</p>

    <form method="POST" action="{{ route('booking.store') }}" id="bookingForm" class="mt-8 space-y-6">
        @csrf
        <input type="hidden" name="time" id="timeInput" value="{{ old('time') }}">

        {{-- 1. الدكتور --}}
        <div class="card">
            <div class="mb-4 flex items-center gap-2 font-extrabold"><span class="grid h-7 w-7 place-items-center rounded-full bg-brand-600 text-sm text-white">1</span> اختار الدكتور</div>
            <div class="grid gap-3 sm:grid-cols-2">
                @foreach ($doctors as $doctor)
                    <label class="cursor-pointer">
                        <input type="radio" name="doctor_id" value="{{ $doctor->id }}" class="peer sr-only" data-slot="{{ $doctor->slot_minutes }}"
                            @checked(old('doctor_id', $selectedDoctor) == $doctor->id)>
                        <div class="flex items-center gap-3 rounded-xl border-2 border-slate-200 p-3 transition peer-checked:border-brand-600 peer-checked:bg-brand-50 hover:border-brand-500">
                            <div class="grid h-12 w-12 shrink-0 place-items-center rounded-xl text-lg font-extrabold text-white" style="background: {{ $doctor->color }}">{{ $doctor->initial }}</div>
                            <div>
                                <div class="font-bold">{{ $doctor->name }}</div>
                                <div class="text-xs text-slate-500">{{ $doctor->specialty }} · {{ $doctor->fee }} جنيه</div>
                            </div>
                        </div>
                    </label>
                @endforeach
            </div>
            @error('doctor_id') <p class="err">اختار دكتور</p> @enderror
        </div>

        {{-- 2. اليوم --}}
        <div class="card">
            <div class="mb-4 flex items-center gap-2 font-extrabold"><span class="grid h-7 w-7 place-items-center rounded-full bg-brand-600 text-sm text-white">2</span> اختار اليوم</div>
            <input type="date" name="date" id="dateInput" class="input max-w-xs" value="{{ old('date') }}"
                min="{{ now()->toDateString() }}" max="{{ $maxDate }}">
            @error('date') <p class="err">{{ $message }}</p> @enderror
        </div>

        {{-- 3. الميعاد --}}
        <div class="card">
            <div class="mb-4 flex items-center gap-2 font-extrabold"><span class="grid h-7 w-7 place-items-center rounded-full bg-brand-600 text-sm text-white">3</span> اختار الميعاد</div>
            <div id="slotsBox" class="flex flex-wrap gap-2 text-sm text-slate-500">اختار الدكتور واليوم الأول لعرض المواعيد المتاحة.</div>
            @error('time') <p class="err">{{ $message }}</p> @enderror
        </div>

        {{-- 4. بياناتك --}}
        <div class="card space-y-4">
            <div class="flex items-center gap-2 font-extrabold"><span class="grid h-7 w-7 place-items-center rounded-full bg-brand-600 text-sm text-white">4</span> بيانات المريض</div>
            <p class="-mt-2 text-xs text-slate-500">بياناتك متعبية من حسابك. غيّرها لو الحجز لشخص تاني.</p>
            <div>
                <label class="label" for="patient_name">الاسم بالكامل</label>
                <input id="patient_name" name="patient_name" class="input" value="{{ old('patient_name', $user->name) }}" required>
                @error('patient_name') <p class="err">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="label" for="patient_phone">رقم الموبايل</label>
                <input id="patient_phone" name="patient_phone" dir="ltr" inputmode="tel" placeholder="01012345678" class="input text-end" value="{{ old('patient_phone', $user->phone) }}" required>
                @error('patient_phone') <p class="err">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="label" for="service_id">نوع الخدمة (اختياري)</label>
                <select id="service_id" name="service_id" class="input">
                    <option value="">كشف عادي</option>
                    @foreach ($services as $s)
                        <option value="{{ $s->id }}" @selected(old('service_id', $selectedService) == $s->id)>{{ $s->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="label" for="notes">ملاحظات (اختياري)</label>
                <textarea id="notes" name="notes" rows="3" class="input">{{ old('notes') }}</textarea>
            </div>
        </div>

        <button class="btn btn-primary w-full py-3.5 text-lg" id="submitBtn">تأكيد الحجز</button>
    </form>
</div>

<script>
    // جلب المواعيد المتاحة كل ما الدكتور أو اليوم يتغير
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

        box.textContent = 'جاري تحميل المواعيد...';
        const res = await fetch(`${slotsUrl}?doctor_id=${doctor}&date=${date}`, { headers: { Accept: 'application/json' } });
        const { slots } = await res.json();

        if (!slots.length) {
            box.innerHTML = '<span class="rounded-xl bg-amber-50 px-4 py-3 text-amber-800">مفيش مواعيد متاحة في اليوم ده، جرّب يوم تاني.</span>';
            return;
        }
        box.innerHTML = '';
        slots.forEach(s => {
            const b = document.createElement('button');
            b.type = 'button';
            b.textContent = s.label;
            b.dataset.value = s.value;
            b.className = 'slot rounded-xl border-2 border-slate-200 bg-white px-4 py-2 font-bold text-slate-700 transition hover:border-brand-500';
            b.onclick = () => pick(b);
            box.appendChild(b);
            if (keepTime && timeInput.value === s.value) pick(b);
        });
    }

    function pick(btn) {
        document.querySelectorAll('.slot').forEach(x => x.classList.remove('!border-brand-600', '!bg-brand-600', '!text-white'));
        btn.classList.add('!border-brand-600', '!bg-brand-600', '!text-white');
        timeInput.value = btn.dataset.value;
    }

    doctorRadios.forEach(r => r.addEventListener('change', () => loadSlots()));
    dateInput.addEventListener('change', () => loadSlots());
    document.getElementById('bookingForm').addEventListener('submit', e => {
        if (!timeInput.value) {
            e.preventDefault();
            box.scrollIntoView({ behavior: 'smooth', block: 'center' });
            box.insertAdjacentHTML('beforeend', '<p class="err w-full">اختار ميعاد الأول</p>');
        }
    });
    loadSlots(true); // لو الصفحة رجعت بأخطاء، نرجّع الاختيارات
</script>
@endsection

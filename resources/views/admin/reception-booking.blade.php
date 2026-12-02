@extends('layouts.admin')
@section('title', 'حجز جديد من الاستقبال')

@section('content')
<div class="card max-w-2xl">
    <h1 class="mb-1 flex items-center gap-2 text-lg font-black text-slate-900 dark:text-white"><x-icon name="plus" class="h-5 w-5 text-brand-600" /> حجز ميعاد لمريض</h1>
    <p class="mb-5 text-sm text-slate-500">الحجز من هنا بيتأكد على طول (مش محتاج انتظار تأكيد). الدفع كاش في العيادة.</p>
    @if ($waitlist)
        <p class="mb-4 rounded-xl bg-amber-50 p-3 text-sm font-bold text-amber-800 ring-1 ring-amber-200">الحجز ده من قائمة الانتظار: {{ $waitlist->patient_name }} — بعد التأكيد العنصر هيتعلّم "اتحجز" ويتربط بالحجز تلقائيًا.</p>
    @endif
    <form method="POST" action="{{ route('admin.bookings.store') }}" class="space-y-4">
        @csrf
        @if ($waitlist)<input type="hidden" name="waitlist_id" value="{{ $waitlist->id }}">@endif
        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label class="label" for="doctor_id">الدكتور</label>
                <select id="doctor_id" name="doctor_id" class="input" required>
                    <option value="">اختار الدكتور</option>
                    @foreach ($doctors as $d)<option value="{{ $d->id }}" data-fee="{{ $d->fee }}" @selected(old('doctor_id', $waitlist?->doctor_id) == $d->id)>{{ $d->name }} — {{ $d->fee }} جنيه</option>@endforeach
                </select>
                @error('doctor_id')<p class="err">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="label" for="service_id">الخدمة (اختياري)</label>
                <select id="service_id" name="service_id" class="input">
                    <option value="">كشف عادي</option>
                    @foreach ($services as $sv)<option value="{{ $sv->id }}" @selected(old('service_id') == $sv->id)>{{ $sv->name }}</option>@endforeach
                </select>
            </div>
            <div>
                <label class="label" for="date">اليوم</label>
                <input type="date" id="date" name="date" value="{{ old('date', $waitlist?->preferred_date?->toDateString() ?? today()->toDateString()) }}" min="{{ today()->toDateString() }}" class="input" required>
                @error('date')<p class="err">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="label">الميعاد المتاح</label>
                <div id="slotsBox" class="flex min-h-11 flex-wrap items-center gap-2 text-sm text-slate-400">اختار الدكتور واليوم الأول.</div>
                <input type="hidden" name="time" id="timeInput" value="{{ old('time') }}">
                @error('time')<p class="err">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="label" for="patient_name">اسم المريض</label>
                <input id="patient_name" name="patient_name" value="{{ old('patient_name', $waitlist?->patient_name) }}" class="input" required>
                @error('patient_name')<p class="err">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="label" for="patient_phone">موبايل المريض</label>
                <input id="patient_phone" name="patient_phone" value="{{ old('patient_phone', $waitlist?->patient_phone) }}" dir="ltr" class="input text-right" placeholder="01012345678" required>
                @error('patient_phone')<p class="err">{{ $message }}</p>@enderror
            </div>
        </div>
        <div>
            <label class="label" for="staff_notes">ملاحظة داخلية (بيشوفها الموظفين بس)</label>
            <input id="staff_notes" name="staff_notes" value="{{ old('staff_notes') }}" class="input" placeholder="مثال: مريض تحويل من د. سمير">
            @error('staff_notes')<p class="err">{{ $message }}</p>@enderror
        </div>
        <div class="flex gap-3">
            <button class="btn btn-primary"><x-icon name="check" class="h-5 w-5" /> تأكيد الحجز</button>
            <a href="{{ route('admin.dashboard') }}" class="btn btn-secondary">رجوع</a>
        </div>
    </form>
</div>

<script nonce="{{ request()->attributes->get('csp_nonce') }}">
    const slotsUrl = @json(route('booking.slots'));
    const box = document.getElementById('slotsBox');
    const timeInput = document.getElementById('timeInput');
    async function load() {
        const d = document.getElementById('doctor_id').value;
        const date = document.getElementById('date').value;
        timeInput.value = '';
        if (!d || !date) return;
        box.innerHTML = '<div class="skeleton h-9 w-24"></div>'.repeat(6);
        const res = await fetch(`${slotsUrl}?doctor_id=${d}&date=${date}`, { headers: { Accept: 'application/json' } });
        const { slots } = await res.json();
        box.innerHTML = '';
        if (!slots.length) { box.innerHTML = '<span class="rounded-xl bg-amber-50 px-4 py-2.5 font-bold text-amber-800 ring-1 ring-amber-200">مفيش مواعيد متاحة في اليوم ده.</span>'; return; }
        slots.forEach(s => {
            const b = document.createElement('button');
            b.type = 'button'; b.textContent = s.label; b.dataset.value = s.value;
            b.className = 'rounded-xl border-2 border-slate-200 bg-white px-3.5 py-1.5 font-bold text-slate-700 transition hover:border-brand-400';
            b.onclick = () => { box.querySelectorAll('button').forEach(x => x.classList.remove('!border-brand-600', '!bg-brand-600', '!text-white')); b.classList.add('!border-brand-600', '!bg-brand-600', '!text-white'); timeInput.value = s.value; };
            box.appendChild(b);
        });
    }
    document.getElementById('doctor_id').addEventListener('change', load);
    document.getElementById('date').addEventListener('change', load);
    if (document.getElementById('doctor_id').value) load();
</script>
@endsection

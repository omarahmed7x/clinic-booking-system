@php /** فورم مشترك لتغيير الميعاد: يستخدمه الموظف والمريض. المتغيرات: $a $action $back */ @endphp
<div class="card mx-auto max-w-xl">
    <div class="mb-4 rounded-xl bg-slate-50 p-3 text-sm">
        <div class="font-bold">{{ $a->patient_name }} — {{ $a->doctor->name }}</div>
        <div class="mt-0.5 text-slate-500">الميعاد الحالي: <span class="font-bold text-slate-700">{{ $a->date_label }} {{ $a->time_label }}</span></div>
    </div>

    <form method="POST" action="{{ $action }}" class="space-y-4">
        @csrf @method('PUT')
        <div>
            <label class="label">اليوم الجديد</label>
            <input type="date" id="dateInput" name="date" class="input" min="{{ today()->toDateString() }}" value="{{ old('date', $a->date->toDateString()) }}" required>
            @error('date')<p class="err">{{ $message }}</p>@enderror
        </div>
        <div>
            <label class="label">اختار الميعاد الجديد</label>
            <div id="slotsBox" class="flex flex-wrap gap-2 text-sm"><span class="text-slate-400">اختار اليوم الأول.</span></div>
            <input type="hidden" id="timeInput" name="time" value="{{ old('time') }}" required>
            @error('time')<p class="err">{{ $message }}</p>@enderror
        </div>
        <div class="flex gap-3 border-t border-slate-100 pt-4">
            <button class="btn btn-primary"><x-icon name="check" class="h-5 w-5" /> تأكيد الميعاد الجديد</button>
            <a href="{{ $back }}" class="btn btn-outline">رجوع</a>
        </div>
        <p class="text-xs text-slate-400">الحجوزات اللي بيغيّرها المريض بترجع «قيد الانتظار» لحد ما العيادة تؤكدها تاني.</p>
    </form>
</div>

<script nonce="{{ request()->attributes->get('csp_nonce') }}">
    const slotsUrl = @json(route('booking.slots'));
    const doctorId = @json($a->doctor_id);
    const box = document.getElementById('slotsBox');
    const timeInput = document.getElementById('timeInput');
    const dateInput = document.getElementById('dateInput');

    async function loadSlots() {
        const date = dateInput.value;
        if (!date) return;
        timeInput.value = '';
        box.textContent = 'جاري تحميل المواعيد...';
        try {
            const res = await fetch(`${slotsUrl}?doctor_id=${doctorId}&date=${date}`, { headers: { Accept: 'application/json' } });
            const { slots } = await res.json();
            if (!slots.length) {
                box.innerHTML = '<span class="rounded-xl bg-amber-50 px-4 py-3 font-semibold text-amber-800 ring-1 ring-amber-200">مفيش مواعيد متاحة في اليوم ده، جرّب يوم تاني.</span>';
                return;
            }
            box.innerHTML = '';
            slots.forEach(s => {
                const b = document.createElement('button');
                b.type = 'button';
                b.textContent = s.label;
                b.dataset.value = s.value;
                b.className = 'slot rounded-xl border-2 border-slate-200 bg-white px-4 py-2 font-bold text-slate-700 transition hover:border-brand-400 hover:text-brand-700';
                b.onclick = () => {
                    document.querySelectorAll('.slot').forEach(x => x.classList.remove('!border-brand-600', '!bg-brand-600', '!text-white'));
                    b.classList.add('!border-brand-600', '!bg-brand-600', '!text-white');
                    timeInput.value = b.dataset.value;
                };
                box.appendChild(b);
            });
        } catch (e) {
            box.textContent = 'حصلت مشكلة في تحميل المواعيد. حاول تاني.';
        }
    }
    dateInput.addEventListener('change', loadSlots);
    loadSlots();
</script>

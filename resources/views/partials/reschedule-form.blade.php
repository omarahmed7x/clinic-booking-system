@php /** فورم مشترك لتغيير الميعاد: يستخدمه الموظف والمريض. المتغيرات: $a $action $back */ @endphp
<div class="card mx-auto max-w-xl">
    <div class="mb-4 rounded-xl bg-slate-50 p-3 text-sm">
        <div class="font-bold">{{ $a->patient_name }} — {{ $a->doctor->name }}</div>
        <div class="mt-0.5 text-slate-500">الميعاد الحالي: <span class="font-bold text-slate-700">{{ $a->date_label }} {{ $a->time_label }}</span></div>
    </div>

    <form method="POST" action="{{ $action }}" class="space-y-4" data-reschedule data-slots-url="{{ route('booking.slots') }}" data-doctor-id="{{ $a->doctor_id }}">
        @csrf @method('PUT')
        <div>
            <label class="label" for="f-date">اليوم الجديد</label>
            <input type="date" id="f-date" name="date" data-slot-date class="input" min="{{ today()->toDateString() }}" value="{{ old('date', $a->date->toDateString()) }}" required>
            @error('date')<p class="err">{{ $message }}</p>@enderror
        </div>
        <div>
            <label class="label">اختار الميعاد الجديد</label>
            <div data-slot-box class="flex flex-wrap gap-2 text-sm"><span class="text-slate-400">اختار اليوم الأول.</span></div>
            <input type="hidden" name="time" data-slot-time value="{{ old('time') }}" required>
            @error('time')<p class="err">{{ $message }}</p>@enderror
        </div>
        <div class="flex gap-3 border-t border-slate-100 pt-4">
            <button class="btn btn-primary"><x-icon name="check" class="h-5 w-5" /> تأكيد الميعاد الجديد</button>
            <a href="{{ $back }}" class="btn btn-secondary">رجوع</a>
        </div>
        <p class="text-xs text-slate-400">الحجوزات اللي بيغيّرها المريض بترجع «قيد الانتظار» لحد ما العيادة تؤكدها تاني.</p>
    </form>
</div>

@extends('layouts.admin')
@section('title', 'جدول: '.$doctor->name)

@section('content')
<div class="mb-5 flex flex-wrap items-center justify-between gap-3">
    <a href="{{ url()->previous() }}" class="btn btn-outline btn-sm"><x-icon name="arrow-left" class="h-4 w-4" /> رجوع</a>
    <span class="badge bg-brand-50 text-brand-700 ring-1 ring-brand-100">الكشف {{ $doctor->fee }} جنيه · الموعد {{ $doctor->slot_minutes }} دقيقة @if($doctor->max_per_day) · بحد أقصى {{ $doctor->max_per_day }} حجز/يوم @endif</span>
</div>

{{-- المواعيد الأسبوعية: ملخص --}}
<div class="card mb-4">
    <h2 class="mb-3 flex items-center gap-2 text-base font-extrabold text-slate-900"><x-icon name="clock" class="h-5 w-5 text-brand-600" /> المواعيد الأسبوعية</h2>
    <div class="flex flex-wrap gap-2">
        @foreach ($days as $wd => $label)
            @php $h = $doctor->workingHours->firstWhere('weekday', $wd); $on = $h && ! $h->is_off; @endphp
            <span class="badge {{ $on ? 'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-200' : 'bg-slate-100 text-slate-400 ring-1 ring-slate-200' }}">
                {{ $label }} · {{ $on ? \App\Models\Appointment::arTime($h->start_time).' - '.\App\Models\Appointment::arTime($h->end_time) : 'أجازة' }}
            </span>
        @endforeach
    </div>
    @if (auth('staff')->user()->isAdminLevel())
        <p class="mt-3 text-xs text-slate-500">تعديل المواعيد الأسبوعية بيتم من <a class="font-bold text-brand-700 underline" href="{{ route('admin.doctors.edit', $doctor) }}">صفحة تعديل الدكتور</a>.</p>
    @endif
</div>

<div class="grid gap-4 lg:grid-cols-3">
    {{-- الاستراحات: أيام متعددة برقائق --}}
    <div class="card">
        <h2 class="mb-3 flex items-center gap-2 text-base font-extrabold text-slate-900"><x-icon name="clock" class="h-5 w-5 text-amber-600" /> الاستراحات الأسبوعية</h2>
        <form method="POST" action="{{ route('admin.schedule.breaks.add', $doctor) }}" class="mb-3 space-y-3 rounded-xl bg-slate-50 p-3">
            @csrf
            <div>
                <div class="mb-1.5 flex items-center justify-between">
                    <label class="text-sm font-bold text-slate-700">الأيام</label>
                    <button type="button" class="text-xs font-bold text-brand-700 underline" data-check-all="#breakDays input">تحديد الكل</button>
                </div>
                <div id="breakDays" class="flex flex-wrap gap-1.5">
                    @foreach ($days as $wd => $label)
                        <label><input type="checkbox" name="weekdays[]" value="{{ $wd }}" class="peer sr-only" @checked(in_array($wd, (array) old('weekdays', [])))><span class="day-chip">{{ $label }}</span></label>
                    @endforeach
                </div>
                @error('weekdays')<p class="err">{{ $message }}</p>@enderror
            </div>
            <div class="flex items-center gap-2">
                <span class="text-xs font-bold text-slate-400">من</span>
                <input type="time" name="start_time" value="{{ old('start_time') }}" class="input !w-auto flex-1 !px-3 text-center" dir="ltr" required>
                <span class="text-xs font-bold text-slate-400">لـ</span>
                <input type="time" name="end_time" value="{{ old('end_time') }}" class="input !w-auto flex-1 !px-3 text-center" dir="ltr" required>
            </div>
            @error('end_time')<p class="err">{{ $message }}</p>@enderror
            <button class="btn btn-primary btn-sm w-full"><x-icon name="plus" class="h-4 w-4" /> إضافة استراحة</button>
        </form>
        <ul class="space-y-2">
            @forelse ($doctor->breaks->sortBy(['weekday', 'start_time']) as $b)
                <li class="flex items-center justify-between rounded-xl border border-slate-200 px-3 py-2 text-sm">
                    <span><span class="font-bold">{{ $days[$b->weekday] }}</span> · {{ \App\Models\Appointment::arTime($b->start_time) }} - {{ \App\Models\Appointment::arTime($b->end_time) }}</span>
                    <form method="POST" action="{{ route('admin.schedule.breaks.delete', [$doctor, $b]) }}" data-confirm="حذف الاستراحة؟">@csrf @method('DELETE')<button class="icon-btn !h-8 !w-8 text-rose-600" aria-label="حذف الاستراحة"><x-icon name="trash" class="h-4 w-4" /></button></form>
                </li>
            @empty
                <li class="rounded-xl border border-dashed border-slate-200 py-6 text-center text-sm text-slate-400">مفيش استراحات مسجلة.</li>
            @endforelse
        </ul>
    </div>

    {{-- الإجازات --}}
    <div class="card">
        <h2 class="mb-3 flex items-center gap-2 text-base font-extrabold text-slate-900"><x-icon name="calendar" class="h-5 w-5 text-rose-600" /> أيام الإجازة</h2>
        <form method="POST" action="{{ route('admin.schedule.leaves.add', $doctor) }}" class="mb-3 space-y-3 rounded-xl bg-slate-50 p-3">
            @csrf
            <div><label class="mb-1.5 block text-sm font-bold text-slate-700">اليوم</label><input type="date" name="date" class="input" min="{{ today()->toDateString() }}" required>@error('date')<p class="err">{{ $message }}</p>@enderror</div>
            <input name="reason" class="input" placeholder="السبب (اختياري)" value="{{ old('reason') }}">
            <button class="btn btn-primary btn-sm w-full"><x-icon name="plus" class="h-4 w-4" /> إضافة إجازة</button>
        </form>
        <ul class="space-y-2">
            @forelse ($doctor->leaves as $l)
                <li class="flex items-center justify-between rounded-xl border border-slate-200 px-3 py-2 text-sm">
                    <span><span class="font-bold" dir="ltr">{{ $l->date->format('Y-m-d') }}</span>@if($l->reason) · <span class="text-slate-500">{{ $l->reason }}</span>@endif</span>
                    <form method="POST" action="{{ route('admin.schedule.leaves.delete', [$doctor, $l]) }}" data-confirm="حذف الإجازة؟">@csrf @method('DELETE')<button class="icon-btn !h-8 !w-8 text-rose-600" aria-label="حذف الإجازة"><x-icon name="trash" class="h-4 w-4" /></button></form>
                </li>
            @empty
                <li class="rounded-xl border border-dashed border-slate-200 py-6 text-center text-sm text-slate-400">مفيش إجازات جاية.</li>
            @endforelse
        </ul>
    </div>

    {{-- الأيام الاستثنائية --}}
    <div class="card">
        <h2 class="mb-3 flex items-center gap-2 text-base font-extrabold text-slate-900"><x-icon name="sparkles" class="h-5 w-5 text-cyan-600" /> أيام استثنائية</h2>
        <p class="mb-2 text-xs text-slate-500">يوم بمواعيد مختلفة عن المعتاد (شغل في يوم إجازة أسبوعية، أو مواعيد أطول/أقصر).</p>
        <form method="POST" action="{{ route('admin.schedule.exceptions.add', $doctor) }}" class="mb-3 space-y-3 rounded-xl bg-slate-50 p-3">
            @csrf
            <div><label class="mb-1.5 block text-sm font-bold text-slate-700">اليوم</label><input type="date" name="date" class="input" min="{{ today()->toDateString() }}" required>@error('date')<p class="err">{{ $message }}</p>@enderror</div>
            <div class="flex items-center gap-2">
                <span class="text-xs font-bold text-slate-400">من</span>
                <input type="time" name="start_time" value="{{ old('start_time') }}" class="input !w-auto flex-1 !px-3 text-center" dir="ltr" required>
                <span class="text-xs font-bold text-slate-400">لـ</span>
                <input type="time" name="end_time" value="{{ old('end_time') }}" class="input !w-auto flex-1 !px-3 text-center" dir="ltr" required>
            </div>
            @error('end_time')<p class="err">{{ $message }}</p>@enderror
            <button class="btn btn-primary btn-sm w-full"><x-icon name="plus" class="h-4 w-4" /> إضافة يوم استثنائي</button>
        </form>
        <ul class="space-y-2">
            @forelse ($doctor->exceptions as $x)
                <li class="flex items-center justify-between rounded-xl border border-slate-200 px-3 py-2 text-sm">
                    <span><span class="font-bold" dir="ltr">{{ $x->date->format('Y-m-d') }}</span> · {{ \App\Models\Appointment::arTime($x->start_time) }} - {{ \App\Models\Appointment::arTime($x->end_time) }}</span>
                    <form method="POST" action="{{ route('admin.schedule.exceptions.delete', [$doctor, $x]) }}" data-confirm="حذف اليوم الاستثنائي؟">@csrf @method('DELETE')<button class="icon-btn !h-8 !w-8 text-rose-600" aria-label="حذف اليوم الاستثنائي"><x-icon name="trash" class="h-4 w-4" /></button></form>
                </li>
            @empty
                <li class="rounded-xl border border-dashed border-slate-200 py-6 text-center text-sm text-slate-400">مفيش أيام استثنائية جاية.</li>
            @endforelse
        </ul>
    </div>
</div>
@endsection

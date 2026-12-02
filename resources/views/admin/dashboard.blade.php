@extends('layouts.admin')
@section('title', 'الحجوزات')

@section('content')
@php
    $isDoc = auth('staff')->user()->isDoctor();
    // الدكتور بيشوف الحالات المؤكدة وبعدها بس (مفيش انتظار/إلغاء/رفض)
    $statusLabels = $isDoc ? collect(\App\Models\Appointment::STATUS_LABELS)->only(\App\Models\Appointment::DOCTOR_VISIBLE)->all() : \App\Models\Appointment::STATUS_LABELS;
    $cards = [
        ['حجوزات النهاردة', $stats['today'], 'calendar-check', 'bg-brand-50 text-brand-700'],
        ['قيد الانتظار', $stats['pending'], 'clock', 'bg-amber-50 text-amber-600'],
        ['مؤكدة (جاية)', $stats['confirmed'], 'check-circle', 'bg-emerald-50 text-emerald-600'],
        ['ملغية', $stats['cancelled'], 'x-circle', 'bg-rose-50 text-rose-600'],
    ];
    if ($isDoc) { $cards = [$cards[0], $cards[2]]; }
@endphp
<div class="grid grid-cols-2 gap-3 sm:gap-4 lg:grid-cols-4">
    @foreach ($cards as [$l, $n, $ic, $cl])
        <div class="card flex items-center gap-3 !p-4 sm:!p-5">
            <span class="grid h-11 w-11 shrink-0 place-items-center rounded-xl {{ $cl }}"><x-icon :name="$ic" class="h-6 w-6" /></span>
            <div><div class="text-xs font-semibold text-slate-500">{{ $l }}</div><div class="text-2xl font-black text-slate-900">{{ $n }}</div></div>
        </div>
    @endforeach
</div>

<div class="mt-5 grid gap-4 lg:grid-cols-3">
    <div class="card lg:col-span-2">
        <div class="mb-4 flex items-center justify-between"><h2 class="font-extrabold">الحجوزات في الـ 7 أيام الجاية</h2><span class="text-xs text-slate-500">حجوزات الشهر ده: <b>{{ $stats['month_total'] }}</b></span></div>
        @include('partials.bar-chart', ['days' => $stats['days']])
    </div>
    <div class="card">
        <h2 class="mb-3 font-extrabold">حسب الحالة</h2>
        <ul class="space-y-2 text-sm">
            @foreach ($statusLabels as $k => $v)
                <li class="flex items-center justify-between">@include('partials.status-badge', ['status' => $k, 'label' => $v])<b>{{ $stats['by_status'][$k] ?? 0 }}</b></li>
            @endforeach
        </ul>
        <h2 class="mb-2 mt-5 font-extrabold">الأكثر حجزًا</h2>
        <ul class="space-y-1.5 text-sm">
            @foreach ($stats['top_doctors'] as $td)
                <li class="flex items-center justify-between"><span class="flex items-center gap-2"><span class="h-2.5 w-2.5 rounded-full" style="background: {{ $td->color }}"></span>{{ $td->name }}</span><b>{{ $td->c }}</b></li>
            @endforeach
        </ul>
    </div>
</div>

@if ($isDoc)
{{-- الدكتور: من غير بحث أو فلاتر أو تصدير. قايمة حالاته المؤكدة بس: النهاردة والجاية، أو السجل --}}
<div class="mt-5 flex flex-wrap items-center gap-2">
    <a href="{{ route('admin.dashboard') }}" class="chip {{ ! request()->boolean('all') ? 'chip-on' : '' }}"><x-icon name="calendar" class="h-4 w-4" /> النهاردة والجاية</a>
    <a href="{{ route('admin.dashboard', ['all' => 1]) }}" class="chip {{ request()->boolean('all') ? 'chip-on' : '' }}"><x-icon name="clipboard-check" class="h-4 w-4" /> السجل (اللي فات)</a>
</div>
@else
<div class="mt-5 flex flex-wrap items-center gap-2">
    <span class="text-xs font-bold text-slate-400">فلاتر سريعة:</span>
    <a href="{{ route('admin.dashboard', ['date' => today()->toDateString()]) }}" class="chip {{ request('date') === today()->toDateString() ? 'chip-on' : '' }}"><x-icon name="calendar" class="h-4 w-4" /> حجوزات النهارده</a>
    <a href="{{ route('admin.dashboard', ['date' => today()->addDay()->toDateString()]) }}" class="chip {{ request('date') === today()->addDay()->toDateString() ? 'chip-on' : '' }}">بكرة</a>
    @unless ($isDoc)<a href="{{ route('admin.dashboard', ['status' => 'pending']) }}" class="chip {{ request('status') === 'pending' ? 'chip-on' : '' }}"><x-icon name="clock" class="h-4 w-4" /> قيد الانتظار</a>@endunless
    @if (request()->hasAny(['q','doctor','status','date','all']))
        <a href="{{ route('admin.dashboard') }}" class="chip text-rose-600"><x-icon name="x" class="h-4 w-4" /> مسح الفلاتر</a>
    @endif
</div>
<form method="GET" class="card mt-3 flex flex-wrap items-center gap-3 !p-4" data-filter-form>
    <div class="relative min-w-[15rem] flex-1">
        <span class="pointer-events-none absolute inset-y-0 start-0 grid w-10 place-items-center text-slate-400"><x-icon name="search" class="h-5 w-5" /></span>
        <input name="q" id="dashSearch" value="{{ request('q') }}" placeholder="بحث: اسم / موبايل كامل / كود — أو دوس /" class="input ps-10" data-live-search>
    </div>
    <select name="doctor" aria-label="الدكتور" class="input !w-auto min-w-[9rem] flex-1 sm:flex-none">
        <option value="">كل الأطباء</option>
        @foreach ($doctors as $d)<option value="{{ $d->id }}" @selected(request('doctor') == $d->id)>{{ $d->name }}</option>@endforeach
    </select>
    <select name="status" aria-label="الحالة" class="input !w-auto min-w-[9rem] flex-1 sm:flex-none">
        <option value="">كل الحالات</option>
        @foreach ($statusLabels as $k => $v)<option value="{{ $k }}" @selected(request('status') === $k)>{{ $v }}</option>@endforeach
    </select>
    <input type="date" name="date" aria-label="التاريخ" value="{{ request('date') }}" class="input !w-auto flex-1 sm:flex-none">
    <div class="flex w-full gap-2 sm:w-auto">
        <button class="btn btn-primary flex-1">بحث</button>
        <a href="{{ route('admin.dashboard', ['all' => 1]) }}" class="btn btn-secondary" title="كل الحجوزات حتى القديمة">الكل</a>
        <a href="{{ route('admin.export', request()->only(['q', 'doctor', 'status', 'date'])) }}" class="btn btn-secondary" title="تصدير CSV بنفس الفلاتر"><x-icon name="send" class="h-4 w-4" /></a>
    </div>
</form>

@endif

<div class="card mt-5 hidden overflow-hidden !p-0 md:block">
    <div class="overflow-x-auto">
    <table class="table-base">
        <thead>
            <tr>@foreach ($isDoc ? ['المريض', 'الدكتور', 'الموعد', 'الحالة', 'إجراءات'] : ['الكود', 'المريض', 'الدكتور', 'الموعد', 'الحالة', 'إجراءات'] as $h)<th>{{ $h }}</th>@endforeach</tr>
        </thead>
        <tbody>
            @forelse ($appointments as $a)
                <tr data-appt-row data-details-url="{{ route('admin.appointments.panel', [$a, 'details']) }}">
                    @unless ($isDoc)<td class="font-mono font-bold" dir="ltr">{{ $a->code }}</td>@endunless
                    <td>
                        <div class="font-bold">{{ $a->patient_name }}</div>
                        @unless (auth('staff')->user()->isDoctor())<a dir="ltr" class="block text-end text-xs text-slate-500" href="{{ \App\Support\WhatsApp::telUrl($a->patient_phone) }}">{{ $a->patient_phone }}</a>@endunless
                        <div class="mt-0.5 text-xs {{ $a->user_id ? 'text-brand-700' : 'text-slate-400' }}">{{ $a->user_id ? 'حجز بحساب' : 'حجز بدون حساب' }}</div>
                        @if ($a->notes)<div class="mt-0.5 max-w-[14rem] text-xs text-slate-500">ملاحظة: {{ $a->notes }}</div>@endif
                    </td>
                    <td>{{ $a->doctor->name }}<div class="text-xs text-slate-500">{{ $a->service?->name ?? 'كشف عادي' }}</div></td>
                    <td class="whitespace-nowrap" data-when-cell>{{ $a->date_label }}<div class="font-bold text-brand-700">{{ $a->time_label }}</div></td>
                    <td data-status-cell>@include('partials.status-badge', ['status' => $a->status, 'label' => $a->status_label])</td>
                    <td data-actions-cell>@include('admin._actions', ['a' => $a])</td>
                </tr>
            @empty
                <tr><td colspan="6" class="!py-14 text-center text-slate-400">مفيش حجوزات</td></tr>
            @endforelse
        </tbody>
    </table>
    </div>
</div>
<div class="mt-5 space-y-3 md:hidden">
    @forelse ($appointments as $a)
        <div class="card !p-4" data-appt-row data-details-url="{{ route('admin.appointments.panel', [$a, 'details']) }}">
            <div class="flex items-start justify-between gap-2">
                <div class="min-w-0">
                    <div class="font-extrabold">{{ $a->patient_name }}</div>
                    @unless (auth('staff')->user()->isDoctor())<a dir="ltr" class="block text-end text-sm text-slate-500" href="{{ \App\Support\WhatsApp::telUrl($a->patient_phone) }}">{{ $a->patient_phone }}</a>@endunless
                </div>
                <span data-status-cell>@include('partials.status-badge', ['status' => $a->status, 'label' => $a->status_label])</span>
            </div>
            <dl class="mt-3 grid grid-cols-2 gap-2 text-sm">
                <div><dt class="text-xs text-slate-400">الدكتور</dt><dd class="font-semibold">{{ $a->doctor->name }}</dd></div>
                <div><dt class="text-xs text-slate-400">الموعد</dt><dd class="font-semibold" data-when-cell>{{ $a->date_label }} <span class="text-brand-700">{{ $a->time_label }}</span></dd></div>
                @unless ($isDoc)<div><dt class="text-xs text-slate-400">الكود</dt><dd class="font-mono font-bold" dir="ltr">{{ $a->code }}</dd></div>@endunless
                <div><dt class="text-xs text-slate-400">النوع</dt><dd>{{ $a->user_id ? 'بحساب' : 'بدون حساب' }}</dd></div>
            </dl>
            @if ($a->notes)<p class="mt-2 rounded-lg bg-slate-50 p-2 text-xs text-slate-600">ملاحظة: {{ $a->notes }}</p>@endif
            <div class="mt-3" data-actions-cell>@include('admin._actions', ['a' => $a])</div>
        </div>
    @empty
        <div class="card py-12 text-center text-slate-400">مفيش حجوزات</div>
    @endforelse
</div>

<div class="mt-4">{{ $appointments->links() }}</div>

@include('admin._shared-modals')
@endsection

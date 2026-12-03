@extends('layouts.admin')
@section('title', 'الحجوزات')

@section('content')
@php
    $isDoc = auth('staff')->user()->isDoctor();
    $statusLabels = $isDoc ? collect(\App\Models\Appointment::STATUS_LABELS)->only(\App\Models\Appointment::DOCTOR_VISIBLE)->all() : \App\Models\Appointment::STATUS_LABELS;
    $byStatus = $stats['by_status'];
    $totalAll = max(1, array_sum(array_map(fn ($k) => (int) ($byStatus[$k] ?? 0), array_keys($statusLabels))));

    // الأرقام الأساسية في شريط واحد (مش 4 كروت منفصلة)
    $strip = [
        ['حجوزات النهاردة', (int) $stats['today'], 'text-brand-700 dark:text-brand-300'],
        ['قيد الانتظار', (int) $stats['pending'], 'text-amber-600 dark:text-amber-400'],
        ['مؤكدة جاية', (int) $stats['confirmed'], 'text-emerald-600 dark:text-emerald-400'],
        ['ملغية', (int) $stats['cancelled'], 'text-rose-600 dark:text-rose-400'],
    ];
    if ($isDoc) {
        $strip = [$strip[0], $strip[2]];
    }

    // الحالات مرتّبة بالعدد (أشرطة أفقية) — مش ليستة شيبات
    $statusRows = [];
    foreach ($statusLabels as $k => $label) {
        $statusRows[$k] = ['label' => $label, 'count' => (int) ($byStatus[$k] ?? 0)];
    }
    uasort($statusRows, fn ($a, $b) => $b['count'] <=> $a['count']);

    $weekMax = max(1, (int) $stats['days']->max('count'));
    $topMax = max(1, (int) ($stats['top_doctors']->max('c') ?? 1));
    $next = $stats['next'] ?? null;

    $dynCss = '';
    foreach ($statusRows as $k => $r) {
        $dynCss .= '.st-fill-'.$k.'{width:'.($r['count'] ? max(3, (int) round($r['count'] / $totalAll * 100)) : 0).'%}';
    }
    foreach ($stats['days'] as $i => $d) {
        $dynCss .= '.wk-fill-'.$i.'{width:'.($d['count'] ? max(6, (int) round($d['count'] / $weekMax * 100)) : 2).'%}';
    }
    foreach ($stats['top_doctors'] as $i => $td) {
        $dynCss .= '.lb-fill-'.$i.'{width:'.max(4, (int) round(($td->c / $topMax) * 100)).'%}';
    }
@endphp
<style nonce="{{ request()->attributes->get('csp_nonce') }}">{!! $dynCss !!}</style>

{{-- ===== 1) شريط «النهاردة»: كارت واحد فيه الأرقام + أقرب حجز + إجراءات ===== --}}
<div class="grid gap-4 lg:grid-cols-3">
    <div class="card lg:col-span-2 !p-0">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 px-5 py-4 dark:border-navy-700/60">
            <div>
                <p class="text-[11px] font-extrabold tracking-wide text-slate-400">{{ $isDoc ? 'يومك' : 'النهاردة' }} · {{ now()->locale('ar')->isoFormat('dddd D MMMM') }}</p>
                <h2 class="mt-1 text-lg font-black text-slate-900 dark:text-white">{{ $isDoc ? 'حالاتك المؤكدة' : 'ملخّص العيادة' }}</h2>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                @unless ($isDoc)
                    <a href="{{ route('admin.dashboard', ['status' => 'pending']) }}" class="btn btn-secondary btn-sm"><x-icon name="clock" class="h-4 w-4" /> راجع الانتظار ({{ (int) $stats['pending'] }})</a>
                    <a href="{{ route('admin.bookings.create') }}" class="btn btn-primary btn-sm"><x-icon name="plus" class="h-4 w-4" /> حجز جديد</a>
                @endunless
            </div>
        </div>
        <div class="grid grid-cols-2 divide-slate-100 sm:grid-cols-4 sm:divide-x sm:divide-x-reverse dark:divide-navy-700/60">
            @foreach ($strip as [$label, $num, $tone])
                <div class="px-5 py-5 text-center sm:text-start">
                    <div class="text-3xl font-black leading-none tabular-nums {{ $tone }}">{{ $num }}</div>
                    <div class="mt-1.5 text-[11px] font-bold text-slate-400">{{ $label }}</div>
                </div>
            @endforeach
        </div>
    </div>

    {{-- أقرب حجز --}}
    <div class="card !p-0">
        <div class="border-b border-slate-100 px-5 py-4 dark:border-navy-700/60">
            <p class="text-[11px] font-extrabold tracking-wide text-slate-400">أقرب حجز</p>
        </div>
        @if ($next)
            <div class="px-5 py-4">
                <div class="flex items-center gap-3">
                    <span class="grid h-12 w-12 shrink-0 place-items-center rounded-2xl bg-brand-50 text-brand-700 dark:bg-brand-500/15 dark:text-brand-300">
                        <span class="text-[13px] font-black leading-none">{{ \App\Support\TimeFmt::display($next->start_time) }}</span>
                    </span>
                    <div class="min-w-0">
                        <div class="break-words text-sm font-extrabold text-slate-900 dark:text-white">{{ $next->patient_name }}</div>
                        <div class="mt-0.5 flex items-center gap-1.5 text-[11px] font-semibold text-slate-500 dark:text-slate-400">
                            <span class="dcol-{{ $next->doctor->id }} h-1.5 w-1.5 rounded-full"></span>
                            <span class="break-words">{{ $next->doctor->name }}</span>
                        </div>
                    </div>
                </div>
                <div class="mt-3 flex items-center justify-between gap-2">
                    @include('partials.status-badge', ['status' => $next->status, 'label' => $next->status_label])
                    <a href="{{ route('admin.appointments.show', $next) }}" class="text-[11px] font-black text-brand-700 hover:underline dark:text-brand-300">التفاصيل ←</a>
                </div>
            </div>
        @else
            <p class="px-5 py-8 text-center text-sm font-semibold text-slate-400">مفيش حجوزات جاية.</p>
        @endif
    </div>
</div>

{{-- ===== 2) أسبوعك (ليستة أيام) + الحالات (أشرطة مرتّبة) ===== --}}
<div class="mt-4 grid gap-4 lg:grid-cols-2">
    <div class="card">
        <div class="mb-4 flex items-center justify-between">
            <h2 class="panel-title">أسبوعك</h2>
            <span class="panel-sub">الشهر: {{ (int) $stats['month_total'] }}</span>
        </div>
        <ul class="space-y-2.5">
            @foreach ($stats['days'] as $i => $d)
                <li class="flex items-center gap-3">
                    <span class="w-20 shrink-0 text-[11px] font-extrabold text-slate-500 dark:text-slate-400">{{ $d['day'] }}</span>
                    <span class="w-10 shrink-0 text-[11px] font-bold tabular-nums text-slate-400" dir="ltr">{{ $d['date'] }}</span>
                    <span class="mini-track flex-1"><span class="wk-fill-{{ $i }} block h-full rounded-full bg-brand-500"></span></span>
                    <span class="w-6 text-end text-[13px] font-black tabular-nums text-slate-900 dark:text-white">{{ $d['count'] }}</span>
                </li>
            @endforeach
        </ul>
    </div>

    <div class="card">
        <div class="mb-4 flex items-center justify-between">
            <h2 class="panel-title">الحالات</h2>
            <span class="panel-sub">إجمالي {{ array_sum(array_column($statusRows, 'count')) }}</span>
        </div>
        <ul class="space-y-3">
            @foreach ($statusRows as $k => $r)
                <li>
                    <div class="flex items-center justify-between gap-2 text-[12px]">
                        <span class="flex items-center gap-1.5 font-bold text-slate-600 dark:text-slate-300">
                            <span class="dot-{{ $k }} h-2 w-2 rounded-full"></span>{{ $r['label'] }}
                        </span>
                        <span class="tabular-nums font-black text-slate-900 dark:text-white">{{ $r['count'] }}
                            <span class="text-[10px] font-bold text-slate-400">{{ (int) round($r['count'] / $totalAll * 100) }}%</span>
                        </span>
                    </div>
                    <div class="mt-1.5 h-2 overflow-hidden rounded-full bg-slate-100 dark:bg-navy-800">
                        <span class="st-fill-{{ $k }} dot-{{ $k }} block h-full rounded-full"></span>
                    </div>
                </li>
            @endforeach
        </ul>
    </div>
</div>

{{-- ===== 3) الأكثر حجزًا: جدول ترتيب ===== --}}
@unless ($isDoc)
<div class="card mt-4">
    <div class="mb-3 flex items-center justify-between">
        <h2 class="panel-title">الأكثر حجزًا</h2>
        @if (auth('staff')->user()->isAdminLevel())
            <a href="{{ route('admin.doctors.index') }}" class="text-[11px] font-black text-brand-700 hover:underline dark:text-brand-300">كل الأطباء ←</a>
        @endif
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead>
                <tr class="text-[11px] font-bold text-slate-400">
                    <th class="w-8 pb-2 text-start">#</th>
                    <th class="pb-2 text-start">الدكتور</th>
                    <th class="w-1/2 pb-2 text-start">الحصة</th>
                    <th class="w-14 pb-2 text-end">حجوزات</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 dark:divide-navy-700/60">
                @forelse ($stats['top_doctors'] as $i => $td)
                    <tr>
                        <td class="py-2.5 text-[11px] font-black text-slate-400">{{ $i + 1 }}</td>
                        <td class="py-2.5">
                            <span class="flex items-center gap-2">
                                <span class="dcol-{{ $td->id }} grid h-7 w-7 shrink-0 place-items-center rounded-full text-[11px] font-black text-white">{{ mb_substr(trim(preg_replace('/^(د\.?|دكتور|دكتورة)\s*/u', '', $td->name)), 0, 1) }}</span>
                                <span class="break-words font-bold leading-5 text-slate-800 dark:text-slate-100">{{ $td->name }}</span>
                            </span>
                        </td>
                        <td class="py-2.5 pe-3"><span class="mini-track block"><span class="lb-fill-{{ $i }} block h-full rounded-full bg-brand-500"></span></span></td>
                        <td class="py-2.5 text-end text-[13px] font-black tabular-nums text-slate-900 dark:text-white">{{ $td->c }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="py-6 text-center text-sm font-semibold text-slate-400">مفيش حجوزات لسه.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endunless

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
        <input name="q" id="dashSearch" value="{{ request('q') }}" placeholder="بحث: اسم / موبايل / كود" class="input ps-10" data-live-search>
    </div>
    <select name="doctor" aria-label="الدكتور" class="input !w-auto min-w-[9rem] flex-1 sm:flex-none">
        <option value="">كل الأطباء</option>
        @foreach ($doctors as $d)<option value="{{ $d->id }}" @selected(request('doctor') == $d->id)>{{ $d->displayName() }}</option>@endforeach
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

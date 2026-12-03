@extends('layouts.admin')
@section('title', 'الحجوزات')

@section('content')
@php
    $isDoc = auth('staff')->user()->isDoctor();
    // الدكتور بيشوف الحالات المؤكدة وبعدها بس (مفيش انتظار/إلغاء/رفض)
    $statusLabels = $isDoc ? collect(\App\Models\Appointment::STATUS_LABELS)->only(\App\Models\Appointment::DOCTOR_VISIBLE)->all() : \App\Models\Appointment::STATUS_LABELS;
    $byStatus = $stats['by_status'];
    $totalAll = max(1, array_sum(array_map(fn ($k) => (int) ($byStatus[$k] ?? 0), array_keys($statusLabels))));

    // كروت المؤشرات: الرقم + سطر توضيحي + نسبة من الإجمالي + شريط
    $cards = [
        ['حجوزات النهاردة', (int) $stats['today'], 'calendar-check', 'bg-brand-50 text-brand-700 dark:bg-brand-500/15 dark:text-brand-300', 'bg-brand-500',
            'النهاردة في الجدول', (int) round(min(100, $stats['today'] / max(1, $stats['month_total']) * 100))],
        ['قيد الانتظار', (int) $stats['pending'], 'clock', 'bg-amber-50 text-amber-600 dark:bg-amber-500/15 dark:text-amber-300', 'bg-amber-500',
            'مستنية تأكيد العيادة', (int) round(min(100, $stats['pending'] / $totalAll * 100))],
        ['مؤكدة (جاية)', (int) $stats['confirmed'], 'check-circle', 'bg-emerald-50 text-emerald-600 dark:bg-emerald-500/15 dark:text-emerald-300', 'bg-emerald-500',
            'مؤكدة ولسه جاية', (int) round(min(100, $stats['confirmed'] / $totalAll * 100))],
        ['ملغية', (int) $stats['cancelled'], 'x-circle', 'bg-rose-50 text-rose-600 dark:bg-rose-500/15 dark:text-rose-300', 'bg-rose-500',
            'ملغية + مرفوضة', (int) round(min(100, $stats['cancelled'] / $totalAll * 100))],
    ];
    if ($isDoc) {
        $cards = [$cards[0], $cards[2]];
    }

    // صفوف توزيع الحالات (نسبة + عدد) — العرض بيتحسب هنا ويتكتب في <style nonce> (ممنوع style مضمّن)
    $statusRows = [];
    foreach ($statusLabels as $k => $label) {
        $c = (int) ($byStatus[$k] ?? 0);
        $statusRows[$k] = ['label' => $label, 'count' => $c, 'pct' => (int) round($c / $totalAll * 100)];
    }
    $topMax = max(1, (int) ($stats['top_doctors']->max('c') ?? 1));

    $dynCss = '';
    foreach ($cards as $i => $c) {
        $dynCss .= '.kpi-fill-'.$i.'{width:'.max(2, (int) $c[6]).'%}';
    }
    foreach ($statusRows as $k => $r) {
        $dynCss .= '.seg-'.$k.'{width:'.($r['count'] ? max(1, $r['pct']) : 0).'%}';
    }
    foreach ($stats['top_doctors'] as $i => $td) {
        $dynCss .= '.td-fill-'.$i.'{width:'.max(3, (int) round(($td->c / $topMax) * 100)).'%}';
    }
@endphp
<style nonce="{{ request()->attributes->get('csp_nonce') }}">{!! $dynCss !!}</style>

{{-- ===== مؤشرات سريعة ===== --}}
<div class="grid grid-cols-2 gap-3 sm:gap-4 lg:grid-cols-4">
    @foreach ($cards as $i => [$label, $num, $ic, $tint, $bar, $hint, $share])
        <div class="kpi-card">
            <div class="flex items-start justify-between gap-2">
                <div class="min-w-0">
                    <p class="kpi-label">{{ $label }}</p>
                    <p class="kpi-num">{{ $num }}</p>
                </div>
                <span class="grid h-10 w-10 shrink-0 place-items-center rounded-xl {{ $tint }}"><x-icon :name="$ic" class="h-5 w-5" /></span>
            </div>
            <div class="mt-3 flex items-center justify-between gap-2">
                <span class="kpi-hint truncate">{{ $hint }}</span>
                <span class="kpi-share">{{ $share }}%</span>
            </div>
            <div class="kpi-track"><span class="kpi-fill-{{ $i }} block h-full rounded-full {{ $bar }}"></span></div>
        </div>
    @endforeach
</div>

<div class="mt-5 grid gap-4 lg:grid-cols-3">
    {{-- الرسم البياني --}}
    <div class="card lg:col-span-2">
        <div class="mb-5 flex flex-wrap items-start justify-between gap-3">
            <div>
                <h2 class="panel-title">الحجوزات في الـ 7 أيام الجاية</h2>
                <p class="panel-sub mt-1">حجوزات الشهر ده: <b class="text-slate-700 dark:text-slate-200">{{ $stats['month_total'] }}</b> · النهاردة: <b class="text-slate-700 dark:text-slate-200">{{ $stats['today'] }}</b></p>
            </div>
            <span class="inline-flex items-center gap-1.5 rounded-full bg-brand-50 px-3 py-1 text-[11px] font-black text-brand-700 ring-1 ring-brand-100 dark:bg-brand-500/10 dark:text-brand-300 dark:ring-brand-500/30">
                <span class="h-1.5 w-1.5 rounded-full bg-cyan-500"></span> النهاردة
            </span>
        </div>
        @include('partials.bar-chart', ['days' => $stats['days']])
    </div>

    {{-- توزيع الحالات + الأكثر حجزًا --}}
    <div class="flex flex-col gap-4">
        <div class="card">
            <div class="mb-4 flex items-center justify-between">
                <h2 class="panel-title">توزيع الحالات</h2>
                <span class="panel-sub">إجمالي {{ array_sum(array_map(fn ($r) => $r['count'], $statusRows)) }}</span>
            </div>
            <div class="seg-track">
                @foreach ($statusRows as $k => $r)
                    @continue(! $r['count'])
                    <span class="seg-{{ $k }} dot-{{ $k }} h-full" title="{{ $r['label'] }}: {{ $r['count'] }}"></span>
                @endforeach
            </div>
            <ul class="mt-4 space-y-2.5">
                @foreach ($statusRows as $k => $r)
                    <li class="flex items-center gap-2 text-sm">
                        <span class="dot-{{ $k }} h-2 w-2 shrink-0 rounded-full"></span>
                        <span class="min-w-0 flex-1 truncate font-semibold text-slate-600 dark:text-slate-300">{{ $r['label'] }}</span>
                        <span class="tabular-nums font-black text-slate-900 dark:text-white">{{ $r['count'] }}</span>
                        <span class="w-9 text-end text-[11px] font-bold tabular-nums text-slate-400">{{ $r['pct'] }}%</span>
                    </li>
                @endforeach
            </ul>
        </div>

        @unless ($isDoc)
        <div class="card flex-1">
            <h2 class="panel-title mb-4">الأكثر حجزًا</h2>
            <ol class="space-y-3">
                @forelse ($stats['top_doctors'] as $i => $td)
                    <li class="flex items-center gap-2.5">
                        <span class="rank-badge">{{ $i + 1 }}</span>
                        <span class="dcol-{{ $td->id }} grid h-7 w-7 shrink-0 place-items-center rounded-full text-[11px] font-black text-white">{{ mb_substr(trim(preg_replace('/^(د\.?|دكتور|دكتورة)\s*/u', '', $td->name)), 0, 1) }}</span>
                        <div class="min-w-0 flex-1">
                            <div class="line-clamp-2 text-[13px] font-bold leading-5 text-slate-800 dark:text-slate-100">{{ $td->name }}</div>
                            <div class="mini-track"><span class="td-fill-{{ $i }} block h-full rounded-full bg-brand-500"></span></div>
                        </div>
                        <span class="tabular-nums text-sm font-black text-slate-900 dark:text-white">{{ $td->c }}</span>
                    </li>
                @empty
                    <li class="text-sm font-semibold text-slate-400">مفيش حجوزات لسه.</li>
                @endforelse
            </ol>
        </div>
        @endunless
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

@extends('layouts.admin')
@section('title', 'الحجوزات')

@section('content')
@php
    $isDoc = auth('staff')->user()->isDoctor();
    $me = auth('staff')->user();
    $statusLabels = $isDoc ? collect(\App\Models\Appointment::STATUS_LABELS)->only(\App\Models\Appointment::DOCTOR_VISIBLE)->all() : \App\Models\Appointment::STATUS_LABELS;
    $byStatus = $stats['by_status'];

    // الأرقام: ميتاداتا صغيرة تحت العنوان — مش كروت
    $meta = [['حجوزات النهارده', (int) $stats['today']]];
    if (! $isDoc) {
        $meta[] = ['انتظار', (int) $stats['pending']];
        $meta[] = ['مؤكدة جاية', (int) $stats['confirmed']];
        $meta[] = ['ملغية', (int) $stats['cancelled']];
    }
    $next = $stats['next'] ?? null;

    // تجميع الحجوزات باليوم عشان تبقى خط زمني مقروء
    $groups = $appointments->getCollection()->groupBy(fn ($a) => $a->date_label);
    $isTodayGroup = fn ($rows) => $rows->first()->date->isToday();
@endphp

{{-- ===== رأس الصفحة: العنوان + الأرقام الصغيرة + الإجراء الأساسي ===== --}}
<div class="bk-head">
    <div class="bk-head-main">
        <h1 class="bk-title">{{ $isDoc ? 'حالاتي' : 'الحجوزات' }}</h1>
        <p class="bk-sub">{{ now()->locale('ar')->isoFormat('dddd D MMMM Y') }} · {{ $isDoc ? 'حالاتك المؤكدة · '.(int) $stats['today'].' النهاردة' : 'كل حجوزات العيادة' }}</p>
    </div>
    <div class="bk-head-actions">
        @unless ($isDoc)
            <a href="{{ route('admin.bookings.create') }}" class="btn btn-primary btn-sm"><x-icon name="plus" class="h-4 w-4" /> حجز جديد</a>
            @if ($me->isAdminLevel())
                <a href="{{ route('admin.export', request()->only(['q', 'doctor', 'status', 'date'])) }}" class="btn btn-secondary btn-sm" title="تصدير CSV بنفس الفلاتر"><x-icon name="send" class="h-4 w-4" /> تصدير</a>
            @endif
        @endunless
    </div>
</div>

@unless ($isDoc)
<div class="bk-meta">
    @foreach ($meta as [$label, $num])
        <div class="bk-meta-item">
            <span class="bk-meta-num">{{ $num }}</span>
            <span class="bk-meta-label">{{ $label }}</span>
        </div>
    @endforeach
</div>
@endunless

{{-- ===== أدوات التصفية: شريط واحد ملزوق ===== --}}
@unless ($isDoc)
<form method="GET" class="bk-toolbar" data-filter-form>
    <div class="bk-search">
        <span class="bk-search-icon"><x-icon name="search" class="h-4 w-4" /></span>
        <input name="q" id="dashSearch" value="{{ request('q') }}" placeholder="بحث: اسم / موبايل / كود" class="bk-search-input" data-live-search>
    </div>
    <select name="doctor" aria-label="الدكتور" class="bk-select">
        <option value="">كل الأطباء</option>
        @foreach ($doctors as $d)<option value="{{ $d->id }}" @selected(request('doctor') == $d->id)>{{ $d->displayName() }}</option>@endforeach
    </select>
    <select name="status" aria-label="الحالة" class="bk-select">
        <option value="">كل الحالات</option>
        @foreach ($statusLabels as $k => $v)<option value="{{ $k }}" @selected(request('status') === $k)>{{ $v }}</option>@endforeach
    </select>
    <input type="date" name="date" aria-label="التاريخ" value="{{ request('date') }}" class="bk-select">
    <button class="btn btn-primary btn-sm">بحث</button>
    <a href="{{ route('admin.dashboard', ['all' => 1]) }}" class="btn btn-secondary btn-sm" title="كل الحجوزات حتى القديمة">الكل</a>
    @if (request()->hasAny(['q', 'doctor', 'status', 'date', 'all']))
        <a href="{{ route('admin.dashboard') }}" class="bk-clear" title="مسح الفلاتر"><x-icon name="reset" class="h-3.5 w-3.5" /> مسح الفلاتر</a>
    @endif
</form>
@endunless

@if ($next)
<a href="{{ route('admin.appointments.show', $next) }}" class="bk-upnext">
    <span class="bk-upnext-tag"><x-icon name="clock" class="h-3.5 w-3.5" /> الجاي حالًا</span>
    <span class="bk-upnext-time">{{ $next->date->isToday() ? '' : $next->date->locale('ar')->isoFormat('D MMMM').' · ' }}{{ \App\Support\TimeFmt::display($next->start_time) }}</span>
    <span class="bk-upnext-name">{{ $next->patient_name }}</span>
    @unless ($isDoc)
        <span class="bk-upnext-doc"><span class="dcol-{{ $next->doctor->id }} bk-doc-dot"></span>{{ $next->doctor->name }}</span>
    @endunless
    <span class="bk-upnext-go"><x-icon name="chevron-left" class="h-4 w-4" /></span>
</a>
@endif

@if ($isDoc)
<div class="bk-tabs">
    <a href="{{ route('admin.dashboard') }}" class="bk-tab {{ ! request()->boolean('all') ? 'is-on' : '' }}"><x-icon name="calendar" class="h-4 w-4" /> النهاردة والجاية</a>
    <a href="{{ route('admin.dashboard', ['all' => 1]) }}" class="bk-tab {{ request()->boolean('all') ? 'is-on' : '' }}"><x-icon name="clipboard-check" class="h-4 w-4" /> السجل (اللي فات)</a>
</div>
@endif

{{-- ===== خط زمني بالحجوزات ===== --}}
<div class="bk-list">
    @forelse ($groups as $dayLabel => $rows)
        <section class="bk-day">
            <header class="bk-day-head">
                <span class="bk-day-title">
                    @if ($isTodayGroup($rows))<span class="bk-day-today">النهاردة</span> · @endif{{ $dayLabel }}
                </span>
                <span class="bk-day-count">{{ $rows->count() }} {{ $rows->count() === 1 ? 'حجز' : 'حجوزات' }}</span>
            </header>
            <ul class="bk-rows">
                @foreach ($rows as $a)
                    <li class="bk-row" data-appt-row data-details-url="{{ route('admin.appointments.panel', [$a, 'details']) }}">
                        <div class="bk-time" data-when-cell>
                            <span class="bk-time-val">{{ \App\Support\TimeFmt::display($a->start_time) }}</span>
                            <span class="bk-time-dur">{{ $a->doctor->slot_minutes }}د</span>
                        </div>
                        <div class="bk-who">
                            <span class="bk-name">{{ $a->patient_name }}</span>
                            <span class="bk-sub2">
                                @if ($isDoc)
                                    <span class="bk-svc">{{ $a->service?->name ?? 'كشف عادي' }}</span>
                                @else
                                    <a dir="ltr" href="{{ \App\Support\WhatsApp::telUrl($a->patient_phone) }}" class="bk-phone">{{ $a->patient_phone }}</a>
                                    <span class="bk-dot-sep">·</span>
                                    <span class="bk-code" dir="ltr">{{ $a->code }}</span>
                                @endif
                            </span>
                        </div>
                        <div class="bk-doc">
                            @unless ($isDoc)
                                <span class="bk-doc-line">
                                    <span class="dcol-{{ $a->doctor->id }} bk-doc-dot"></span>
                                    <span class="bk-doc-name">{{ $a->doctor->name }}</span>
                                </span>
                                <span class="bk-service">{{ $a->service?->name ?? 'كشف عادي' }}</span>
                            @endunless
                        </div>
                        <div class="bk-status" data-status-cell>@include('partials.status-badge', ['status' => $a->status, 'label' => $a->status_label])</div>
                        <div class="bk-actions" data-actions-cell>@include('admin._actions', ['a' => $a])</div>
                    </li>
                @endforeach
            </ul>
        </section>
    @empty
        <div class="bk-empty">
            <x-icon name="calendar" class="h-6 w-6" />
            <p>مفيش حجوزات بالفلاتر دي.</p>
        </div>
    @endforelse
</div>

<div class="mt-4">{{ $appointments->links() }}</div>

@include('admin._shared-modals')
@endsection

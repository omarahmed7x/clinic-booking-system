@extends('layouts.admin')
@section('title', 'السجل')

@section('content')
@php
    $tabLabels = [
        'void' => ['ملغية / مرفوضة / ما حضرتش', 'history'],
        'deleted' => ['محذوفة', 'trash'],
        'activity' => ['سجل النشاط', 'activity'],
    ];
    $statusStyles = [
        'cancelled' => 'bg-rose-50 text-rose-600 ring-1 ring-rose-200',
        'rejected' => 'bg-rose-50 text-rose-600 ring-1 ring-rose-200',
        'no_show' => 'bg-slate-100 text-slate-600 ring-1 ring-slate-300',
        'deleted' => 'bg-slate-100 text-slate-500 ring-1 ring-slate-300',
    ];
@endphp

<div class="bk-head">
    <div class="bk-head-main">
        <h1 class="bk-title">السجل</h1>
        <p class="bk-sub">كل حجز اتلغى أو اتحذف، ومين عمل إيه — لصاحب العيادة بس</p>
    </div>
</div>

<div class="bk-tabs rg-tabs">
    @foreach ($tabLabels as $key => [$label, $icon])
        <a href="{{ route('admin.registry', array_filter(['tab' => $key, 'q' => $q ?: null, 'doctor' => request('doctor'), 'from' => request('from'), 'to' => request('to')])) }}"
           class="bk-tab {{ $tab === $key ? 'is-on' : '' }}">
            <x-icon :name="$icon" class="h-4 w-4" /> {{ $label }}
            <span class="rg-count">{{ $counts[$key] }}</span>
        </a>
    @endforeach
</div>

@if ($tab !== 'activity')
<div class="sticky-tools">
<form method="GET" class="bk-toolbar">
    <input type="hidden" name="tab" value="{{ $tab }}">
    <div class="bk-search">
        <span class="bk-search-icon"><x-icon name="search" class="h-4 w-4" /></span>
        <input name="q" value="{{ $q }}" placeholder="بحث: اسم / موبايل / كود" class="bk-search-input">
    </div>
    <select name="doctor" class="bk-select" aria-label="الدكتور">
        <option value="">كل الأطباء</option>
        @foreach ($doctors as $d)<option value="{{ $d->id }}" @selected(request('doctor') == $d->id)>{{ $d->displayName() }}</option>@endforeach
    </select>
    <input type="date" name="from" value="{{ request('from') }}" class="bk-select" aria-label="من تاريخ">
    <input type="date" name="to" value="{{ request('to') }}" class="bk-select" aria-label="إلى تاريخ">
    <button class="btn btn-primary btn-sm">بحث</button>
    @if (filled(request('q')) || filled(request('doctor')) || filled(request('from')) || filled(request('to')))
        <a href="{{ route('admin.registry', ['tab' => $tab]) }}" class="bk-clear" title="إظهار كل السجلات"><x-icon name="reset" class="h-3.5 w-3.5" /> إظهار الكل</a>
    @endif
</form>
@else
<div class="sticky-tools">
<form method="GET" class="bk-toolbar">
    <input type="hidden" name="tab" value="activity">
    <div class="bk-search">
        <span class="bk-search-icon"><x-icon name="search" class="h-4 w-4" /></span>
        <input name="q" value="{{ $q }}" placeholder="بحث في النشاط: الإجراء أو الموظف" class="bk-search-input">
    </div>
    <button class="btn btn-primary btn-sm">بحث</button>
</form>
</div>
@endif

@if ($tab === 'activity')
    <div class="bk-list">
        <section class="bk-day">
            <header class="bk-day-head">
                <span class="bk-day-title">آخر {{ $logs->count() }} حركة</span>
                <span class="bk-day-count">{{ $counts['activity'] }} إجمالي</span>
            </header>
            <ul class="bk-rows">
                {{-- v47: رأس أعمدة ثابت فوق السجل — الوقت / الإجراء / الموظف / التفاصيل --}}
                <li class="rg-act rg-act-head">
                    <span>الوقت</span>
                    <span>الإجراء</span>
                    <span>الموظف</span>
                    <span>التفاصيل</span>
                </li>
                @forelse ($logs as $log)
                    <li class="rg-act">
                        <span class="rg-act-time">{{ \Illuminate\Support\Carbon::parse($log->created_at)->locale('ar')->isoFormat('D MMM · h:mm a') }}</span>
                        <span class="rg-act-label">{{ \App\Support\Audit::label($log->action) }}</span>
                        <span class="rg-act-actor">{{ $log->actor_label ?: 'النظام' }}</span>
                        <span class="rg-act-subject">{{ $log->subject_type ? $log->subject_type.' #'.$log->subject_id : '' }}</span>
                    </li>
                @empty
                    <li class="rg-empty">مفيش حركات مسجّلة.</li>
                @endforelse
            </ul>
        </section>
    </div>
    <div class="mt-4">{{ $logs->links() }}</div>
@else
    <div class="bk-list">
        <section class="bk-day">
            <header class="bk-day-head">
                <span class="bk-day-title">{{ $tabLabels[$tab][0] }}</span>
                <span class="bk-day-count">{{ $appointments->total() }} حجز</span>
            </header>
            <ul class="bk-rows">
                @forelse ($appointments as $a)
                    <li class="rg-row">
                        <div class="rg-when">
                            <span class="rg-date">{{ $a->date->locale('ar')->isoFormat('D MMM Y') }}</span>
                            <span class="rg-time">{{ \App\Support\TimeFmt::display($a->start_time) }}</span>
                        </div>
                        <div class="bk-who">
                            <span class="bk-name">{{ $a->patient_name }}</span>
                            <span class="bk-sub2">
                                <a dir="ltr" href="{{ \App\Support\WhatsApp::telUrl($a->patient_phone) }}" class="bk-phone">{{ $a->patient_phone }}</a>
                                <span class="bk-dot-sep">·</span>
                                <span class="bk-code" dir="ltr">{{ $a->code }}</span>
                            </span>
                        </div>
                        <div class="bk-doc">
                            <span class="dcol-{{ $a->doctor_id }} bk-doc-dot"></span>
                            <span class="bk-doc-name">{{ $a->doctor->name ?? '—' }}</span>
                            <span class="bk-service">{{ $a->service?->name ?? 'كشف عادي' }}</span>
                        </div>
                        <span class="badge {{ $tab === 'deleted' ? $statusStyles['deleted'] : ($statusStyles[$a->status] ?? '') }}">
                            {{ $tab === 'deleted' ? 'محذوف' : $a->status_label }}
                        </span>
                        <form method="POST" action="{{ route('admin.registry.restore', $a) }}"
                              data-confirm="الحجز هيرجع مؤكد على نفس الميعاد، والمريض هيوصله إشعار."
                              data-confirm-title="استعادة الحجز">
                            @csrf
                            @method('PATCH')
                            <button class="btn btn-success btn-sm"><x-icon name="repeat" class="h-4 w-4" /> استعادة</button>
                        </form>
                    </li>
                @empty
                    <li class="rg-empty">مفيش حجوزات في الباب ده.</li>
                @endforelse
            </ul>
        </section>
    </div>
    <div class="mt-4">{{ $appointments->links() }}</div>
@endif
@endsection

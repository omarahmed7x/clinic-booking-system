@extends('layouts.admin')
@section('title', 'التقارير')

@section('content')
@php $q = $query; @endphp

{{-- ترويسة الطباعة --}}
<div class="mb-4 hidden items-center gap-3 print:flex">
    @if ($logoUrl = \App\Models\Setting::logoUrl())
        <img src="{{ $logoUrl }}" alt="" class="h-12 w-12 object-contain">
    @endif
    <div>
        <div class="text-lg font-black">{{ config('clinic.name') }}</div>
        <div class="text-xs text-slate-500">الكشوفات المكتملة لكل دكتور · {{ $periodLabel }}</div>
    </div>
</div>

{{-- رأس الصفحة --}}
<div class="mb-4 flex flex-wrap items-end justify-between gap-3">
    <div>
        <h1 class="text-xl font-black text-slate-900 dark:text-white">التقارير</h1>
        <p class="mt-1 text-sm text-slate-500">الفترة: <span class="font-bold text-slate-700 dark:text-slate-300">{{ $periodLabel }}</span> · {{ $total }} كشف</p>
    </div>
    <div class="flex flex-wrap items-center gap-2">
        <a href="{{ route('admin.reports.export', $q) }}" class="btn btn-secondary btn-sm"><x-icon name="send" class="h-4 w-4" /> تصدير CSV</a>
        <button type="button" data-print class="btn btn-secondary btn-sm"><x-icon name="clipboard-check" class="h-4 w-4" /> طباعة</button>
    </div>
</div>

{{-- شريط الفلاتر: بيطبّق لوحده على طول --}}
<form method="GET" action="{{ route('admin.reports.index') }}" class="card mb-4 !p-3" data-auto-filter>
    <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-5">
        <div class="min-w-0">
            <label class="label" for="f-month">الشهر</label>
            <input type="month" id="f-month" name="month" class="input" value="{{ $month }}" data-auto>
        </div>
        <div class="min-w-0">
            <label class="label" for="f-doctor">الدكتور</label>
            <select id="f-doctor" name="doctor" class="input" data-auto>
                <option value="">كل الأطباء</option>
                @foreach ($doctors as $d)<option value="{{ $d->id }}" @selected($doctorId === $d->id)>{{ $d->name }}</option>@endforeach
            </select>
        </div>
        <div class="min-w-0">
            <label class="label" for="f-specialty">التخصص</label>
            <select id="f-specialty" name="specialty" class="input" data-auto>
                <option value="">كل التخصصات</option>
                @foreach ($specialties as $s)<option value="{{ $s->id }}" @selected($specialtyId === $s->id)>{{ $s->name }}</option>@endforeach
            </select>
        </div>
        <div class="min-w-0 sm:col-span-2 lg:col-span-2">
            <label class="label">مدى مخصص <span class="font-normal text-slate-400">(اختياري)</span></label>
            <div class="flex flex-wrap items-center gap-1.5">
                <input type="date" name="from" class="input min-w-0 flex-1 !px-2" value="{{ request('from') }}" data-auto aria-label="من يوم">
                <span class="text-xs font-bold text-slate-400">لـ</span>
                <input type="date" name="to" class="input min-w-0 flex-1 !px-2" value="{{ request('to') }}" data-auto aria-label="لحد يوم">
            </div>
        </div>
    </div>
    <div class="mt-3 flex flex-wrap items-center gap-2">
        <span class="text-xs font-bold text-slate-400">سريع:</span>
        <a href="{{ route('admin.reports.index', array_filter(['doctor' => $doctorId ?: null, 'specialty' => $specialtyId ?: null])) }}" class="pill-tab {{ ! request('from') && $month === today()->format('Y-m') ? 'is-active' : '' }}">الشهر الحالي</a>
        <a href="{{ route('admin.reports.index', array_filter(['month' => today()->subMonthNoOverflow()->format('Y-m'), 'doctor' => $doctorId ?: null, 'specialty' => $specialtyId ?: null])) }}" class="pill-tab">الشهر اللي فات</a>
        <a href="{{ route('admin.reports.index', array_filter(['from' => today()->subDays(89)->toDateString(), 'to' => today()->toDateString(), 'doctor' => $doctorId ?: null, 'specialty' => $specialtyId ?: null])) }}" class="pill-tab">آخر 90 يوم</a>
        @if ($doctorId || $specialtyId || request('from'))
            <a href="{{ route('admin.reports.index') }}" class="text-xs font-bold text-rose-600 hover:underline">مسح الفلاتر</a>
        @endif
        <noscript><button class="btn btn-primary btn-sm">عرض</button></noscript>
    </div>
</form>

@if ($showMoney)
<div class="mb-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
    <div class="card !p-4">
        <div class="flex items-center justify-between">
            <span class="text-xs font-bold text-slate-500">إجمالي قيمة الكشوفات</span>
            <span class="grid h-8 w-8 place-items-center rounded-full bg-slate-100 text-slate-500 dark:bg-navy-800"><x-icon name="chart" class="h-4 w-4" /></span>
        </div>
        <div class="mt-2 text-2xl font-black text-slate-900 dark:text-white">{{ number_format($sumRevenue, 0) }} <span class="text-sm font-bold text-slate-400">جنيه</span></div>
        <div class="mt-1 text-[11px] text-slate-400">{{ $total }} كشف مكتمل</div>
    </div>
    <div class="card !p-4 ring-1 ring-emerald-100 dark:ring-emerald-900">
        <div class="flex items-center justify-between">
            <span class="text-xs font-bold text-emerald-700 dark:text-emerald-300">نصيب العيادة</span>
            <span class="grid h-8 w-8 place-items-center rounded-full bg-emerald-50 text-emerald-600 dark:bg-emerald-500/15 dark:text-emerald-300"><x-icon name="building" class="h-4 w-4" /></span>
        </div>
        <div class="mt-2 text-2xl font-black text-emerald-700 dark:text-emerald-300">{{ number_format($sumClinic, 0) }} <span class="text-sm font-bold text-slate-400">جنيه</span></div>
        <div class="mt-1 text-[11px] text-slate-400">النسبة الافتراضية {{ $defaultPercent }}%</div>
    </div>
    <div class="card !p-4 ring-1 ring-brand-100 dark:ring-brand-900">
        <div class="flex items-center justify-between">
            <span class="text-xs font-bold text-brand-700 dark:text-brand-300">نصيب الأطباء</span>
            <span class="grid h-8 w-8 place-items-center rounded-full bg-brand-50 text-brand-600 dark:bg-brand-500/15 dark:text-brand-300"><x-icon name="stethoscope" class="h-4 w-4" /></span>
        </div>
        <div class="mt-2 text-2xl font-black text-brand-700 dark:text-brand-300">{{ number_format($sumDoctors, 0) }} <span class="text-sm font-bold text-slate-400">جنيه</span></div>
        <div class="mt-1 text-[11px] text-slate-400">{{ 100 - $defaultPercent }}% للأطباء</div>
    </div>
    <div class="card !p-4">
        <div class="flex items-center justify-between">
            <span class="text-xs font-bold text-slate-500">متوسط قيمة الكشف</span>
            <span class="grid h-8 w-8 place-items-center rounded-full bg-slate-100 text-slate-500 dark:bg-navy-800"><x-icon name="filter" class="h-4 w-4" /></span>
        </div>
        <div class="mt-2 text-2xl font-black text-slate-900 dark:text-white">{{ number_format($avgFee, 0) }} <span class="text-sm font-bold text-slate-400">جنيه</span></div>
        <div class="mt-1 text-[11px] text-slate-400">إجمالي القيمة ÷ {{ $total }}</div>
    </div>
</div>

<p class="mb-4 text-xs text-slate-400">كل المبالغ بتتحسب لحظة فتح التقرير من نسبة العيادة الحالية — مفيش أرقام محفوظة، فتغيير النسبة بيغيّر أرقام كل الفترات فورًا.</p>
@endif

<div class="grid gap-4 {{ $showMoney ? 'lg:grid-cols-5' : '' }}">
    @if ($showMoney)
    <div class="card lg:col-span-5">
        <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
            <h2 class="flex items-center gap-2 text-base font-extrabold text-slate-900 dark:text-white"><x-icon name="chart" class="h-5 w-5 text-brand-600" /> إيراد كل دكتور</h2>
            <span class="text-[11px] font-bold text-slate-400">مرتّب من الأعلى إيرادًا</span>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full min-w-[30rem] text-sm">
                <thead>
                    <tr class="text-[11px] font-bold text-slate-400">
                        <th class="w-8 pb-2 text-start">#</th>
                        <th class="pb-2 text-start">الدكتور</th>
                        <th class="pb-2 text-center">كشوفات</th>
                        <th class="pb-2 text-end">الإجمالي</th>
                        <th class="pb-2 text-end">العيادة</th>
                        <th class="pb-2 text-end">الدكتور</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($rows as $i => $row)
                        <tr class="border-t border-slate-100 dark:border-navy-800 {{ $row->revenue > 0 ? '' : 'text-slate-400 dark:text-slate-500' }}">
                            <td class="py-2.5"><span class="rank-pill">{{ $i + 1 }}</span></td>
                            <td class="py-2.5 pe-2">
                                <a href="{{ route('admin.reports.index', array_filter(['month' => $month, 'doctor' => $row->id, 'specialty' => $specialtyId ?: null, 'from' => request('from'), 'to' => request('to')])) }}"
                                   class="block truncate font-bold {{ $row->revenue > 0 ? 'text-slate-800 hover:text-brand-700 hover:underline dark:text-slate-100' : 'text-slate-400' }}">{{ $row->name }}</a>
                                <span class="text-[11px] text-slate-400">{{ $row->specialty ?: 'بدون تخصص' }} · {{ $row->percent }}% للعيادة</span>
                            </td>
                            <td class="py-2.5 text-center font-bold">{{ $row->done }}</td>
                            <td class="py-2.5 text-end font-black {{ $row->revenue > 0 ? 'text-slate-900 dark:text-white' : '' }}">{{ number_format($row->revenue, 0) }}</td>
                            <td class="py-2.5 text-end font-bold text-emerald-700 dark:text-emerald-400">{{ number_format($row->clinic, 0) }}</td>
                            <td class="py-2.5 text-end font-bold text-brand-700 dark:text-brand-300">{{ number_format($row->doctorShare, 0) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="py-6 text-center text-sm text-slate-400">مفيش بيانات في الفترة دي.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    @endif

    <div class="card lg:col-span-5">
        <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
            <h2 class="flex items-center gap-2 text-base font-extrabold text-slate-900 dark:text-white"><x-icon name="stethoscope" class="h-5 w-5 text-brand-600" /> تفصيل كل دكتور، {{ $periodLabel }}</h2>
            <div class="text-sm font-bold text-slate-500">الإجمالي: <span class="text-2xl font-black text-emerald-700 dark:text-emerald-300">{{ $total }}</span></div>
        </div>
        @php $tableRows = $rows->filter(fn ($r) => $r->done > 0 || $doctorId === $r->id)->values(); @endphp
        <div class="overflow-x-auto">
            <table class="table-base">
                <thead>
                    <tr>
                        <th>الدكتور</th><th>التخصص</th><th class="text-center">تم الكشف</th>
                        @if ($showMoney)<th class="text-center">قيمة الكشوفات</th><th class="text-center">النسبة</th><th class="text-center">نصيب العيادة</th><th class="text-center">نصيب الدكتور</th>@endif
                    </tr>
                </thead>
                <tbody>
                    @forelse ($tableRows as $row)
                        <tr class="{{ $doctorId === $row->id ? 'bg-brand-50/60 dark:bg-brand-500/5' : '' }}">
                            <td class="font-bold">
                                <a href="{{ route('admin.reports.index', array_filter(['month' => $month, 'doctor' => $doctorId === $row->id ? null : $row->id, 'specialty' => $specialtyId ?: null, 'from' => request('from'), 'to' => request('to')])) }}" class="hover:text-brand-700 hover:underline">{{ $row->name }}</a>
                            </td>
                            <td class="text-slate-500">{{ $row->specialty }}</td>
                            <td class="text-center text-lg font-black {{ $row->done ? 'text-emerald-700 dark:text-emerald-300' : 'text-slate-400' }}">{{ $row->done }}</td>
                            @if ($showMoney)
                                <td class="text-center font-bold">{{ number_format($row->revenue, 0) }}</td>
                                <td class="text-center text-slate-500">{{ $row->percent }}%</td>
                                <td class="text-center font-bold text-emerald-700 dark:text-emerald-300">{{ number_format($row->clinic, 0) }}</td>
                                <td class="text-center font-bold text-brand-700 dark:text-brand-300">{{ number_format($row->doctorShare, 0) }}</td>
                            @endif
                        </tr>
                    @empty
                        <tr><td colspan="{{ $showMoney ? 7 : 3 }}" class="py-8 text-center text-slate-400">مفيش كشوفات في الفترة دي.</td></tr>
                    @endforelse
                </tbody>
                @if ($tableRows->isNotEmpty() && $showMoney)
                    <tfoot>
                        <tr class="border-t-2 border-slate-200 font-black dark:border-navy-700">
                            <td colspan="3">الإجمالي</td>
                            <td class="text-center">{{ number_format($sumRevenue, 0) }}</td>
                            <td></td>
                            <td class="text-center text-emerald-700 dark:text-emerald-300">{{ number_format($sumClinic, 0) }}</td>
                            <td class="text-center text-brand-700 dark:text-brand-300">{{ number_format($sumDoctors, 0) }}</td>
                        </tr>
                    </tfoot>
                @endif
            </table>
        </div>
        <p class="mt-3 text-xs text-slate-400">قيمة الكشف = سعر الخدمة لو الحجز عليها خدمة، وإلا كشف الدكتور. الحساب على الحجوزات «تم الكشف» بس.</p>
    </div>
</div>
@endsection

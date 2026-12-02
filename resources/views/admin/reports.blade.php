@extends('layouts.admin')
@section('title', 'التقارير')

@section('content')
{{-- ترويسة الطباعة: بتظهر بس وقت الطباعة --}}
<div class="mb-4 hidden items-center gap-3 print:flex">
    @if ($logoUrl = \App\Models\Setting::logoUrl())
        <img src="{{ $logoUrl }}" alt="" class="h-12 w-12 object-contain">
    @endif
    <div>
        <div class="text-lg font-black">{{ config('clinic.name') }}</div>
        <div class="text-xs text-slate-500">الكشوفات المكتملة لكل دكتور · {{ $monthLabel }}</div>
    </div>
</div>

<form method="GET" action="{{ route('admin.reports.index') }}" class="card mb-4 flex flex-wrap items-end gap-3">
    <div><label class="label" for="f-month">الشهر</label><input type="month" id="f-month" name="month" class="input" value="{{ $month }}"></div>
    <button class="btn btn-primary btn-sm"><x-icon name="filter" class="h-4 w-4" /> عرض</button>
    <a href="{{ route('admin.reports.export', ['month' => $month]) }}" class="btn btn-secondary btn-sm"><x-icon name="send" class="h-4 w-4" /> تصدير Excel (CSV)</a>
    <button type="button" data-print class="btn btn-secondary btn-sm"><x-icon name="clipboard-check" class="h-4 w-4" /> طباعة</button>
</form>


@if ($showMoney)
<div class="mb-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
    <div class="card !p-4">
        <div class="text-xs font-bold text-slate-500">إجمالي قيمة الكشوفات</div>
        <div class="mt-1 text-2xl font-black text-slate-900 dark:text-white">{{ number_format($sumRevenue, 0) }} <span class="text-sm font-bold text-slate-400">جنيه</span></div>
    </div>
    <div class="card !p-4">
        <div class="text-xs font-bold text-slate-500">نصيب العيادة</div>
        <div class="mt-1 text-2xl font-black text-emerald-700">{{ number_format($sumClinic, 0) }} <span class="text-sm font-bold text-slate-400">جنيه</span></div>
        <div class="mt-1 text-[11px] text-slate-400">النسبة الافتراضية {{ $defaultPercent }}% (قابلة للتعديل من الإعدادات ولكل دكتور)</div>
    </div>
    <div class="card !p-4">
        <div class="text-xs font-bold text-slate-500">نصيب الأطباء</div>
        <div class="mt-1 text-2xl font-black text-brand-700">{{ number_format($sumDoctors, 0) }} <span class="text-sm font-bold text-slate-400">جنيه</span></div>
    </div>
    <div class="card !p-4">
        <div class="text-xs font-bold text-slate-500">متوسط قيمة الكشف</div>
        <div class="mt-1 text-2xl font-black text-slate-900 dark:text-white">{{ number_format($avgFee, 0) }} <span class="text-sm font-bold text-slate-400">جنيه</span></div>
        <div class="mt-1 text-[11px] text-slate-400">إجمالي القيمة ÷ {{ $total }} كشف</div>
    </div>
</div>
<p class="mb-4 -mt-1 text-xs text-slate-400">كل المبالغ بتتحسب لحظة فتح التقرير من نسبة العيادة الحالية — مفيش أرقام محفوظة، فتغيير النسبة بيغيّر أرقام كل الشهور فورًا (بما فيها الكشوفات القديمة).</p>

<div class="card mb-4">
    <h2 class="mb-3 flex items-center gap-2 text-base font-extrabold text-slate-900 dark:text-white"><x-icon name="chart" class="h-5 w-5 text-brand-600" /> إيراد كل دكتور، {{ $monthLabel }}</h2>
    @php $max = max(1, (float) $rows->max('revenue')); @endphp
    <div class="space-y-2.5">
        @forelse ($rows as $row)
            <div>
                <div class="mb-1 flex items-center justify-between text-xs font-bold">
                    <span class="text-slate-700 dark:text-slate-200">{{ $row->name }} <span class="text-slate-400">· {{ $row->done }} كشف</span></span>
                    <span class="text-slate-900 dark:text-white">{{ number_format($row->revenue, 0) }} جنيه</span>
                </div>
                <div class="h-2.5 w-full overflow-hidden rounded-full bg-slate-100 dark:bg-navy-800">
                    <div class="h-full rounded-full bg-gradient-to-l from-brand-600 to-cyan-500" style="width: {{ round($row->revenue / $max * 100) }}%"></div>
                </div>
            </div>
        @empty
            <p class="py-4 text-center text-sm text-slate-400">مفيش بيانات.</p>
        @endforelse
    </div>
    <p class="mt-3 text-xs text-slate-400">قيمة الكشف = سعر الخدمة لو الحجز عليها خدمة، وإلا كشف الدكتور. الحساب على الحجوزات «تم الكشف» بس.</p>
</div>
@endif

<div class="card">
    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
        <h2 class="flex items-center gap-2 text-base font-extrabold text-slate-900"><x-icon name="stethoscope" class="h-5 w-5 text-brand-600" /> الكشوفات المكتملة لكل دكتور، {{ $monthLabel }}</h2>
        <div class="text-sm font-bold text-slate-500">الإجمالي: <span class="text-2xl font-black text-emerald-700">{{ $total }}</span></div>
    </div>
    <div class="overflow-x-auto">
        <table class="table-base">
            <thead><tr><th>الدكتور</th><th>التخصص</th><th class="text-center">تم الكشف</th>@if ($showMoney)<th class="text-center">قيمة الكشوفات</th><th class="text-center">نسبة العيادة</th><th class="text-center">نصيب العيادة</th><th class="text-center">نصيب الدكتور</th>@endif</tr></thead>
            <tbody>
                @forelse ($rows as $row)
                    <tr>
                        <td class="font-bold">{{ $row->name }}</td>
                        <td class="text-slate-500">{{ $row->specialty }}</td>
                        <td class="text-center text-lg font-black {{ $row->done ? 'text-emerald-700' : 'text-slate-400' }}">{{ $row->done }}</td>
                        @if ($showMoney)
                            <td class="text-center font-bold">{{ number_format($row->revenue, 0) }}</td>
                            <td class="text-center text-slate-500">{{ $row->percent }}%</td>
                            <td class="text-center font-bold text-emerald-700">{{ number_format($row->clinic, 0) }}</td>
                            <td class="text-center font-bold text-brand-700">{{ number_format($row->doctorShare, 0) }}</td>
                        @endif
                    </tr>
                @empty
                    <tr><td colspan="{{ $showMoney ? 7 : 3 }}" class="py-4 text-center text-slate-400">مفيش أطباء.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <p class="mt-3 text-xs text-slate-400">الأعداد بتحسب الحجوزات اللي حالتها «تم الكشف» وتاريخها جوّه الشهر ده.</p>
</div>
@endsection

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

<div class="card">
    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
        <h2 class="flex items-center gap-2 text-base font-extrabold text-slate-900"><x-icon name="stethoscope" class="h-5 w-5 text-brand-600" /> الكشوفات المكتملة لكل دكتور، {{ $monthLabel }}</h2>
        <div class="text-sm font-bold text-slate-500">الإجمالي: <span class="text-2xl font-black text-emerald-700">{{ $total }}</span></div>
    </div>
    <div class="overflow-x-auto">
        <table class="table-base">
            <thead><tr><th>الدكتور</th><th>التخصص</th><th class="text-center">تم الكشف</th></tr></thead>
            <tbody>
                @forelse ($rows as $row)
                    <tr><td class="font-bold">{{ $row->name }}</td><td class="text-slate-500">{{ $row->specialty }}</td><td class="text-center text-lg font-black {{ $row->done ? 'text-emerald-700' : 'text-slate-400' }}">{{ $row->done }}</td></tr>
                @empty
                    <tr><td colspan="3" class="py-4 text-center text-slate-400">مفيش أطباء.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <p class="mt-3 text-xs text-slate-400">الأعداد بتحسب الحجوزات اللي حالتها «تم الكشف» وتاريخها جوّه الشهر ده.</p>
</div>
@endsection

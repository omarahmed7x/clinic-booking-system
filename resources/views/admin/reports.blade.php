@extends('layouts.admin')
@section('title', 'التقارير')

@section('content')
@php $currency = \App\Models\Setting::get('currency', 'جنيه'); @endphp

{{-- ترويسة الطباعة: بتظهر بس وقت الطباعة --}}
<div class="mb-4 hidden items-center gap-3 print:flex">
    @if ($logoUrl = \App\Models\Setting::logoUrl())
        <img src="{{ $logoUrl }}" alt="" class="h-12 w-12 object-contain">
    @endif
    <div>
        <div class="text-lg font-black">{{ config('clinic.name') }}</div>
        <div class="text-xs text-slate-500">تقرير الحجوزات والإيرادات · {{ $from }} ← {{ $to }}</div>
    </div>
</div>

<form method="GET" action="{{ route('admin.reports.index') }}" class="card mb-4 flex flex-wrap items-end gap-3">
    <div><label class="label" for="f-from">من يوم</label><input type="date" id="f-from" name="from" class="input" value="{{ $from }}"></div>
    <div><label class="label" for="f-to">لـ يوم</label><input type="date" id="f-to" name="to" class="input" value="{{ $to }}"></div>
    <div>
        <label class="label" for="f-doctor">الدكتور</label>
        <select id="f-doctor" name="doctor" class="input">
            <option value="">كل الدكاترة</option>
            @foreach ($doctors as $d)<option value="{{ $d->id }}" @selected((string) $doctorId === (string) $d->id)>{{ $d->name }}</option>@endforeach
        </select>
    </div>
    <button class="btn btn-primary btn-sm"><x-icon name="filter" class="h-4 w-4" /> عرض</button>
    <a href="{{ route('admin.reports.export', ['from' => $from, 'to' => $to, 'doctor' => $doctorId]) }}" class="btn btn-secondary btn-sm"><x-icon name="send" class="h-4 w-4" /> تصدير Excel (CSV)</a>
    <button type="button" data-print class="btn btn-secondary btn-sm"><x-icon name="clipboard-check" class="h-4 w-4" /> طباعة</button>
</form>

<div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
    <div class="card text-center"><div class="text-xs text-slate-400">إجمالي الحجوزات</div><div class="mt-1 text-3xl font-black text-slate-900">{{ $total }}</div></div>
    <div class="card text-center"><div class="text-xs text-slate-400">الإيراد المحصّل كاش</div><div class="mt-1 text-3xl font-black text-emerald-700">{{ number_format($revenue) }} <span class="text-sm">{{ $currency }}</span></div><div class="text-xs text-slate-400">{{ $paymentsCount }} دفعة</div></div>
    <div class="card text-center"><div class="text-xs text-slate-400">مبالغ مستحقة على حجوزات قائمة</div><div class="mt-1 text-3xl font-black text-rose-600">{{ number_format($due) }} <span class="text-sm">{{ $currency }}</span></div></div>
    <div class="card text-center"><div class="text-xs text-slate-400">الفترة</div><div class="mt-2 font-mono text-sm font-bold" dir="ltr">{{ $from }} ← {{ $to }}</div></div>
</div>

<div class="mt-4 grid gap-4 sm:grid-cols-2">
    <div class="card flex items-center gap-3 !p-4">
        <span class="grid h-11 w-11 shrink-0 place-items-center rounded-xl bg-brand-50 text-brand-700"><x-icon name="user-plus" class="h-6 w-6" /></span>
        <div><div class="text-xs font-semibold text-slate-500">مرضى جداد في الفترة</div><div class="text-2xl font-black text-slate-900">{{ $newPatients }}</div></div>
        <span class="ms-auto text-xs text-slate-400">أول حجز ليهم جوّه الفترة دي</span>
    </div>
    <div class="card flex items-center gap-3 !p-4">
        <span class="grid h-11 w-11 shrink-0 place-items-center rounded-xl bg-emerald-50 text-emerald-600"><x-icon name="users" class="h-6 w-6" /></span>
        <div><div class="text-xs font-semibold text-slate-500">مرضى راجعين</div><div class="text-2xl font-black text-slate-900">{{ $returningPatients }}</div></div>
        <span class="ms-auto text-xs text-slate-400">كان ليهم حجز قبل الفترة</span>
    </div>
</div>

<div class="mt-4 grid gap-4 lg:grid-cols-3">
    <div class="card">
        <h2 class="mb-3 flex items-center gap-2 text-base font-extrabold text-slate-900"><x-icon name="chart" class="h-5 w-5 text-brand-600" /> حسب الحالة</h2>
        @include('partials.donut-chart', ['byStatus' => collect($byStatus)->map(fn ($c) => (int) $c)->all()])
    </div>

    <div class="card">
        <h2 class="mb-3 flex items-center gap-2 text-base font-extrabold text-slate-900"><x-icon name="stethoscope" class="h-5 w-5 text-brand-600" /> حسب الدكتور</h2>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead><tr class="text-start text-xs text-slate-400"><th class="pb-2 text-start">الدكتور</th><th class="pb-2">الحجوزات</th><th class="pb-2">تم الكشف</th><th class="pb-2">ملغي/مرفوض</th><th class="pb-2">لم يحضر</th></tr></thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($byDoctor as $row)
                        <tr><td class="py-2 font-bold">{{ $row->name }}</td><td class="py-2 text-center font-semibold">{{ $row->total }}</td><td class="py-2 text-center text-emerald-700">{{ $row->done }}</td><td class="py-2 text-center text-rose-600">{{ $row->cancelled }}</td><td class="py-2 text-center text-slate-500">{{ $row->no_show }}</td></tr>
                    @empty
                        <tr><td colspan="5" class="py-4 text-center text-slate-400">مفيش بيانات في الفترة دي.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="card">
        <h2 class="mb-3 flex items-center gap-2 text-base font-extrabold text-slate-900"><x-icon name="grid" class="h-5 w-5 text-brand-600" /> حسب التخصص</h2>
        <ul class="space-y-2">
            @forelse ($bySpecialty as $row)
                <li class="flex items-center justify-between rounded-xl border border-slate-100 px-3 py-2 text-sm"><span class="font-bold">{{ $row->name }}</span><span class="font-black">{{ $row->total }}</span></li>
            @empty
                <li class="text-sm text-slate-400">مفيش بيانات في الفترة دي.</li>
            @endforelse
        </ul>
        <h2 class="mb-3 mt-5 flex items-center gap-2 text-base font-extrabold text-slate-900"><x-icon name="sparkles" class="h-5 w-5 text-brand-600" /> حسب الخدمة</h2>
        <ul class="space-y-2">
            @forelse ($byService as $row)
                <li class="flex items-center justify-between rounded-xl border border-slate-100 px-3 py-2 text-sm"><span class="font-bold">{{ $row->name }}</span><span class="font-black">{{ $row->total }}</span></li>
            @empty
                <li class="text-sm text-slate-400">مفيش بيانات في الفترة دي.</li>
            @endforelse
        </ul>
    </div>
</div>
@endsection

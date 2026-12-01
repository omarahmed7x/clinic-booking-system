@extends('layouts.account')
@section('title', 'حجوزاتي - '.config('clinic.name'))
@section('account')
<div class="flex flex-wrap items-center justify-between gap-3">
    <div>
        <h1 class="text-2xl font-extrabold">أهلًا {{ auth()->user()->name }} 👋</h1>
        <p class="mt-1 text-sm text-slate-500">كل حجوزاتك في مكان واحد.</p>
    </div>
    <a href="{{ route('booking.create') }}" class="btn btn-primary">+ حجز جديد</a>
</div>


<h2 class="mt-8 mb-3 text-lg font-extrabold">حجوزات جاية</h2>
<div class="space-y-3">
    @forelse ($upcoming as $a)
        <div class="card !p-5">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div class="flex items-center gap-3">
                    <div class="grid h-12 w-12 shrink-0 place-items-center rounded-xl text-lg font-extrabold text-white" style="background: {{ $a->doctor->color }}">{{ $a->doctor->initial }}</div>
                    <div>
                        <div class="font-extrabold">{{ $a->doctor->name }}</div>
                        <div class="text-xs text-slate-500">{{ $a->service?->name ?? 'كشف عادي' }} · رقم <span dir="ltr" class="font-mono font-bold">{{ $a->code }}</span></div>
                    </div>
                </div>
                @include('partials.status-badge', ['status' => $a->status])
            </div>
            <div class="mt-4 flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 pt-4">
                <div class="text-sm"><b>{{ $a->date_label }}</b> · <span class="font-bold text-brand-700">{{ $a->time_label }}</span></div>
                <div class="flex gap-2">
                    <a href="{{ route('booking.show', $a->code) }}" class="btn btn-outline btn-sm">التفاصيل</a>
                    <form method="POST" action="{{ route('account.cancel', $a) }}" onsubmit="return confirm('إلغاء الحجز؟')">@csrf @method('PATCH')<button class="btn btn-danger btn-sm">إلغاء</button></form>
                </div>
            </div>
            @if ($a->status === 'pending')<p class="mt-3 rounded-lg bg-amber-50 px-3 py-2 text-xs text-amber-800">بانتظار تأكيد العيادة. هيوصلك إشعار أول ما يتأكد.</p>@endif
        </div>
    @empty
        <div class="card text-center text-slate-500">مفيش حجوزات جاية. <a class="font-bold text-brand-700" href="{{ route('booking.create') }}">احجز ميعاد</a></div>
    @endforelse
</div>

@if ($past->count())
<div class="mt-8 mb-3 flex items-center justify-between"><h2 class="text-lg font-extrabold">آخر الكشوفات</h2><a href="{{ route('account.history') }}" class="text-sm font-bold text-brand-700">السجل الكامل ({{ $total }}) ←</a></div>
<div class="card overflow-x-auto !p-0">
    <table class="w-full text-sm">
        <tbody class="divide-y divide-slate-100">
            @foreach ($past as $a)
                <tr>
                    <td class="px-4 py-3 font-bold">{{ $a->doctor->name }}</td>
                    <td class="whitespace-nowrap px-4 py-3 text-slate-600">{{ $a->date_label }} · {{ $a->time_label }}</td>
                    <td class="px-4 py-3">@include('partials.status-badge', ['status' => $a->status])</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
@endif
@endsection

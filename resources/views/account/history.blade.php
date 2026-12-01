@extends('layouts.account')
@section('title', 'سجل الكشوفات - '.config('clinic.name'))
@section('account')
<h1 class="text-2xl font-extrabold">سجل الكشوفات</h1>
<p class="mt-1 text-sm text-slate-500">كل حجوزاتك مع العيادة: الجاية والسابقة والملغية.</p>

<div class="mt-5 grid grid-cols-3 gap-3">
    @foreach ([['إجمالي الحجوزات', $summary['all'], 'text-brand-700'], ['كشوفات تمت', $summary['completed'], 'text-sky-700'], ['ملغية', $summary['cancelled'], 'text-red-600']] as [$l, $n, $c])
        <div class="card !p-4 text-center"><div class="text-2xl font-extrabold {{ $c }}">{{ $n }}</div><div class="text-xs text-slate-500">{{ $l }}</div></div>
    @endforeach
</div>

<div class="mt-5 flex gap-1 overflow-x-auto" role="tablist">
    @foreach (['all' => 'الكل', 'upcoming' => 'جاية', 'completed' => 'تمت', 'cancelled' => 'ملغية'] as $k => $l)
        <a href="{{ route('account.history', ['filter' => $k]) }}" class="whitespace-nowrap rounded-full px-4 py-1.5 text-sm font-bold ring-1 {{ $filter === $k ? 'bg-brand-600 text-white ring-brand-600' : 'bg-white text-slate-600 ring-slate-200 hover:bg-slate-100' }}">{{ $l }}</a>
    @endforeach
</div>

<div class="mt-5 space-y-3">
    @forelse ($items as $a)
        <div class="card !p-4">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div class="flex items-center gap-3">
                    <div class="grid h-10 w-10 shrink-0 place-items-center rounded-lg font-extrabold text-white" style="background: {{ $a->doctor->color }}">{{ $a->doctor->initial }}</div>
                    <div>
                        <div class="font-extrabold">{{ $a->doctor->name }}</div>
                        <div class="text-xs text-slate-500">{{ $a->doctor->specialty }} · {{ $a->service?->name ?? 'كشف عادي' }}</div>
                    </div>
                </div>
                @include('partials.status-badge', ['status' => $a->status])
            </div>
            <div class="mt-3 flex flex-wrap items-center justify-between gap-2 border-t border-slate-100 pt-3 text-sm">
                <span><b>{{ $a->date_label }}</b> · <span class="font-bold text-brand-700">{{ $a->time_label }}</span></span>
                <span class="text-xs text-slate-400">رقم <span dir="ltr" class="font-mono">{{ $a->code }}</span></span>
            </div>
        </div>
    @empty
        <div class="card text-center text-slate-500">مفيش حجوزات في القسم ده.</div>
    @endforelse
</div>
<div class="mt-4">{{ $items->links() }}</div>
@endsection

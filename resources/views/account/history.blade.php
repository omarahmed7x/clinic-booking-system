@extends('layouts.account')
@section('title', 'سجل الكشوفات - '.config('clinic.name'))
@section('page_title', 'سجل الكشوفات')
@section('page_subtitle', 'كل زياراتك وحجوزاتك في مكان واحد')

@section('page')
    <div class="mb-5 flex flex-wrap gap-1.5">
        @foreach ([
            ['all', 'الكل ('.$summary['all'].')'],
            ['upcoming', 'الجاية'],
            ['completed', 'اتكشفت ('.$summary['completed'].')'],
            ['cancelled', 'ملغية ('.$summary['cancelled'].')'],
        ] as [$f, $label])
            <a href="{{ route('account.history', ['filter' => $f]) }}" class="pill-tab {{ $filter === $f ? 'pill-tab-active' : 'bg-white ring-1 ring-slate-200' }}">{{ $label }}</a>
        @endforeach
    </div>

    @forelse ($items as $a)
        <div class="card mb-3 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            @php $rx = \App\Models\Prescription::publishedFor($a->id); @endphp
            <div class="flex items-center gap-4">
                <span class="grid h-12 w-12 shrink-0 place-items-center rounded-2xl text-base font-black text-white" style="background: {{ $a->doctor->color }}">{{ $a->doctor->initial }}</span>
                <div>
                    <div class="font-extrabold text-slate-900">{{ $a->doctor->name }} <span class="text-xs font-semibold text-slate-400">· {{ $a->service?->name ?? 'كشف' }}</span></div>
                    <div class="mt-0.5 flex flex-wrap items-center gap-x-3 gap-y-1 text-xs font-semibold text-slate-500">
                        <span>{{ $a->date_label }} · {{ $a->time_label }}</span>
                        <span class="font-mono text-slate-400" dir="ltr">#{{ $a->code }}</span>
                        @if ($a->cancelled_by === 'patient' && $a->status === 'cancelled') <span class="text-slate-400">(إلغيته بنفسك)</span> @endif
                    </div>
                </div>
            </div>
            <div class="flex items-center gap-2">
                @if ($rx && \App\Support\Prescriptions::canRead())
                    <a href="{{ route('account.prescription', $a) }}" class="btn btn-secondary btn-sm"><x-icon name="pill" class="h-4 w-4" /> الروشتة</a>
                @endif
                @include('partials.status-badge', ['status' => $a->status, 'label' => $a->status_label])
            </div>
        </div>
    @empty
        <div class="card py-12 text-center">
            <span class="mx-auto grid h-16 w-16 place-items-center rounded-full bg-slate-100 text-slate-400"><x-icon name="history" class="h-8 w-8" /></span>
            <p class="mt-4 font-bold text-slate-500">مفيش حجوزات في القسم ده</p>
        </div>
    @endforelse

    <div class="mt-5">{{ $items->links() }}</div>
@endsection

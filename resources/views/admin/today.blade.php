@extends('layouts.admin')
@section('title', 'اليوم')

@section('content')
<div class="flex flex-wrap items-center justify-between gap-3 print:hidden">
    <div>
        <h2 class="text-xl font-black">{{ now()->locale('ar')->isoFormat('dddd D MMMM') }}</h2>
        <p class="text-sm text-slate-500">حجوزات النهاردة بالترتيب</p>
    </div>
    <button type="button" class="btn btn-secondary btn-sm" data-print><x-icon name="printer" class="h-4 w-4" /> طباعة جدول اليوم</button>
</div>

<div class="mt-4 grid grid-cols-3 gap-3 print:hidden">
    @foreach ([['الإجمالي', $appointments->count(), 'bg-brand-50 text-brand-700'], ['مستنيين دلوقتي', $waiting, 'bg-amber-50 text-amber-700'], ['اتكشف عليهم', $done, 'bg-emerald-50 text-emerald-700']] as [$l, $n, $cl])
        <div class="card !p-4 text-center"><div class="text-xs font-semibold text-slate-500">{{ $l }}</div><div class="mt-1 inline-block rounded-xl px-4 py-1 text-3xl font-black {{ $cl }}" data-today-count>{{ $n }}</div></div>
    @endforeach
</div>

<div class="mt-5 space-y-3">
    @forelse ($appointments as $a)
        <div class="card !p-4 {{ $a->status === 'completed' ? 'opacity-70' : '' }}" data-appt-row data-details-url="{{ route('admin.appointments.panel', [$a, 'details']) }}">
            <div class="flex flex-wrap items-center gap-3">
                <div class="grid h-14 w-20 shrink-0 place-items-center rounded-xl bg-brand-50 text-lg font-black text-brand-700">{{ $a->time_label }}</div>
                <div class="min-w-0 flex-1">
                    <div class="font-extrabold">{{ $a->patient_name }}
                        @if (isset($flags[$a->patient_phone_hmac]))<span class="badge bg-rose-50 text-rose-700 ring-1 ring-rose-200">غاب {{ $flags[$a->patient_phone_hmac] }} مرات</span>@endif
                        @if ($a->arrived_at && in_array($a->status, ['pending', 'confirmed'], true))<span class="badge bg-amber-50 text-amber-700 ring-1 ring-amber-200">وصل {{ $a->arrived_at->format('H:i') }}</span>@endif
                    </div>
                    <div class="text-sm text-slate-500">{{ $a->doctor->name }} · {{ $a->service?->name ?? 'كشف عادي' }} · <span dir="ltr" class="font-mono">{{ $a->code }}</span></div>
                    @if ($a->notes)<div class="mt-1 text-xs text-slate-500">ملاحظة: {{ $a->notes }}</div>@endif
                </div>
                <span data-status-cell>@include('partials.status-badge', ['status' => $a->status, 'label' => $a->status_label])</span>
            </div>
            <div class="mt-3 flex flex-wrap items-center gap-2 print:hidden">
                @if (! $a->arrived_at && in_array($a->status, ['pending', 'confirmed'], true) && ! auth('staff')->user()->isDoctor())
                    <form method="POST" action="{{ route('admin.appointments.arrive', $a) }}">@csrf @method('PATCH')
                        <button class="btn btn-secondary"><x-icon name="check" class="h-5 w-5" /> وصل</button>
                    </form>
                @endif
                <div data-actions-cell class="flex-1">@include('admin._actions', ['a' => $a])</div>
            </div>
        </div>
    @empty
        <div class="card py-14 text-center text-slate-400">مفيش حجوزات النهاردة</div>
    @endforelse
</div>

@include('admin._shared-modals')
@endsection

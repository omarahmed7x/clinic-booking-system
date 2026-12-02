@extends('layouts.admin')
@section('title', 'طلبات الاستقبال')

@section('content')
<div class="mx-auto max-w-3xl space-y-3">
    <h1 class="text-lg font-extrabold">طلبات الاستقبال للروشتات</h1>
    @forelse ($rows as $r)
        <div class="card flex flex-wrap items-center justify-between gap-3">
            <div>
                <div class="font-mono text-sm font-black" dir="ltr">{{ $r->appointment->code }}</div>
                <div class="text-sm font-bold">{{ $r->appointment->patient_name }}</div>
                <div class="text-xs text-slate-500">{{ \App\Models\PrescriptionRequest::REASONS[$r->reason_code] ?? '' }} · {{ $r->created_at?->format('Y/m/d') }}</div>
                @if ($r->note)<div class="mt-1 text-xs text-slate-500">{{ $r->note }}</div>@endif
            </div>
            @if ($r->status === 'pending')
                <div class="flex flex-wrap items-center gap-2">
                    <a class="btn btn-primary btn-sm" href="{{ route('admin.appointments.prescription', $r->appointment) }}">اكتب الروشتة</a>
                    <form method="POST" action="{{ route('admin.rx-requests.decline', $r) }}" class="flex gap-1">
                        @csrf
                        <select name="decline_code" class="input h-9 py-0 text-xs" aria-label="سبب الاعتذار">@foreach (\App\Models\PrescriptionRequest::DECLINES as $k => $v)<option value="{{ $k }}">{{ $v }}</option>@endforeach</select>
                        <button class="btn btn-secondary btn-sm">اعتذار</button>
                    </form>
                </div>
            @else
                <span class="text-xs font-bold text-slate-500">{{ ['fulfilled' => 'اتنفّذ', 'declined' => 'اعتذرت', 'cancelled' => 'اتلغى', 'expired' => 'انتهى'][$r->status] ?? $r->status }}</span>
            @endif
        </div>
    @empty
        <div class="card text-sm text-slate-500">مفيش طلبات.</div>
    @endforelse
</div>
@endsection

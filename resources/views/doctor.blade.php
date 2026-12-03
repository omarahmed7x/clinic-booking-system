@extends('layouts.app')
@section('title', $doctor->name.' - '.config('clinic.name'))
@section('meta_description', $doctor->name.' - '.$doctor->specialty.' في '.config('clinic.name').'. احجز ميعادك أونلاين.')

@push('head')
<script type="application/ld+json">{!! json_encode([
    '@context' => 'https://schema.org',
    '@type' => 'Physician',
    'name' => $doctor->name,
    'medicalSpecialty' => $doctor->specialty,
    'url' => url()->current(),
    'worksFor' => ['@type' => 'MedicalClinic', 'name' => config('clinic.name'), 'telephone' => config('clinic.phone'), 'address' => config('clinic.address')],
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) !!}</script>
@endpush

@section('content')
@php($next = app(\App\Services\SlotService::class)->nextAvailable($doctor))
<div class="mx-auto max-w-3xl px-4 py-12 sm:py-16">
    <a href="{{ route('doctors.all') }}" class="text-sm font-bold text-brand-700">{{ __('&larr; كل الأطباء') }}</a>
    <div class="card mt-4">
        <div class="flex items-center gap-4">
            @if ($doctor->photo_url)
                <img src="{{ $doctor->photo_url }}" alt="{{ $doctor->displayName() }}" width="80" height="80" class="h-20 w-20 shrink-0 rounded-full object-cover shadow-lg">
            @else
                <span class="dcol-{{ $doctor->id }} grid h-20 w-20 shrink-0 place-items-center rounded-full text-3xl font-black text-white shadow-lg">{{ $doctor->initial }}</span>
            @endif
            <div>
                <h1 class="text-2xl font-black text-slate-900">{{ $doctor->displayName() }}</h1>
                <p class="font-semibold text-brand-600">{{ $doctor->specialty }}</p>
                <p class="mt-1 text-sm font-extrabold text-slate-700">{{ $doctor->fee }} {{ __('جنيه') }} <span class="text-xs font-semibold text-slate-400">{{ __('/ كشف') }}</span></p>
            </div>
        </div>
        @if ($doctor->bio)<p class="mt-5 leading-8 text-slate-600">{{ $doctor->bio }}</p>@endif
        @if ($next)
            <a href="{{ route('booking.create', ['doctor' => $doctor->id, 'date' => $next['date'], 'time' => $next['time']]) }}" class="mt-5 flex items-center justify-between gap-2 rounded-xl bg-brand-50 px-4 py-3 font-bold text-brand-700 ring-1 ring-brand-100 hover:bg-brand-100">
                <span class="flex items-center gap-2"><x-icon name="clock" class="h-5 w-5" /> {{ __('أقرب ميعاد') }}: {{ $next['label'] }}</span><span class="text-sm">{{ __('احجزه') }}</span>
            </a>
        @else
            <p class="mt-5 rounded-xl bg-amber-50 px-4 py-3 text-sm font-semibold text-amber-800 ring-1 ring-amber-200 dark:bg-amber-950/30 dark:text-amber-300 dark:ring-amber-900">{{ app(\App\Services\SlotService::class)->unavailableReason($doctor) ?? __('مفيش مواعيد متاحة حاليًا.') }}</p>
        @endif
        @if ($doctor->is_active && $doctor->accepting_bookings)
            @if ($next)
                <a href="{{ route('booking.create', ['doctor' => $doctor->id]) }}" class="btn btn-primary mt-4 w-full">احجز مع {{ $doctor->displayName() }}</a>
            @else
                <span class="btn btn-primary mt-4 w-full cursor-not-allowed opacity-50" aria-disabled="true">احجز مع {{ $doctor->displayName() }}</span>
            @endif
        @endif
    </div>
    @if ($services->isNotEmpty())
        <h2 class="mb-3 mt-8 font-black text-slate-900">{{ __('الخدمات المتاحة في العيادة') }}</h2>
        <ul class="grid gap-2 sm:grid-cols-2">
            @foreach ($services as $s)
                <li class="rounded-xl bg-white px-4 py-3 text-sm font-semibold text-slate-700 ring-1 ring-slate-200">{{ $s->name }}</li>
            @endforeach
        </ul>
    @endif
</div>
@endsection

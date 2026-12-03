@extends('layouts.app')
@section('title', 'كل الأطباء - '.config('clinic.name'))

@section('content')
<div class="mx-auto max-w-7xl px-4 py-12 sm:py-16">
    <div class="text-center">
        <span class="badge bg-brand-50 text-brand-700 ring-1 ring-brand-100"><x-icon name="stethoscope" class="h-4 w-4" /> {{ __('فريقنا الطبي') }}</span>
        <h1 class="mt-3 text-3xl font-black text-slate-900">{{ __('كل الأطباء') }}</h1>
        <p class="mt-2 text-slate-500">{{ __('اختار الدكتور المناسب واحجز ميعادك معاه مباشرة') }}</p>
    </div>

    <div class="mx-auto mt-6 max-w-md">
        <label for="doctorSearch" class="sr-only">{{ __('ابحث بالاسم أو التخصص') }}</label>
        <input id="doctorSearch" type="search" class="input" placeholder="{{ __('ابحث باسم الدكتور أو التخصص') }}" data-doctor-search autocomplete="off">
    </div>
    <p class="mt-6 hidden rounded-xl bg-slate-50 p-4 text-center font-semibold text-slate-500" data-doctor-empty>{{ __('مفيش دكتور بالاسم ده.') }}</p>

    @forelse ($doctors as $specialty => $group)
        <h2 data-doctor-heading class="mb-4 mt-10 flex items-center gap-2 text-xl font-black text-slate-900"><x-icon name="grid" class="h-5 w-5 text-brand-600" /> {{ $specialty }}</h2>
        <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3" data-doctor-group>
            @foreach ($group as $doctor)
                <div class="card card-hover flex flex-col" data-doctor-card data-q="{{ $doctor->displayName() }} {{ $doctor->specialty }}">
                    <div class="flex items-center gap-4">
                        @if ($doctor->photo_url)
                            <img src="{{ $doctor->photo_url }}" alt="" width="56" height="56" loading="lazy" class="h-14 w-14 shrink-0 rounded-full object-cover shadow-lg">
                        @else
                            <span class="dcol-{{ $doctor->id }} grid h-14 w-14 shrink-0 place-items-center rounded-full text-xl font-black text-white shadow-lg">{{ $doctor->initial }}</span>
                        @endif
                        <div>
                            <h3 class="font-extrabold text-slate-900"><a href="{{ route('doctors.show', $doctor) }}" class="hover:text-brand-700">{{ $doctor->displayName() }}</a></h3>
                            <p class="text-xs font-semibold text-brand-600">{{ $doctor->specialty }}</p>
                        </div>
                    </div>
                    <p class="mt-4 flex-1 text-sm leading-7 text-slate-500">{{ $doctor->bio }}</p>
                    @php
                        $svc = app(\App\Services\SlotService::class);
                        $next = $svc->nextAvailable($doctor);
                        $why = $next ? null : $svc->unavailableReason($doctor);
                        // الحجز الموقوف مؤقتًا: الزرار مايتعرضش خالص (مش معطّل بس)
                        $paused = ! $doctor->is_active || ! $doctor->accepting_bookings;
                    @endphp
                    @if ($next)
                        <a href="{{ route('booking.create', ['doctor' => $doctor->id, 'date' => $next['date'], 'time' => $next['time']]) }}" class="mt-4 flex items-center justify-between gap-2 rounded-xl bg-brand-50 px-3 py-2 text-sm font-bold text-brand-700 ring-1 ring-brand-100 transition hover:bg-brand-100">
                            <span class="flex items-center gap-1.5"><x-icon name="clock" class="h-4 w-4" /> {{ __('أقرب ميعاد') }}: {{ $next['label'] }}</span>
                            <span class="text-xs">{{ __('احجزه') }}</span>
                        </a>
                    @else
                        <p class="mt-4 rounded-xl bg-amber-50 px-3 py-2 text-xs font-semibold text-amber-800 ring-1 ring-amber-200 dark:bg-amber-950/30 dark:text-amber-300 dark:ring-amber-900">{{ $why ?? __('مفيش مواعيد متاحة حاليًا') }}</p>
                    @endif
                    <div class="mt-4 flex items-center justify-between border-t border-slate-100 pt-4">
                        <span class="text-sm font-extrabold text-slate-700">{{ $doctor->fee }} {{ __('جنيه') }} <span class="text-xs font-semibold text-slate-400">{{ __('/ كشف') }}</span></span>
                        @unless ($paused)
                            @if ($next)
                                <a href="{{ route('booking.create', ['doctor' => $doctor->id]) }}" class="btn btn-primary btn-sm">{{ __('احجز معاه') }}</a>
                            @else
                                <span class="btn btn-primary btn-sm cursor-not-allowed opacity-50" aria-disabled="true" title="{{ __('مفيش مواعيد متاحة حاليًا') }}">{{ __('احجز معاه') }}</span>
                            @endif
                        @endunless
                    </div>
                </div>
            @endforeach
        </div>
    @empty
        <div class="card mt-10 py-14 text-center text-slate-400">{{ __('مفيش أطباء متاحين حاليًا.') }}</div>
    @endforelse
</div>
@endsection

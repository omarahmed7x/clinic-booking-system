@extends('layouts.app')
@section('title', config('clinic.name').' - احجز ميعادك أونلاين')

@push('head')
<script type="application/ld+json">{!! json_encode([
    '@context' => 'https://schema.org',
    '@type' => 'MedicalClinic',
    'name' => config('clinic.name'),
    'telephone' => config('clinic.phone'),
    'address' => config('clinic.address'),
    'url' => url('/'),
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) !!}</script>
@endpush

@section('content')

{{-- ===== Hero ===== --}}
<section class="bg-hero-grid relative overflow-hidden text-white">
    <div class="grid-pattern pointer-events-none absolute inset-0 opacity-[0.07]"></div>
    <div class="relative mx-auto grid max-w-7xl items-center gap-12 px-4 py-16 sm:py-20 lg:grid-cols-2 lg:py-24">
        <div>
            <span class="badge bg-white/10 text-brand-100 ring-1 ring-white/20">
                <x-icon name="shield" class="h-4 w-4" /> {{ __('حجز أونلاين آمن وسريع') }}
            </span>
            <h1 class="mt-5 text-4xl font-black leading-[1.25] sm:text-5xl">
                {{ __('صحتك تستاهل') }}<br><span class="bg-gradient-to-l from-cyan-300 to-brand-300 bg-clip-text text-transparent">{{ __('أفضل رعاية طبية') }}</span>
            </h1>
            <p class="mt-5 max-w-lg text-base leading-8 text-slate-300">
                {{ __('احجز ميعادك مع نخبة من الأطباء المتخصصين في أقل من دقيقة، بدون مكالمات ولا انتظار. العيادة بتأكد حجزك وبتوصلك التفاصيل أول بأول.') }}
            </p>
            <div class="mt-8 flex flex-wrap items-center gap-3">
                <a href="{{ route('booking.create') }}" class="btn btn-secondary btn-lg">
                    <x-icon name="calendar-check" class="h-5 w-5" /> {{ __('احجز ميعادك دلوقتي') }}
                </a>
                <a href="#services" class="btn btn-lg border border-white/25 text-white hover:bg-white/10">{{ __('استكشف خدماتنا') }}</a>
            </div>
            <div class="mt-10 flex flex-wrap gap-x-8 gap-y-4 text-sm font-semibold text-slate-300">
                <span class="flex items-center gap-2"><x-icon name="check-circle" class="h-5 w-5 text-emerald-400" /> {{ __('بدون تسجيل — احجز كزائر') }}</span>
                <span class="flex items-center gap-2"><x-icon name="whatsapp" class="h-5 w-5 text-emerald-400" /> {{ __('تأكيد عبر واتساب') }}</span>
                <span class="flex items-center gap-2"><x-icon name="bell" class="h-5 w-5 text-emerald-400" /> {{ __('إشعارات بحالة حجزك') }}</span>
            </div>
        </div>

        <div class="relative mx-auto w-full max-w-md">
            <div class="rounded-3xl bg-white/10 p-6 ring-1 ring-white/15 sm:p-8">
                <div class="flex items-center gap-3">
                    <span class="grid h-12 w-12 place-items-center rounded-2xl bg-white text-brand-700"><x-icon name="stethoscope" class="h-6 w-6" /></span>
                    <div>
                        <div class="font-extrabold">{{ config('clinic.name') }}</div>
                        <div class="text-xs text-slate-300">{{ config('clinic.hours_text') }}</div>
                    </div>
                </div>
                <div class="mt-6 space-y-3">
                    <div class="flex items-center gap-3 rounded-2xl bg-white/95 p-3.5 text-slate-800">
                        <span class="grid h-9 w-9 shrink-0 place-items-center rounded-xl bg-brand-50 text-brand-600"><x-icon name="calendar" class="h-5 w-5" /></span>
                        <div class="text-sm"><b>1.</b> {{ __('اختار الدكتور والميعاد المناسب') }}</div>
                    </div>
                    <div class="flex items-center gap-3 rounded-2xl bg-white/95 p-3.5 text-slate-800">
                        <span class="grid h-9 w-9 shrink-0 place-items-center rounded-xl bg-brand-50 text-brand-600"><x-icon name="user" class="h-5 w-5" /></span>
                        <div class="text-sm"><b>2.</b> {{ __('اكتب اسمك ورقم موبايلك') }}</div>
                    </div>
                    <div class="flex items-center gap-3 rounded-2xl bg-white/95 p-3.5 text-slate-800">
                        <span class="grid h-9 w-9 shrink-0 place-items-center rounded-xl bg-emerald-50 text-emerald-600"><x-icon name="check-circle" class="h-5 w-5" /></span>
                        <div class="text-sm"><b>3.</b> {{ __('استنى تأكيد العيادة وتعالى في ميعادك') }}</div>
                    </div>
                </div>
                <div class="mt-6 flex items-center justify-between rounded-2xl bg-navy-950/60 px-4 py-3 text-xs ring-1 ring-white/10">
                    <span class="flex items-center gap-1.5"><x-icon name="clock" class="h-4 w-4 text-cyan-300" /> {{ __('الحجز ياخد أقل من دقيقة') }}</span>
                    <span class="font-extrabold text-cyan-300">{{ $totalDoctors }} {{ $totalDoctors === 1 ? __('دكتور') : __('أطباء') }}</span>
                </div>
            </div>
        </div>
    </div>
</section>


{{-- ===== شريط الثقة (بيانات حقيقية من العيادة فقط) ===== --}}
<section class="relative z-10 mx-auto -mt-10 max-w-6xl px-4">
    <div class="trust-strip grid grid-cols-2 gap-px overflow-hidden rounded-3xl bg-slate-200/70 shadow-soft ring-1 ring-slate-200/70 lg:grid-cols-4">
        @foreach ([
            ['stethoscope', (string) $totalDoctors, 'أطباء متخصصين'],
            ['sparkles', $services->count().'', 'خدمة طبية'],
            ['clock', '٧ أيام', 'حجز أونلاين على مدار اليوم'],
            ['whatsapp', 'واتساب', 'تأكيد سريع من العيادة'],
        ] as [$ic, $num, $label])
            <div class="trust-cell flex items-center gap-3.5 bg-white px-5 py-5">
                <span class="grid h-12 w-12 shrink-0 place-items-center rounded-2xl bg-brand-50 text-brand-600 ring-1 ring-brand-100"><x-icon :name="$ic" class="h-6 w-6" /></span>
                <div><div class="text-xl font-black leading-none text-slate-900">{{ $num }}</div><div class="mt-1.5 text-xs font-semibold text-slate-500">{{ $label }}</div></div>
            </div>
        @endforeach
    </div>
</section>

{{-- ===== خدماتنا ===== --}}
<section id="services" class="mx-auto max-w-7xl scroll-mt-24 px-4 py-16 sm:py-20">
    <div class="mb-10 text-center">
        <span class="badge bg-brand-50 text-brand-700 ring-1 ring-brand-100">{{ __('خدماتنا') }}</span>
        <h2 class="section-title mt-3 text-3xl font-black text-slate-900">{{ __('كل اللي تحتاجه في مكان واحد') }}</h2>
        <p class="mt-2 text-slate-500">{{ __('خدمات طبية متكاملة بأحدث الأجهزة وأعلى معايير التعقيم') }}</p>
    </div>
    <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
        @foreach ($services as $service)
            <div class="card card-hover">
                <div class="flex items-start justify-between">
                    <span class="grid h-13 w-13 place-items-center rounded-2xl bg-gradient-to-br from-brand-50 to-cyan-50 text-brand-600 ring-1 ring-brand-100">
                        <x-icon :name="$service->icon" class="h-6.5 w-6.5" />
                    </span>
                    @if ($service->isCheckup())
                        <span class="badge bg-emerald-50 text-emerald-700 ring-1 ring-emerald-100">{{ __('حسب الدكتور') }}</span>
                    @elseif ($service->price > 0)
                        <span class="badge bg-slate-100 text-slate-600">{{ number_format((float) $service->price, 0) }} {{ __('جنيه') }}</span>
                    @endif
                </div>
                <h3 class="mt-4 text-lg font-extrabold text-slate-900">{{ $service->name }}</h3>
                <p class="mt-1.5 text-sm leading-7 text-slate-500">{{ $service->description }}</p>
            </div>
        @endforeach
    </div>
</section>


{{-- ===== ليه تختارنا ===== --}}
<section class="border-y border-slate-200/70 bg-gradient-to-b from-white to-slate-50 py-16 sm:py-20">
    <div class="mx-auto max-w-7xl px-4">
        <div class="mb-10 text-center">
            <span class="badge bg-brand-50 text-brand-700 ring-1 ring-brand-100">{{ __('ليه تختارنا') }}</span>
            <h2 class="section-title mt-3 text-3xl font-black text-slate-900">{{ __('رعاية بمعايير بتطمّن') }}</h2>
        </div>
        <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
            @foreach ([
                ['shield', 'خصوصية بياناتك', 'بياناتك محمية ومش بتظهر لأي جهة خارج العيادة.'],
                ['clock', 'من غير انتظار', 'بتحجز ميعادك المحدد فتيجي في وقتك.'],
                ['stethoscope', 'أطباء متخصصين', 'كل دكتور في تخصصه، وتقدر تشوف جدوله قبل ما تحجز.'],
                ['bell', 'تذكير وتأكيد', 'العيادة بتأكد حجزك وتفكّرك بميعادك.'],
            ] as [$ic, $t, $d])
                <div class="why-card">
                    <span class="grid h-12 w-12 place-items-center rounded-2xl bg-white text-brand-600 shadow-sm ring-1 ring-slate-200"><x-icon :name="$ic" class="h-6 w-6" /></span>
                    <h3 class="mt-4 font-extrabold text-slate-900">{{ $t }}</h3>
                    <p class="mt-1.5 text-sm leading-7 text-slate-500">{{ $d }}</p>
                </div>
            @endforeach
        </div>
    </div>
</section>

{{-- ===== أطباؤنا ===== --}}
<section id="doctors" class="scroll-mt-24 bg-white py-16 sm:py-20">
    <div class="mx-auto max-w-7xl px-4">
        <div class="mb-10 text-center">
            <span class="badge bg-brand-50 text-brand-700 ring-1 ring-brand-100">{{ __('أطباؤنا') }}</span>
            <h2 class="section-title mt-3 text-3xl font-black text-slate-900">{{ __('نخبة من الأطباء المتخصصين') }}</h2>
            <p class="mt-2 text-slate-500">{{ __('اختار الدكتور المناسب واحجز ميعادك معاه مباشرة') }}</p>
        </div>
        <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($doctors as $doctor)
                <div class="card card-hover flex flex-col">
                    <div class="flex items-center gap-4">
                        @if ($doctor->photo_url)
                            <img src="{{ $doctor->photo_url }}" alt="" width="56" height="56" loading="lazy" class="h-14 w-14 shrink-0 rounded-full object-cover shadow-lg">
                        @else
                            <span class="dcol-{{ $doctor->id }} grid h-14 w-14 shrink-0 place-items-center rounded-full text-xl font-black text-white shadow-lg">{{ $doctor->initial }}</span>
                        @endif
                        <div>
                            <h3 class="font-extrabold text-slate-900">{{ $doctor->displayName() }}</h3>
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
                        @if ((int) $doctor->fee > 0)
                            <span class="text-sm font-extrabold text-slate-700">{{ $doctor->fee }} {{ __('جنيه') }} <span class="text-xs font-semibold text-slate-400">{{ __('/ كشف') }}</span></span>
                        @else
                            <span class="text-sm font-extrabold text-slate-500">{{ __('الكشف') }} <span class="text-xs font-semibold text-slate-400">{{ __('— السعر عند الحجز') }}</span></span>
                        @endif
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
        {{-- v45: جملة نصية رمادية هادية — نفس ستايل سطر «اختار الدكتور المناسب…» بالظبط، من غير أي زرار
             v47: الجملة نفسها بقت لينك هادي لصفحة الأطباء كلهم (من غير سهم ولا زرار ولا تغيير في الستايل) --}}
        <p class="mt-7 text-center text-slate-500"><a href="{{ route('doctors.all') }}" class="text-inherit transition hover:text-brand-600">{{ __('أكيد في دكاترة تانيين تقدر تشوفهم وانت بتحجز') }}</a></p>
    </div>
</section>

{{-- ===== إزاي تحجز ===== --}}
<section class="mx-auto max-w-7xl px-4 py-16 sm:py-20">
    <div class="mb-10 text-center">
        <span class="badge bg-brand-50 text-brand-700 ring-1 ring-brand-100">{{ __('إزاي تحجز؟') }}</span>
        <h2 class="section-title mt-3 text-3xl font-black text-slate-900">{{ __('٣ خطوات وميعادك محجوز') }}</h2>
    </div>
    <div class="grid gap-5 sm:grid-cols-3">
        @foreach ([
            ['calendar', 'اختار الدكتور والميعاد', 'شوف المواعيد المتاحة لكل دكتور واختار اللي يناسبك.'],
            ['user', 'اكتب بياناتك', 'اسمك ورقم موبايلك بس. تقدر تحجز كزائر أو بحساب مجاني.'],
            ['whatsapp', 'استلم التأكيد', 'العيادة بتراجع حجزك وبتأكده، وتقدر تكمل معاهم واتساب.'],
        ] as $i => [$icon, $title, $desc])
            <div class="card relative overflow-hidden">
                <span class="absolute -top-3 left-4 text-7xl font-black text-slate-100">{{ $i + 1 }}</span>
                <span class="relative grid h-12 w-12 place-items-center rounded-2xl bg-gradient-to-br from-brand-500 to-brand-700 text-white shadow-lg shadow-brand-600/25"><x-icon :name="$icon" class="h-6 w-6" /></span>
                <h3 class="relative mt-4 font-extrabold text-slate-900">{{ $title }}</h3>
                <p class="relative mt-1.5 text-sm leading-7 text-slate-500">{{ $desc }}</p>
            </div>
        @endforeach
    </div>

    <div class="bg-hero-grid mt-14 flex flex-col items-center justify-between gap-6 rounded-3xl px-8 py-10 text-white sm:flex-row">
        <div>
            <h3 class="text-2xl font-black">{{ __('جاهز تحجز ميعادك؟') }}</h3>
            <p class="mt-1 text-sm text-slate-300">{{ __('المواعيد المتاحة بتتحدث لحظيًا — احجز قبل ما اليوم يتملى.') }}</p>
        </div>
        <a href="{{ route('booking.create') }}" class="btn btn-secondary btn-lg shrink-0">{{ __('احجز دلوقتي') }}</a>
    </div>
</section>

@endsection

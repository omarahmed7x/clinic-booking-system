@extends('layouts.app')

@section('content')
{{-- Hero --}}
<section class="relative overflow-hidden bg-gradient-to-bl from-brand-600 via-brand-700 to-brand-900 text-white">
    <div class="absolute -top-24 -start-24 h-72 w-72 rounded-full bg-white/10 blur-2xl"></div>
    <div class="absolute -bottom-24 -end-24 h-80 w-80 rounded-full bg-brand-500/30 blur-3xl"></div>
    <div class="relative mx-auto grid max-w-6xl items-center gap-10 px-4 py-20 md:grid-cols-2 md:py-28">
        <div>
            <span class="badge bg-white/15 text-white">حجز أونلاين في أقل من دقيقة</span>
            <h1 class="mt-5 text-4xl font-extrabold leading-tight md:text-5xl">صحتك تستاهل<br>أحسن رعاية</h1>
            <p class="mt-5 max-w-md text-lg leading-8 text-brand-100">{{ config('clinic.tagline') }}. اختار دكتورك واليوم والميعاد المناسب، وهيوصلك إشعار أول ما العيادة تأكد حجزك.</p>
            <div class="mt-8 flex flex-wrap gap-3">
                <a href="{{ route('booking.create') }}" class="btn btn-light">احجز ميعادك الآن</a>
                <a href="#doctors" class="btn border border-white/40 text-white hover:bg-white/10">تعرّف على الأطباء</a>
            </div>
        </div>
        <div class="grid grid-cols-2 gap-4">
            @foreach ([['+15', 'سنة خبرة'], [$doctors->count().'', 'أطباء متخصصين'], ['+10,000', 'مريض بيثق فينا'], ['4.9★', 'تقييم المرضى']] as [$n, $l])
                <div class="rounded-2xl bg-white/10 p-6 text-center ring-1 ring-white/20 backdrop-blur">
                    <div class="text-3xl font-extrabold">{{ $n }}</div>
                    <div class="mt-1 text-sm text-brand-100">{{ $l }}</div>
                </div>
            @endforeach
        </div>
    </div>
</section>

{{-- Doctors --}}
<section id="doctors" class="mx-auto max-w-6xl scroll-mt-20 px-4 pt-20">
    <h2 class="text-3xl font-extrabold text-slate-900">أطباؤنا</h2>
    <p class="mt-2 text-slate-500">نخبة من الأطباء الاستشاريين والأخصائيين</p>
    <div class="mt-8 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
        @foreach ($doctors as $doctor)
            <div class="card flex flex-col transition hover:-translate-y-1 hover:shadow-lg">
                <div class="flex items-center gap-4">
                    <div class="grid h-16 w-16 shrink-0 place-items-center rounded-2xl text-2xl font-extrabold text-white" style="background: {{ $doctor->color }}">{{ $doctor->initial }}</div>
                    <div>
                        <h3 class="text-lg font-extrabold">{{ $doctor->name }}</h3>
                        <div class="text-sm font-semibold text-brand-700">{{ $doctor->specialty }}</div>
                    </div>
                </div>
                <p class="mt-4 flex-1 text-sm leading-7 text-slate-600">{{ $doctor->bio }}</p>
                <div class="mt-5 flex items-center justify-between border-t border-slate-100 pt-4">
                    <div class="text-sm text-slate-500">سعر الكشف <b class="text-slate-900">{{ $doctor->fee }} جنيه</b></div>
                    <a href="{{ route('booking.create', ['doctor' => $doctor->id]) }}" class="btn btn-primary btn-sm">احجز</a>
                </div>
            </div>
        @endforeach
    </div>
</section>

{{-- Services --}}
<section id="services" class="mx-auto max-w-6xl scroll-mt-20 px-4 pt-20">
    <h2 class="text-3xl font-extrabold text-slate-900">خدماتنا</h2>
    <p class="mt-2 text-slate-500">كل اللي محتاجه في مكان واحد</p>
    <div class="mt-8 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
        @foreach ($services as $service)
            <div class="card">
                <div class="grid h-12 w-12 place-items-center rounded-xl bg-brand-50 text-2xl">{{ $service->icon }}</div>
                <h3 class="mt-4 text-lg font-extrabold">{{ $service->name }}</h3>
                <p class="mt-2 text-sm leading-7 text-slate-600">{{ $service->description }}</p>
                <div class="mt-3 text-sm font-bold text-brand-700">{{ $service->price > 0 ? $service->price.' جنيه' : 'حسب الدكتور' }}</div>
            </div>
        @endforeach
    </div>
</section>

{{-- CTA --}}
<section class="mx-auto mt-20 max-w-6xl px-4">
    <div class="flex flex-col items-center justify-between gap-6 rounded-3xl bg-brand-600 p-10 text-center text-white md:flex-row md:text-start">
        <div>
            <h2 class="text-2xl font-extrabold">جاهز تحجز كشفك؟</h2>
            <p class="mt-1 text-brand-100">اختار الدكتور والميعاد وخلّص في دقيقة.</p>
        </div>
        <a href="{{ route('booking.create') }}" class="btn btn-light">احجز دلوقتي</a>
    </div>
</section>
@endsection

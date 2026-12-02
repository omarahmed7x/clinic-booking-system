<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" href="/favicon.ico" sizes="any">
    <link rel="icon" href="/favicon.svg" type="image/svg+xml">
    <link rel="apple-touch-icon" href="/apple-touch-icon.png">
    <title>@yield('title', 'تسجيل الدخول') - {{ config('clinic.name') }}</title>
    <script nonce="{{ request()->attributes->get('csp_nonce') }}">
        // الوضع الداكن المحفوظ قبل الرسم (بدون وميض)
        try { if (localStorage.getItem('clinic-theme') === 'dark') document.documentElement.classList.add('dark'); } catch (e) {}
    </script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-50 dark:bg-navy-950">
@if (config('clinic.demo'))
    <div class="bg-amber-400 px-3 py-1.5 text-center text-xs font-bold text-amber-950" data-demo-bar>نسخة تجريبية: كل البيانات وهمية وبتتصفّر كل يوم. دخول الإدارة: owner / secretary / doctor وكلمة السر password123</div>
@endif
    <div class="grid min-h-screen lg:grid-cols-2">
        {{-- فورم --}}
        <div class="flex items-center justify-center px-4 py-12">
            <div class="w-full max-w-md">
                <a href="{{ route('home') }}" class="mb-8 flex items-center gap-2.5">
                    <span class="grid h-11 w-11 place-items-center rounded-2xl bg-gradient-to-br from-brand-500 to-brand-700 text-white shadow-lg shadow-brand-600/30">
                        <x-icon name="building" class="h-5.5 w-5.5" />
                    </span>
                    <span class="text-lg font-extrabold text-slate-900">{{ config('clinic.name') }}</span>
                </a>
                @include('partials.flash')
                @yield('form')
            </div>
        </div>

        {{-- بانل جانبي --}}
        <div class="bg-hero-grid relative hidden items-center justify-center overflow-hidden p-12 text-white lg:flex">
            <div class="pointer-events-none absolute inset-0 opacity-[0.07]" style="background-image: linear-gradient(rgb(255 255 255 / .6) 1px, transparent 1px), linear-gradient(90deg, rgb(255 255 255 / .6) 1px, transparent 1px); background-size: 44px 44px;"></div>
            <div class="relative max-w-md">
                <span class="grid h-14 w-14 place-items-center rounded-2xl bg-white/10 ring-1 ring-white/20"><x-icon name="heart" class="h-7 w-7 text-cyan-300" /></span>
                <h2 class="mt-6 text-3xl font-black leading-snug">رعايتك الصحية تبدأ بخطوة</h2>
                <p class="mt-3 leading-8 text-slate-300">حسابك المجاني يخليك تحجز وتتابع وتستلم إشعارات بكل جديد عن مواعيدك.</p>
                <ul class="mt-8 space-y-4 text-sm font-semibold">
                    @foreach ([
                        ['calendar-check', 'احجز وتابع حالة حجوزاتك لحظة بلحظة'],
                        ['history', 'سجل كامل بكشوفاتك وزياراتك'],
                        ['bell', 'إشعار فوري لما العيادة تأكد أو تعتذر'],
                        ['shield', 'بياناتك مشفّرة ومحمية بالكامل'],
                    ] as [$icon, $text])
                        <li class="flex items-center gap-3">
                            <span class="grid h-9 w-9 shrink-0 place-items-center rounded-xl bg-white/10 ring-1 ring-white/15"><x-icon :name="$icon" class="h-4.5 w-4.5 text-cyan-300" /></span>
                            {{ $text }}
                        </li>
                    @endforeach
                </ul>
            </div>
        </div>
    </div>
@include('partials.confirm-modal')
</body>
</html>

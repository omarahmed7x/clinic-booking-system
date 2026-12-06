<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    @php($metaDesc = trim($__env->yieldContent('meta_description')) ?: config('clinic.name').' - احجز ميعادك أونلاين بسهولة')
    <meta name="description" content="{{ $metaDesc }}">
    <link rel="canonical" href="{{ url()->current() }}">
    <meta property="og:type" content="website">
    <meta property="og:locale" content="ar_EG">
    <meta property="og:site_name" content="{{ config('clinic.name') }}">
    <meta property="og:title" content="{{ trim($__env->yieldContent('title')) ?: config('clinic.name') }}">
    <meta property="og:description" content="{{ $metaDesc }}">
    <meta property="og:url" content="{{ url()->current() }}">
    <meta name="theme-color" content="#0f1f4a">
    <link rel="manifest" href="/manifest.webmanifest">
    <link rel="preload" href="/fonts/cairo-0.woff2" as="font" type="font/woff2" crossorigin>
    @if (View::hasSection('noindex'))<meta name="robots" content="noindex, nofollow">@endif
    @stack('head')
    <link rel="icon" href="/favicon.ico" sizes="any">
    <link rel="icon" href="/favicon.svg" type="image/svg+xml">
    <link rel="apple-touch-icon" href="/apple-touch-icon.png">
    <title>@yield('title', config('clinic.name'))</title>
    {{-- v27: ألوان أفاتار الأطباء كـCSS classes بدل style مضمّن (CSP) --}}
    <style nonce="{{ request()->attributes->get('csp_nonce') }}">{!! \App\Support\DoctorColors::css() !!}</style>
    <script nonce="{{ request()->attributes->get('csp_nonce') }}">
        // الوضع الداكن المحفوظ قبل الرسم (بدون وميض)
        try { if (localStorage.getItem('clinic-theme') === 'dark') document.documentElement.classList.add('dark'); } catch (e) {}
    </script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body data-time-format="{{ \App\Support\TimeFmt::is24() ? '24' : '12' }}" class="public-page flex min-h-screen flex-col">
@if (config('clinic.demo'))
    <div class="bg-amber-400 px-3 py-1.5 text-center text-xs font-bold text-amber-950" data-demo-bar>{{ __('نسخة تجريبية: كل البيانات وهمية وبتتصفّر كل يوم. دخول الإدارة: owner / secretary / doctor وكلمة السر password123') }}</div>
@endif

    {{-- v47: «أطباؤنا» بينزل لقسم الأطباء في الصفحة الرئيسية، مش بيوديه لصفحة الأطباء القديمة --}}
    @php($doctorsHref = request()->routeIs('home') ? '#doctors' : route('home').'#doctors')
    <header class="site-header border-b border-slate-200/70 bg-white/95">
        <div class="mx-auto flex h-16 max-w-7xl items-center justify-between gap-4 px-4">
            <a href="{{ route('home') }}" class="flex items-center gap-2.5">
                @if ($logoUrl = \App\Models\Setting::logoUrl())
                    <img src="{{ $logoUrl }}" alt="لوجو {{ config('clinic.name') }}" width="40" height="40" class="h-10 w-10 rounded-2xl object-contain ring-1 ring-slate-200">
                @else
                    <span class="grid h-10 w-10 place-items-center rounded-2xl bg-gradient-to-br from-brand-500 to-brand-700 text-white shadow-lg shadow-brand-600/30">
                        <x-icon name="building" class="h-5.5 w-5.5" />
                    </span>
                @endif
                <span class="leading-tight">
                    <span class="block text-base font-extrabold text-slate-900">{{ config('clinic.name') }}</span>
                    <span class="hidden text-[11px] font-semibold text-slate-400 sm:block">{{ config('clinic.tagline') }}</span>
                </span>
            </a>

            <nav class="hidden items-center gap-1 text-sm font-bold text-slate-600 lg:flex">
                <a href="{{ route('home') }}" class="rounded-lg px-3 py-2 transition hover:bg-slate-100 hover:text-brand-700">{{ __('الرئيسية') }}</a>
                <a href="{{ route('home') }}#services" class="rounded-lg px-3 py-2 transition hover:bg-slate-100 hover:text-brand-700">{{ __('خدماتنا') }}</a>
                <a href="{{ $doctorsHref }}" class="rounded-lg px-3 py-2 transition hover:bg-slate-100 hover:text-brand-700">{{ __('أطباؤنا') }}</a>
                <a href="{{ route('booking.track') }}" class="rounded-lg px-3 py-2 transition hover:bg-slate-100 hover:text-brand-700">{{ __('تتبع حجزك') }}</a>
@if (\App\Support\Prescriptions::canRead())                <a href="{{ route('booking.track.meds') }}" class="rounded-lg px-3 py-2 transition hover:bg-slate-100 hover:text-brand-700">{{ __('تتبع علاجك') }}</a>@endif
                <a href="{{ route('home') }}#contact" class="rounded-lg px-3 py-2 transition hover:bg-slate-100 hover:text-brand-700">{{ __('تواصل معنا') }}</a>
            </nav>

            <div class="hidden items-center gap-2 lg:flex">
                <button id="themeToggle" type="button" class="icon-btn" aria-label="تبديل الوضع الداكن">
                        <span id="themeIconMoon" data-theme-moon><x-icon name="moon" class="h-5 w-5" /></span>
                        <span id="themeIconSun" data-theme-sun class="hidden"><x-icon name="sun" class="h-5 w-5" /></span>
                    </button>
                @auth('web')
                    <a href="{{ route('account.index') }}" class="btn btn-secondary btn-sm">
                        <x-icon name="user" class="h-4 w-4" /> {{ __('حسابي') }}
                    </a>
                    <a href="{{ route('booking.create') }}" class="btn btn-primary btn-sm">{{ __('احجز ميعادك') }}</a>
                @else
                    <a href="{{ route('login') }}" class="btn btn-ghost btn-sm">
                        <x-icon name="login" class="h-4 w-4" /> {{ __('تسجيل الدخول') }}
                    </a>
                    <a href="{{ route('booking.create') }}" class="btn btn-primary btn-sm">{{ __('احجز ميعادك') }}</a>
                @endauth
            </div>

            <div class="flex items-center gap-1 lg:hidden">
            <button id="themeToggle2" type="button" class="icon-btn" aria-label="تبديل الوضع الداكن">
                <span data-theme-moon><x-icon name="moon" class="h-5 w-5" /></span>
                <span data-theme-sun class="hidden"><x-icon name="sun" class="h-5 w-5" /></span>
            </button>
            <button id="navToggle" class="icon-btn lg:hidden" aria-label="{{ __('القائمة') }}">
                <x-icon name="menu" class="h-6 w-6" />
            </button>
            </div>
        </div>

        <div id="navMenu" class="hidden border-t border-slate-100 bg-white px-4 py-3 lg:hidden">
            <div class="flex flex-col gap-1 text-sm font-bold text-slate-700">
                <a href="{{ route('home') }}" class="rounded-lg px-3 py-2.5 hover:bg-slate-100">{{ __('الرئيسية') }}</a>
                <a href="{{ route('home') }}#services" class="rounded-lg px-3 py-2.5 hover:bg-slate-100">{{ __('خدماتنا') }}</a>
                <a href="{{ $doctorsHref }}" class="rounded-lg px-3 py-2.5 hover:bg-slate-100">{{ __('أطباؤنا') }}</a>
                <a href="{{ route('booking.track') }}" class="rounded-lg px-3 py-2.5 hover:bg-slate-100">{{ __('تتبع حجزك') }}</a>
@if (\App\Support\Prescriptions::canRead())                <a href="{{ route('booking.track.meds') }}" class="rounded-lg px-3 py-2.5 hover:bg-slate-100">{{ __('تتبع علاجك') }}</a>@endif
                <a href="{{ route('home') }}#contact" class="rounded-lg px-3 py-2.5 hover:bg-slate-100">{{ __('تواصل معنا') }}</a>
                <div class="mt-2 flex gap-2 border-t border-slate-100 pt-3">
                    @auth('web')
                        <a href="{{ route('account.index') }}" class="btn btn-secondary btn-sm flex-1">{{ __('حسابي') }}</a>
                    @else
                        <a href="{{ route('login') }}" class="btn btn-secondary btn-sm flex-1">{{ __('تسجيل الدخول') }}</a>
                    @endauth
                    <a href="{{ route('booking.create') }}" class="btn btn-primary btn-sm flex-1">{{ __('احجز ميعادك') }}</a>
                </div>
            </div>
        </div>
    </header>

    <main @if (View::hasSection('inplace')) id="app-main" @endif class="flex-1">
        @include('partials.flash')
        @yield('content')
    </main>

    <footer id="contact" class="bg-hero-grid mt-16 text-slate-300">
        <div class="mx-auto grid max-w-7xl gap-10 px-4 py-14 sm:grid-cols-2 lg:grid-cols-4">
            <div class="sm:col-span-2 lg:col-span-1">
                <div class="flex items-center gap-2.5">
                    @if ($logoUrl = \App\Models\Setting::logoUrl())
                        <img src="{{ $logoUrl }}" alt="" width="40" height="40" class="h-10 w-10 rounded-2xl bg-white/95 object-contain p-1 ring-1 ring-white/15">
                    @else
                        <span class="grid h-10 w-10 place-items-center rounded-2xl bg-white/10 text-white ring-1 ring-white/15">
                            <x-icon name="building" class="h-5 w-5" />
                        </span>
                    @endif
                    <span class="text-lg font-extrabold text-white">{{ config('clinic.name') }}</span>
                </div>
                <p class="mt-4 text-sm leading-7 text-slate-400">{{ config('clinic.tagline') }}. احجز ميعادك أونلاين في أقل من دقيقة، والتأكيد بيوصلك من العيادة.</p>
            </div>
            <div>
                <h2 class="mb-4 text-sm font-extrabold text-white">{{ __('تواصل معنا') }}</h2>
                <ul class="space-y-3 text-sm">
                    <li class="flex items-center gap-2.5"><x-icon name="phone" class="h-4.5 w-4.5 text-brand-300" /><span dir="ltr">{{ config('clinic.phone') }}</span></li>
                    <li class="flex items-center gap-2.5"><x-icon name="location" class="h-4.5 w-4.5 text-brand-300" />{{ config('clinic.address') }}</li>
                    <li class="flex items-center gap-2.5"><x-icon name="clock" class="h-4.5 w-4.5 text-brand-300" />{{ config('clinic.hours_text') }}</li>
                </ul>
            </div>
            <div>
                <h2 class="mb-4 text-sm font-extrabold text-white">{{ __('روابط سريعة') }}</h2>
                <ul class="space-y-2.5 text-sm">
                    <li><a class="transition hover:text-white" href="{{ route('booking.create') }}">{{ __('احجز ميعادك') }}</a></li>
                    <li><a class="transition hover:text-white" href="{{ route('home') }}#services">{{ __('خدماتنا') }}</a></li>
                    <li><a class="transition hover:text-white" href="{{ $doctorsHref }}">{{ __('أطباؤنا') }}</a></li>
                    <li><a class="transition hover:text-white" href="{{ route('register') }}">{{ __('إنشاء حساب') }}</a></li>
                    @if (\App\Support\Prescriptions::canRead())<li><a class="transition hover:text-white" href="{{ route('booking.track.meds') }}">{{ __('تتبع علاجك') }}</a></li>@endif
                    <li><a class="transition hover:text-white" href="{{ route('privacy') }}">{{ __('سياسة الخصوصية') }}</a></li>
                </ul>
            </div>
            <div>
                <h2 class="mb-4 text-sm font-extrabold text-white">{{ __('احجز بسهولة') }}</h2>
                <p class="text-sm leading-7 text-slate-400">{{ __('اختار الدكتور والميعاد المناسب ليك، وأكّد حجزك على واتساب.') }}</p>
                <a href="{{ route('booking.create') }}" class="btn btn-secondary btn-sm mt-4">{{ __('ابدأ الحجز') }}</a>
            </div>
        </div>
        <div class="border-t border-white/10 py-5 text-center text-xs text-slate-500">
            {{ config('clinic.name') }} © {{ date('Y') }} — جميع الحقوق محفوظة
            <span class="build-stamp">{{ config('clinic.build') }}</span>
        </div>
    </footer>

    <script nonce="{{ request()->attributes->get('csp_nonce') }}">
        document.getElementById('navToggle')?.addEventListener('click', () =>
            document.getElementById('navMenu').classList.toggle('hidden'));
    </script>
@unless (View::hasSection('inplace') || request()->routeIs('booking.*'))
    <div class="h-14 sm:hidden" aria-hidden="true"></div>
    <nav class="fixed inset-x-0 bottom-0 z-30 grid grid-cols-3 gap-2 border-t border-slate-200 bg-white/95 p-2 sm:hidden" aria-label="{{ __('إجراءات سريعة') }}" data-mobile-bar>
        <a href="{{ route('booking.create') }}" class="btn btn-primary btn-sm justify-center"><x-icon name="calendar" class="h-4 w-4" /> {{ __('احجز') }}</a>
        <a href="tel:{{ config('clinic.phone') }}" class="btn btn-secondary btn-sm justify-center"><x-icon name="phone" class="h-4 w-4" /> {{ __('اتصل') }}</a>
        <a href="https://wa.me/{{ config('clinic.whatsapp') }}" rel="noopener" class="btn btn-secondary btn-sm justify-center"><x-icon name="whatsapp" class="h-4 w-4" /> {{ __('واتساب') }}</a>
    </nav>
@endunless
@include('partials.confirm-modal')
</body>
</html>

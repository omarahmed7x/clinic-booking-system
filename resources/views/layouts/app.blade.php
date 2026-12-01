<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#0f766e">
    <title>@yield('title', config('clinic.name'))</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen font-sans">
    <a href="#main" class="sr-only focus:not-sr-only focus:absolute focus:z-50 focus:m-2 focus:rounded-lg focus:bg-white focus:px-4 focus:py-2">تخطي للمحتوى</a>
    @php($me = auth()->user())
    <header class="sticky top-0 z-30 border-b border-slate-200 bg-white/90 backdrop-blur">
        <div class="mx-auto flex max-w-6xl items-center justify-between gap-3 px-4 py-3">
            <a href="{{ route('home') }}" class="flex items-center gap-2 text-lg font-extrabold text-brand-700 sm:text-xl">
                <span class="grid h-10 w-10 place-items-center rounded-xl bg-brand-600 text-white">✚</span>
                <span class="truncate">{{ config('clinic.name') }}</span>
            </a>
            <nav class="hidden items-center gap-6 font-semibold text-slate-600 md:flex" aria-label="التنقل الرئيسي">
                <a href="{{ route('home') }}#doctors" class="hover:text-brand-700">الأطباء</a>
                <a href="{{ route('home') }}#services" class="hover:text-brand-700">الخدمات</a>
                <a href="{{ route('home') }}#contact" class="hover:text-brand-700">تواصل معنا</a>
            </nav>
            <div class="flex items-center gap-2">
                @if ($me && $me->isPatient())
                    @php($unread = $me->unreadNotifications()->count())
                    <a href="{{ route('account.notifications') }}" class="relative rounded-xl p-2 text-xl hover:bg-slate-100" aria-label="الإشعارات">
                        🔔
                        @if ($unread)<span class="absolute -top-0.5 -end-0.5 grid h-5 min-w-5 place-items-center rounded-full bg-red-600 px-1 text-xs font-bold text-white">{{ $unread }}</span>@endif
                    </a>
                    <a href="{{ route('account.index') }}" class="hidden rounded-xl px-3 py-2 text-sm font-bold text-slate-700 hover:bg-slate-100 sm:block">حجوزاتي</a>
                @elseif ($me && $me->isStaff())
                    <a href="{{ route('admin.dashboard') }}" class="hidden rounded-xl px-3 py-2 text-sm font-bold text-slate-700 hover:bg-slate-100 sm:block">لوحة التحكم</a>
                @else
                    <a href="{{ route('login') }}" class="hidden rounded-xl px-3 py-2 text-sm font-bold text-slate-700 hover:bg-slate-100 sm:block">دخول</a>
                @endif
                <a href="{{ route('booking.create') }}" class="btn btn-primary btn-sm">احجز كشف</a>
                <button type="button" id="menuBtn" class="rounded-xl p-2 text-2xl hover:bg-slate-100 md:hidden" aria-label="القائمة" aria-expanded="false" aria-controls="mobileMenu">☰</button>
            </div>
        </div>
        <nav id="mobileMenu" class="hidden border-t border-slate-100 bg-white px-4 py-3 md:hidden" aria-label="القائمة">
            <div class="flex flex-col gap-1 font-semibold text-slate-700">
                <a class="rounded-lg px-3 py-2.5 hover:bg-slate-100" href="{{ route('home') }}#doctors">الأطباء</a>
                <a class="rounded-lg px-3 py-2.5 hover:bg-slate-100" href="{{ route('home') }}#services">الخدمات</a>
                <a class="rounded-lg px-3 py-2.5 hover:bg-slate-100" href="{{ route('home') }}#contact">تواصل معنا</a>
                @if ($me && $me->isPatient())
                    <a class="rounded-lg px-3 py-2.5 hover:bg-slate-100" href="{{ route('account.index') }}">حجوزاتي</a>
                    <a class="rounded-lg px-3 py-2.5 hover:bg-slate-100" href="{{ route('account.profile') }}">بياناتي</a>
                @elseif ($me && $me->isStaff())
                    <a class="rounded-lg px-3 py-2.5 hover:bg-slate-100" href="{{ route('admin.dashboard') }}">لوحة التحكم</a>
                @else
                    <a class="rounded-lg px-3 py-2.5 hover:bg-slate-100" href="{{ route('login') }}">دخول</a>
                    <a class="rounded-lg px-3 py-2.5 hover:bg-slate-100" href="{{ route('register') }}">إنشاء حساب</a>
                @endif
                @if ($me)
                    <form method="POST" action="{{ route('logout') }}">@csrf<button class="w-full rounded-lg px-3 py-2.5 text-start text-red-700 hover:bg-red-50">تسجيل خروج</button></form>
                @endif
            </div>
        </nav>
    </header>

    <main id="main">
        @hasSection('flash')
        @else
            @if (session('ok') || session('info'))<div class="mx-auto max-w-3xl px-4 pt-6">@include('partials.flash')</div>@endif
        @endif
        @yield('content')
    </main>

    <footer id="contact" class="mt-20 bg-brand-900 text-brand-100">
        <div class="mx-auto grid max-w-6xl gap-8 px-4 py-12 md:grid-cols-3">
            <div>
                <div class="mb-3 text-xl font-extrabold text-white">{{ config('clinic.name') }}</div>
                <p class="text-sm leading-7 opacity-80">{{ config('clinic.tagline') }}</p>
            </div>
            <div class="space-y-2 text-sm">
                <div class="font-bold text-white">تواصل معنا</div>
                <div>📞 <a dir="ltr" href="tel:{{ config('clinic.phone') }}">{{ config('clinic.phone') }}</a></div>
                <div>💬 <a href="https://wa.me/{{ config('clinic.whatsapp') }}" target="_blank" rel="noopener" class="underline">واتساب</a></div>
                <div>📍 {{ config('clinic.address') }}</div>
            </div>
            <div class="space-y-2 text-sm">
                <div class="font-bold text-white">مواعيد العمل</div>
                <div>{{ config('clinic.hours_text') }}</div>
                <a href="{{ route('admin.login') }}" class="inline-block pt-2 text-xs opacity-60 hover:opacity-100">دخول الإدارة</a>
            </div>
        </div>
        <div class="border-t border-white/10 py-4 text-center text-xs opacity-60">© {{ date('Y') }} {{ config('clinic.name') }}</div>
    </footer>
    <script>
        const mb = document.getElementById('menuBtn'), mm = document.getElementById('mobileMenu');
        mb.addEventListener('click', () => { const o = mm.classList.toggle('hidden') === false; mb.setAttribute('aria-expanded', o); });
    </script>
</body>
</html>

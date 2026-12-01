<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', config('clinic.name'))</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen font-sans">
    <header class="sticky top-0 z-30 border-b border-slate-200 bg-white/90 backdrop-blur">
        <div class="mx-auto flex max-w-6xl items-center justify-between px-4 py-3">
            <a href="{{ route('home') }}" class="flex items-center gap-2 text-xl font-extrabold text-brand-700">
                <span class="grid h-10 w-10 place-items-center rounded-xl bg-brand-600 text-white">✚</span>
                {{ config('clinic.name') }}
            </a>
            <nav class="hidden items-center gap-6 font-semibold text-slate-600 md:flex">
                <a href="{{ route('home') }}#doctors" class="hover:text-brand-700">الأطباء</a>
                <a href="{{ route('home') }}#services" class="hover:text-brand-700">الخدمات</a>
                <a href="{{ route('home') }}#contact" class="hover:text-brand-700">تواصل معنا</a>
            </nav>
            <a href="{{ route('booking.create') }}" class="btn btn-primary btn-sm">احجز كشف</a>
        </div>
    </header>

    <main>@yield('content')</main>

    <footer id="contact" class="mt-20 bg-brand-900 text-brand-100">
        <div class="mx-auto grid max-w-6xl gap-8 px-4 py-12 md:grid-cols-3">
            <div>
                <div class="mb-3 text-xl font-extrabold text-white">{{ config('clinic.name') }}</div>
                <p class="text-sm leading-7 opacity-80">{{ config('clinic.tagline') }}</p>
            </div>
            <div class="space-y-2 text-sm">
                <div class="font-bold text-white">تواصل معنا</div>
                <div>📞 <a dir="ltr" href="tel:{{ config('clinic.phone') }}">{{ config('clinic.phone') }}</a></div>
                <div>💬 <a href="https://wa.me/{{ config('clinic.whatsapp') }}" target="_blank" class="underline">واتساب</a></div>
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
</body>
</html>

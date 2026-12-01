<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'لوحة التحكم') - {{ config('clinic.name') }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen font-sans">
    <div class="md:flex">
        <aside class="bg-brand-900 text-brand-100 md:min-h-screen md:w-64 md:shrink-0">
            <div class="flex items-center justify-between gap-2 p-5 pb-3">
                <div class="text-xl font-extrabold text-white">✚ {{ config('clinic.name') }}</div>
                <span class="rounded-full bg-white/15 px-2.5 py-0.5 text-xs font-bold text-white">{{ auth()->user()->role_label }}</span>
            </div>
            <nav class="flex gap-1 overflow-x-auto px-3 pb-3 md:block md:space-y-1">
                @php($items = [['admin.dashboard', 'الحجوزات', '📅']])
                @if (auth()->user()->isOwner())
                    @php($items = array_merge($items, [['admin.doctors.index', 'الأطباء', '👨‍⚕️'], ['admin.services.index', 'الخدمات', '🩺'], ['admin.users.index', 'الحسابات', '👥']]))
                @endif
                @foreach ($items as [$r, $label, $i])
                    <a href="{{ route($r) }}" class="flex items-center gap-3 whitespace-nowrap rounded-xl px-4 py-2.5 font-semibold transition hover:bg-white/10 {{ request()->routeIs(str_replace('.index', '.*', $r)) ? 'bg-white/15 text-white' : '' }}">{{ $i }} {{ $label }}</a>
                @endforeach
                <a href="{{ route('admin.password') }}" class="flex items-center gap-3 whitespace-nowrap rounded-xl px-4 py-2.5 font-semibold hover:bg-white/10 {{ request()->routeIs('admin.password') ? 'bg-white/15 text-white' : '' }}">🔑 كلمة السر</a>
                <a href="{{ route('home') }}" target="_blank" class="flex items-center gap-3 whitespace-nowrap rounded-xl px-4 py-2.5 font-semibold hover:bg-white/10">🌐 الموقع</a>
                <form method="POST" action="{{ route('admin.logout') }}">@csrf
                    <button class="flex w-full cursor-pointer items-center gap-3 whitespace-nowrap rounded-xl px-4 py-2.5 font-semibold hover:bg-white/10">🚪 خروج</button>
                </form>
            </nav>
        </aside>
        <main class="min-w-0 flex-1 p-4 md:p-8">
            @include('partials.flash')
            @yield('content')
        </main>
    </div>
</body>
</html>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') - {{ config('clinic.name') }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="grid min-h-screen place-items-center bg-gradient-to-bl from-brand-600 to-brand-900 p-4 font-sans">
    <div class="w-full max-w-md">
        <a href="{{ route('home') }}" class="mb-5 flex items-center justify-center gap-2 text-xl font-extrabold text-white">
            <span class="grid h-10 w-10 place-items-center rounded-xl bg-white/15">✚</span> {{ config('clinic.name') }}
        </a>
        <div class="card space-y-5 p-6 sm:p-8">
            <div class="text-center">
                <h1 class="text-xl font-extrabold">@yield('heading')</h1>
                @hasSection('sub')<p class="mt-1 text-sm text-slate-500">@yield('sub')</p>@endif
            </div>
            @include('partials.flash')
            @yield('content')
        </div>
        @yield('below')
    </div>
</body>
</html>

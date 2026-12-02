<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex,nofollow">
    <title>دخول الموظفين - {{ config('clinic.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
@if (config('clinic.demo'))
    <div class="bg-amber-400 px-3 py-1.5 text-center text-xs font-bold text-amber-950" data-demo-bar>نسخة تجريبية: كل البيانات وهمية وبتتصفّر كل يوم. دخول الإدارة: owner / secretary / doctor وكلمة السر password123</div>
@endif
<div class="bg-hero-grid relative min-h-screen overflow-hidden">
<div class="pointer-events-none absolute inset-0 opacity-[0.07]" style="background-image: linear-gradient(rgb(255 255 255 / .6) 1px, transparent 1px), linear-gradient(90deg, rgb(255 255 255 / .6) 1px, transparent 1px); background-size: 44px 44px;"></div>
<main class="relative flex min-h-screen items-center justify-center px-4 py-10">
    <div class="w-full max-w-md">
        <div class="mb-6 flex flex-col items-center text-white">
            <span class="grid h-14 w-14 place-items-center rounded-2xl bg-white/10 ring-1 ring-white/20"><x-icon name="shield" class="h-7 w-7 text-cyan-300" /></span>
            @if ($logoUrl = \App\Models\Setting::logoUrl())
                <img src="{{ $logoUrl }}" alt="" class="mx-auto mt-2 h-16 w-16 rounded-2xl bg-white/90 object-contain p-1.5 ring-1 ring-white/20">
            @endif
            <h1 class="mt-4 text-2xl font-black">{{ config('clinic.name') }}</h1>
            <p class="mt-1 text-sm font-semibold text-slate-300">دخول الموظفين</p>
        </div>
        <div class="card !p-7">
            @if ($errors->any())
                <div class="mb-4 flex items-start gap-2.5 rounded-xl bg-rose-50 px-4 py-3 text-sm font-bold text-rose-800 ring-1 ring-rose-200">
                    <x-icon name="warning" class="mt-0.5 h-5 w-5 shrink-0 text-rose-500" /> <div>{{ $errors->first() }}</div>
                </div>
            @endif
            @if (session('ok'))
                <div class="mb-4 rounded-xl bg-emerald-50 px-4 py-3 text-sm font-bold text-emerald-800 ring-1 ring-emerald-200">{{ session('ok') }}</div>
            @endif
            <form method="POST" action="{{ route('admin.login') }}" class="space-y-4">
                @csrf
                <div>
                    <label class="label" for="username">اسم المستخدم</label>
                    <div class="relative">
                        <span class="pointer-events-none absolute inset-y-0 start-0 grid w-11 place-items-center text-slate-400"><x-icon name="user" class="h-5 w-5" /></span>
                        <input id="username" name="username" type="text" dir="ltr" autocomplete="username" autocapitalize="none" spellcheck="false" class="input ps-11" value="{{ old('username') }}" required autofocus>
                    </div>
                </div>
                <div>
                    <label class="label" for="password">كلمة السر</label>
                    <div class="relative">
                        <span class="pointer-events-none absolute inset-y-0 start-0 grid w-11 place-items-center text-slate-400"><x-icon name="lock" class="h-5 w-5" /></span>
                        <input id="password" name="password" type="password" dir="ltr" autocomplete="current-password" class="input ps-11" required>
                    </div>
                </div>
                <button class="btn btn-primary w-full py-3"><x-icon name="login" class="h-5 w-5" /> دخول</button>
            </form>
        </div>
    </div>
</main>
</div>
</body>
</html>

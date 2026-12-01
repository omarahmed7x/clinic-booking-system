<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex,nofollow">
    <title>التحقق بخطوتين - {{ config('clinic.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
<div class="bg-hero-grid relative min-h-screen overflow-hidden">
<div class="pointer-events-none absolute inset-0 opacity-[0.07]" style="background-image: linear-gradient(rgb(255 255 255 / .6) 1px, transparent 1px), linear-gradient(90deg, rgb(255 255 255 / .6) 1px, transparent 1px); background-size: 44px 44px;"></div>
<main class="relative flex min-h-screen items-center justify-center px-4 py-10">
    <div class="w-full max-w-md">
        <div class="mb-6 flex flex-col items-center text-white">
            <span class="grid h-14 w-14 place-items-center rounded-2xl bg-white/10 ring-1 ring-white/20"><x-icon name="shield" class="h-7 w-7 text-cyan-300" /></span>
            <h1 class="mt-4 text-2xl font-black">{{ config('clinic.name') }}</h1>
            <p class="mt-1 text-sm font-semibold text-slate-300">التحقق بخطوتين</p>
        </div>
        <div class="card !p-7">
            @if ($errors->any())
                <div class="mb-4 flex items-start gap-2.5 rounded-xl bg-rose-50 px-4 py-3 text-sm font-bold text-rose-800 ring-1 ring-rose-200">
                    <x-icon name="warning" class="mt-0.5 h-5 w-5 shrink-0 text-rose-500" /> <div>{{ $errors->first() }}</div>
                </div>
            @endif
            <p class="mb-4 text-sm font-semibold text-slate-600">افتح تطبيق التحقق على موبايلك واكتب الكود المكوّن من 6 أرقام. لو الموبايل مش معاك، استخدم كود استرداد.</p>
            <form method="POST" action="{{ route('admin.2fa.verify') }}" class="space-y-4">
                @csrf
                <div>
                    <label class="label" for="code">كود التحقق</label>
                    <input id="code" name="code" type="text" inputmode="numeric" dir="ltr" autocomplete="one-time-code" class="input text-center font-mono text-2xl tracking-[0.4em]" maxlength="10" required autofocus>
                </div>
                <button class="btn btn-primary w-full py-3"><x-icon name="check" class="h-5 w-5" /> تأكيد الدخول</button>
            </form>
            <p class="mt-4 text-center"><a class="text-sm font-bold text-slate-400 hover:text-slate-600" href="{{ route('admin.login') }}">رجوع لصفحة الدخول</a></p>
        </div>
    </div>
</main>
</div>
</body>
</html>

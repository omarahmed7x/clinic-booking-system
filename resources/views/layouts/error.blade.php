<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex">
    <title>@yield('title') - {{ config('clinic.name') }}</title>
    @vite(['resources/css/app.css'])
</head>
<body class="grid min-h-screen place-items-center bg-slate-50 px-4">
    <div class="card w-full max-w-md text-center !p-9">
        <span class="mx-auto grid h-16 w-16 place-items-center rounded-2xl bg-brand-50 text-brand-600"><x-icon :name="trim($__env->yieldContent('icon', 'info'))" class="h-8 w-8" /></span>
        <div class="mt-5 text-5xl font-black text-slate-200" dir="ltr">@yield('code')</div>
        <h1 class="mt-2 text-xl font-black text-slate-900">@yield('title')</h1>
        <p class="mt-2 leading-7 text-slate-500">@yield('message')</p>
        <a href="{{ url('/') }}" class="btn btn-primary mt-7 w-full"><x-icon name="home" class="h-5 w-5" /> الرجوع للرئيسية</a>
    </div>
</body>
</html>

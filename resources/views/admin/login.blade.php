<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>دخول الإدارة - {{ config('clinic.name') }}</title>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="grid min-h-screen place-items-center bg-gradient-to-bl from-brand-600 to-brand-900 p-4 font-sans">
    <form method="POST" action="{{ route('admin.login') }}" class="card w-full max-w-sm space-y-5 p-8">
        @csrf
        <div class="text-center">
            <div class="mx-auto grid h-14 w-14 place-items-center rounded-2xl bg-brand-600 text-2xl text-white">✚</div>
            <h1 class="mt-3 text-xl font-extrabold">دخول لوحة التحكم</h1>
        </div>
        <div>
            <label class="label" for="email">الإيميل</label>
            <input id="email" name="email" type="email" dir="ltr" class="input text-end" value="{{ old('email') }}" required autofocus>
            @error('email') <p class="err">{{ $message }}</p> @enderror
        </div>
        <div>
            <label class="label" for="password">كلمة السر</label>
            <input id="password" name="password" type="password" dir="ltr" class="input text-end" required>
        </div>
        <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="remember" class="accent-brand-600"> افتكرني</label>
        <button class="btn btn-primary w-full">دخول</button>
    </form>
</body>
</html>

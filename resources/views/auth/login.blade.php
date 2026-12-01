@extends('layouts.auth')
@section('title', 'تسجيل الدخول')
@section('heading', 'تسجيل الدخول')
@section('sub', 'ادخل بحسابك عشان تحجز وتتابع حجوزاتك')
@section('content')
<form method="POST" action="{{ route('login') }}" class="space-y-4">
    @csrf
    <div>
        <label class="label" for="email">الإيميل</label>
        <input id="email" name="email" type="email" dir="ltr" autocomplete="email" class="input text-end" value="{{ old('email') }}" required autofocus>
        @error('email') <p class="err">{{ $message }}</p> @enderror
    </div>
    <div>
        <div class="flex items-center justify-between"><label class="label" for="password">كلمة السر</label><a href="{{ route('password.request') }}" class="mb-1.5 text-xs font-bold text-brand-700 hover:underline">نسيت كلمة السر؟</a></div>
        <input id="password" name="password" type="password" dir="ltr" autocomplete="current-password" class="input text-end" required>
    </div>
    <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="remember" class="accent-brand-600"> افتكرني</label>
    <button class="btn btn-primary w-full">دخول</button>
</form>
@endsection
@section('below')
<p class="mt-5 text-center text-sm text-white/90">معندكش حساب؟ <a href="{{ route('register') }}" class="font-extrabold underline">سجّل دلوقتي</a></p>
@endsection

@extends('layouts.auth')
@section('title', 'تسجيل الدخول')
@section('inline_errors', true)

@section('form')
    <h1 class="text-2xl font-black text-slate-900">أهلًا بيك تاني</h1>
    <p class="mt-1 text-sm text-slate-500">سجّل دخولك لمتابعة حجوزاتك وحسابك</p>

    <form method="POST" action="{{ route('login') }}" class="mt-7 space-y-4">
        @csrf
        <div>
            <label class="label" for="email">الإيميل</label>
            <div class="relative">
                <span class="pointer-events-none absolute inset-y-0 start-0 grid w-11 place-items-center text-slate-400"><x-icon name="mail" class="h-5 w-5" /></span>
                <input id="email" type="email" name="email" value="{{ old('email') }}" class="input ps-11" placeholder="example@mail.com" dir="ltr" required autofocus>
            </div>
            @error('email') <p class="err"><x-icon name="warning" class="h-4 w-4" /> {{ $message }}</p> @enderror
        </div>
        <div>
            <label class="label" for="password">كلمة السر</label>
            <div class="relative">
                <span class="pointer-events-none absolute inset-y-0 start-0 grid w-11 place-items-center text-slate-400"><x-icon name="lock" class="h-5 w-5" /></span>
                <input id="password" type="password" name="password" class="input ps-11" placeholder="••••••••" dir="ltr" required>
            </div>
            @error('password') <p class="err"><x-icon name="warning" class="h-4 w-4" /> {{ $message }}</p> @enderror
        </div>
        <div class="flex items-center justify-between text-sm">
            <label class="flex items-center gap-2 font-semibold text-slate-600"><input type="checkbox" name="remember" class="h-4 w-4 rounded border-slate-300 text-brand-600 focus:ring-brand-500"> فكرني</label>
            <a href="{{ route('password.request') }}" class="font-bold text-brand-600 hover:text-brand-700">نسيت كلمة السر؟</a>
        </div>
        <button class="btn btn-primary w-full py-3"><x-icon name="login" class="h-5 w-5" /> دخول</button>
    </form>

    <p class="mt-6 text-center text-sm text-slate-500">لسه معندكش حساب؟ <a href="{{ route('register') }}" class="font-extrabold text-brand-600 hover:text-brand-700">إنشاء حساب مجاني</a></p>
@endsection

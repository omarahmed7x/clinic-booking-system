@extends('layouts.auth')
@section('title', 'إنشاء حساب')
@section('inline_errors', true)

@section('form')
    <h1 class="text-2xl font-black text-slate-900">إنشاء حساب مجاني</h1>
    <p class="mt-1 text-sm text-slate-500">دقيقة واحدة وتحجز وتتابع مواعيدك من مكان واحد</p>

    <form method="POST" action="{{ route('register') }}" class="mt-7 space-y-4">
        @csrf
        <div>
            <label class="label" for="name">الاسم بالكامل</label>
            <div class="relative">
                <span class="pointer-events-none absolute inset-y-0 start-0 grid w-11 place-items-center text-slate-400"><x-icon name="user" class="h-5 w-5" /></span>
                <input id="name" name="name" value="{{ old('name') }}" class="input ps-11" placeholder="مثال: أحمد محمد علي" required autofocus>
            </div>
            @error('name') <p class="err"><x-icon name="warning" class="h-4 w-4" /> {{ $message }}</p> @enderror
        </div>
        <div>
            <label class="label" for="email">الإيميل</label>
            <div class="relative">
                <span class="pointer-events-none absolute inset-y-0 start-0 grid w-11 place-items-center text-slate-400"><x-icon name="mail" class="h-5 w-5" /></span>
                <input id="email" type="email" name="email" value="{{ old('email') }}" class="input ps-11" placeholder="example@mail.com" dir="ltr" required>
            </div>
            @error('email') <p class="err"><x-icon name="warning" class="h-4 w-4" /> {{ $message }}</p> @enderror
        </div>
        <div>
            <label class="label" for="phone">رقم الموبايل</label>
            <div class="relative">
                <span class="pointer-events-none absolute inset-y-0 start-0 grid w-11 place-items-center text-slate-400"><x-icon name="phone" class="h-5 w-5" /></span>
                <input id="phone" name="phone" value="{{ old('phone') }}" class="input ps-11 text-end" dir="ltr" inputmode="tel" placeholder="01012345678" required>
            </div>
            @error('phone') <p class="err"><x-icon name="warning" class="h-4 w-4" /> {{ $message }}</p> @enderror
        </div>
        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label class="label" for="password">كلمة السر</label>
                <input id="password" type="password" name="password" class="input" placeholder="8 حروف على الأقل" dir="ltr" required>
            </div>
            <div>
                <label class="label" for="password_confirmation">تأكيد كلمة السر</label>
                <input id="password_confirmation" type="password" name="password_confirmation" class="input" placeholder="نفس الكلمة" dir="ltr" required>
            </div>
        </div>
        @error('password') <p class="err"><x-icon name="warning" class="h-4 w-4" /> {{ $message }}</p> @enderror
        <p class="flex items-center gap-1.5 text-xs font-semibold text-slate-400"><x-icon name="shield" class="h-4 w-4" /> كلمة السر بتتخزن مشفّرة (تجزئة آمنة) ومحدش يقدر يشوفها — حتى إدارة العيادة.</p>
        <div>
            <label class="flex cursor-pointer items-start gap-2.5 text-sm font-bold text-slate-600 dark:text-slate-300">
                <input type="checkbox" name="privacy" value="1" class="mt-0.5 h-4 w-4 rounded border-slate-300 text-brand-600" @checked(old('privacy'))>
                <span>أوافق على <a href="{{ route('privacy') }}" target="_blank" class="text-brand-600 underline">سياسة الخصوصية والشروط</a></span>
            </label>
            @error('privacy')<p class="err mt-1">{{ $message }}</p>@enderror
        </div>

        <button class="btn btn-primary w-full py-3"><x-icon name="user-plus" class="h-5 w-5" /> إنشاء الحساب</button>
    </form>

    <p class="mt-6 text-center text-sm text-slate-500">عندك حساب؟ <a href="{{ route('login') }}" class="font-extrabold text-brand-600 hover:text-brand-700">سجّل دخولك</a></p>
@endsection

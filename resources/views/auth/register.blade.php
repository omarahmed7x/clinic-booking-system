@extends('layouts.auth')
@section('title', 'إنشاء حساب')
@section('heading', 'إنشاء حساب جديد')
@section('sub', 'حساب واحد تحجز بيه وتتابع كل حجوزاتك')
@section('content')
<form method="POST" action="{{ route('register') }}" class="space-y-4">
    @csrf
    <div>
        <label class="label" for="name">الاسم بالكامل</label>
        <input id="name" name="name" autocomplete="name" class="input" value="{{ old('name') }}" required autofocus>
        @error('name') <p class="err">{{ $message }}</p> @enderror
    </div>
    <div>
        <label class="label" for="email">الإيميل</label>
        <input id="email" name="email" type="email" dir="ltr" autocomplete="email" class="input text-end" value="{{ old('email') }}" required>
        @error('email') <p class="err">{{ $message }}</p> @enderror
    </div>
    <div>
        <label class="label" for="phone">رقم الموبايل</label>
        <input id="phone" name="phone" dir="ltr" inputmode="tel" autocomplete="tel" placeholder="01012345678" class="input text-end" value="{{ old('phone') }}" required>
        @error('phone') <p class="err">{{ $message }}</p> @enderror
    </div>
    <div>
        <label class="label" for="password">كلمة السر</label>
        <input id="password" name="password" type="password" dir="ltr" autocomplete="new-password" class="input text-end" required>
        <p class="mt-1 text-xs text-slate-500">8 حروف على الأقل، فيها حروف وأرقام.</p>
        @error('password') <p class="err">{{ $message }}</p> @enderror
    </div>
    <div>
        <label class="label" for="password_confirmation">تأكيد كلمة السر</label>
        <input id="password_confirmation" name="password_confirmation" type="password" dir="ltr" autocomplete="new-password" class="input text-end" required>
    </div>
    <button class="btn btn-primary w-full">إنشاء الحساب</button>
</form>
@endsection
@section('below')
<p class="mt-5 text-center text-sm text-white/90">عندك حساب؟ <a href="{{ route('login') }}" class="font-extrabold underline">سجّل دخولك</a></p>
@endsection

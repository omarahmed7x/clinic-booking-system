@extends('layouts.auth')
@section('title', 'دخول الإدارة')
@section('heading', 'دخول لوحة التحكم')
@section('sub', 'للسكرتير وصاحب العيادة')
@section('content')
<form method="POST" action="{{ route('admin.login') }}" class="space-y-4">
    @csrf
    <div>
        <label class="label" for="email">الإيميل</label>
        <input id="email" name="email" type="email" dir="ltr" autocomplete="username" class="input text-end" value="{{ old('email') }}" required autofocus>
        @error('email') <p class="err">{{ $message }}</p> @enderror
    </div>
    <div>
        <label class="label" for="password">كلمة السر</label>
        <input id="password" name="password" type="password" dir="ltr" autocomplete="current-password" class="input text-end" required>
    </div>
    <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="remember" class="accent-brand-600"> افتكرني</label>
    <button class="btn btn-primary w-full">دخول</button>
    <p class="text-center text-xs text-slate-400">لو انت مريض ادخل من <a class="font-bold text-brand-700" href="{{ route('login') }}">هنا</a></p>
</form>
@endsection

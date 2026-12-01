@extends('layouts.auth')
@section('title', 'نسيت كلمة السر')
@section('heading', 'نسيت كلمة السر؟')
@section('sub', 'اكتب إيميلك وهنبعتلك رابط تغيير كلمة السر')
@section('content')
<form method="POST" action="{{ route('password.email') }}" class="space-y-4">
    @csrf
    <div>
        <label class="label" for="email">الإيميل</label>
        <input id="email" name="email" type="email" dir="ltr" class="input text-end" value="{{ old('email') }}" required autofocus>
        @error('email') <p class="err">{{ $message }}</p> @enderror
    </div>
    <button class="btn btn-primary w-full">ابعتلي الرابط</button>
</form>
@endsection
@section('below')
<p class="mt-5 text-center text-sm text-white/90"><a href="{{ route('login') }}" class="font-extrabold underline">الرجوع لتسجيل الدخول</a></p>
@endsection

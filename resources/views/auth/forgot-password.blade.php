@extends('layouts.auth')
@section('inline_errors', true)
@section('title', 'نسيت كلمة السر')

@section('form')
    <h1 class="text-2xl font-black text-slate-900">نسيت كلمة السر؟</h1>
    <p class="mt-1 text-sm leading-7 text-slate-500">اكتب إيميلك وهنبعتلك رابط تغيير كلمة السر (صالح لمدة ساعة).</p>

    <form method="POST" action="{{ route('password.email') }}" class="mt-7 space-y-4">
        @csrf
        <div>
            <label class="label" for="email">الإيميل</label>
            <div class="relative">
                <span class="pointer-events-none absolute inset-y-0 start-0 grid w-11 place-items-center text-slate-400"><x-icon name="mail" class="h-5 w-5" /></span>
                <input id="email" type="email" name="email" value="{{ old('email') }}" class="input ps-11" placeholder="example@mail.com" dir="ltr" required autofocus>
            </div>
            @error('email') <p class="err"><x-icon name="warning" class="h-4 w-4" /> {{ $message }}</p> @enderror
        </div>
        <button class="btn btn-primary w-full py-3"><x-icon name="send" class="h-5 w-5" /> ابعتلي الرابط</button>
    </form>

    <p class="mt-6 text-center text-sm text-slate-500"><a href="{{ route('login') }}" class="inline-flex items-center gap-1.5 font-extrabold text-brand-600 hover:text-brand-700"><x-icon name="chevron-right" class="h-4 w-4" /> رجوع لتسجيل الدخول</a></p>
@endsection

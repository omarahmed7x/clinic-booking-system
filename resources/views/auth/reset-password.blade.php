@extends('layouts.auth')
@section('inline_errors', true)
@section('title', 'كلمة سر جديدة')

@section('form')
    <h1 class="text-2xl font-black text-slate-900">كلمة سر جديدة</h1>
    <p class="mt-1 text-sm text-slate-500">اختار كلمة سر قوية (8 حروف على الأقل، فيها حروف وأرقام)</p>

    <form method="POST" action="{{ route('password.update') }}" class="mt-7 space-y-4">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        <div>
            <label class="label" for="email">الإيميل</label>
            <input id="email" type="email" name="email" value="{{ old('email', $email) }}" class="input" dir="ltr" required>
            @error('email') <p class="err"><x-icon name="warning" class="h-4 w-4" /> {{ $message }}</p> @enderror
        </div>
        <div>
            <label class="label" for="password">كلمة السر الجديدة</label>
            <input id="password" type="password" name="password" class="input" dir="ltr" required>
        </div>
        <div>
            <label class="label" for="password_confirmation">تأكيد كلمة السر</label>
            <input id="password_confirmation" type="password" name="password_confirmation" class="input" dir="ltr" required>
        </div>
        @error('password') <p class="err"><x-icon name="warning" class="h-4 w-4" /> {{ $message }}</p> @enderror
        <button class="btn btn-primary w-full py-3"><x-icon name="key" class="h-5 w-5" /> حفظ كلمة السر</button>
    </form>
@endsection

@extends('layouts.auth')
@section('title', 'كلمة سر جديدة')
@section('heading', 'اختار كلمة سر جديدة')
@section('content')
<form method="POST" action="{{ route('password.update') }}" class="space-y-4">
    @csrf
    <input type="hidden" name="token" value="{{ $token }}">
    <div>
        <label class="label" for="email">الإيميل</label>
        <input id="email" name="email" type="email" dir="ltr" class="input text-end" value="{{ old('email', $email) }}" required>
        @error('email') <p class="err">{{ $message }}</p> @enderror
    </div>
    <div>
        <label class="label" for="password">كلمة السر الجديدة</label>
        <input id="password" name="password" type="password" dir="ltr" autocomplete="new-password" class="input text-end" required autofocus>
        <p class="mt-1 text-xs text-slate-500">8 حروف على الأقل، فيها حروف وأرقام.</p>
        @error('password') <p class="err">{{ $message }}</p> @enderror
    </div>
    <div>
        <label class="label" for="password_confirmation">تأكيد كلمة السر</label>
        <input id="password_confirmation" name="password_confirmation" type="password" dir="ltr" autocomplete="new-password" class="input text-end" required>
    </div>
    <button class="btn btn-primary w-full">حفظ كلمة السر</button>
</form>
@endsection

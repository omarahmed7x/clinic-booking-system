@extends('layouts.account')
@section('title', 'بياناتي - '.config('clinic.name'))
@section('account')
<h1 class="text-2xl font-extrabold">بياناتي</h1>
<div class="mt-5 grid gap-6 md:grid-cols-2">
    <form method="POST" action="{{ route('account.profile.update') }}" class="card space-y-4">
        @csrf @method('PATCH')
        <h2 class="font-extrabold">البيانات الشخصية</h2>
        <div>
            <label class="label" for="name">الاسم</label>
            <input id="name" name="name" class="input" value="{{ old('name', auth()->user()->name) }}" required>
            @error('name') <p class="err">{{ $message }}</p> @enderror
        </div>
        <div>
            <label class="label">الإيميل</label>
            <input class="input bg-slate-50 text-end" dir="ltr" value="{{ auth()->user()->email }}" disabled>
        </div>
        <div>
            <label class="label" for="phone">الموبايل</label>
            <input id="phone" name="phone" dir="ltr" class="input text-end" value="{{ old('phone', auth()->user()->phone) }}" required>
            @error('phone') <p class="err">{{ $message }}</p> @enderror
        </div>
        <button class="btn btn-primary">حفظ</button>
    </form>

    <form method="POST" action="{{ route('account.password.update') }}" class="card space-y-4">
        @csrf @method('PUT')
        <h2 class="font-extrabold">تغيير كلمة السر</h2>
        <div>
            <label class="label" for="current_password">الحالية</label>
            <input id="current_password" name="current_password" type="password" dir="ltr" autocomplete="current-password" class="input text-end" required>
            @error('current_password') <p class="err">{{ $message }}</p> @enderror
        </div>
        <div>
            <label class="label" for="password">الجديدة</label>
            <input id="password" name="password" type="password" dir="ltr" autocomplete="new-password" class="input text-end" required>
            @error('password') <p class="err">{{ $message }}</p> @enderror
        </div>
        <div>
            <label class="label" for="password_confirmation">تأكيد الجديدة</label>
            <input id="password_confirmation" name="password_confirmation" type="password" dir="ltr" autocomplete="new-password" class="input text-end" required>
        </div>
        <button class="btn btn-primary">تغيير</button>
    </form>
</div>
@endsection

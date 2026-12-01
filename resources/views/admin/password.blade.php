@extends('layouts.admin')
@section('title', 'كلمة السر')
@section('content')
<h1 class="text-2xl font-extrabold">تغيير كلمة السر</h1>
<form method="POST" action="{{ route('admin.password.update') }}" class="card mt-6 max-w-md space-y-4">
    @csrf @method('PUT')
    <div>
        <label class="label" for="current_password">الحالية</label>
        <input id="current_password" name="current_password" type="password" dir="ltr" class="input text-end" required>
        @error('current_password') <p class="err">{{ $message }}</p> @enderror
    </div>
    <div>
        <label class="label" for="password">الجديدة</label>
        <input id="password" name="password" type="password" dir="ltr" class="input text-end" required>
        <p class="mt-1 text-xs text-slate-500">8 حروف على الأقل، فيها حروف وأرقام.</p>
        @error('password') <p class="err">{{ $message }}</p> @enderror
    </div>
    <div>
        <label class="label" for="password_confirmation">تأكيد الجديدة</label>
        <input id="password_confirmation" name="password_confirmation" type="password" dir="ltr" class="input text-end" required>
    </div>
    <button class="btn btn-primary">حفظ</button>
</form>
@endsection

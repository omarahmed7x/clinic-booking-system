@extends('layouts.admin')
@section('title', 'تغيير كلمة السر')
@section('content')
<form method="POST" action="{{ route('admin.password.update') }}" class="card max-w-md space-y-4">
    @csrf @method('PUT')
    <div>
        <label class="label" for="current_password">كلمة السر الحالية</label>
        <input id="current_password" name="current_password" type="password" dir="ltr" autocomplete="current-password" class="input" required>
        @error('current_password') <p class="err">{{ $message }}</p> @enderror
    </div>
    <div>
        <label class="label" for="password">كلمة السر الجديدة</label>
        <input id="password" name="password" type="password" dir="ltr" autocomplete="new-password" class="input" required>
        <p class="mt-1 text-xs text-slate-500">8 حروف على الأقل، فيها حروف وأرقام.</p>
        @error('password') <p class="err">{{ $message }}</p> @enderror
    </div>
    <div>
        <label class="label" for="password_confirmation">تأكيد كلمة السر الجديدة</label>
        <input id="password_confirmation" name="password_confirmation" type="password" dir="ltr" autocomplete="new-password" class="input" required>
    </div>
    <button class="btn btn-primary"><x-icon name="check" class="h-5 w-5" /> حفظ</button>
</form>
@endsection

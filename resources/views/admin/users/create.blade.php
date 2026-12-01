@extends('layouts.admin')
@section('title', 'سكرتير جديد')
@section('content')
<h1 class="text-2xl font-extrabold">إضافة سكرتير</h1>
<p class="mt-1 text-sm text-slate-500">السكرتير بيشوف الحجوزات ويأكدها ويلغيها بس. مبيشوفش الحسابات ولا بيعدّل الأطباء والخدمات.</p>
<form method="POST" action="{{ route('admin.users.store') }}" class="card mt-6 max-w-lg space-y-4">
    @csrf
    @foreach ([['name', 'الاسم', 'text', ''], ['email', 'الإيميل', 'email', 'ltr'], ['phone', 'الموبايل (اختياري)', 'text', 'ltr'], ['password', 'كلمة السر', 'password', 'ltr'], ['password_confirmation', 'تأكيد كلمة السر', 'password', 'ltr']] as [$f, $l, $t, $d])
        <div>
            <label class="label" for="{{ $f }}">{{ $l }}</label>
            <input id="{{ $f }}" name="{{ $f }}" type="{{ $t }}" @if($d) dir="ltr" @endif class="input {{ $d ? 'text-end' : '' }}" value="{{ $t === 'password' ? '' : old($f) }}" @required($f !== 'phone')>
            @error($f) <p class="err">{{ $message }}</p> @enderror
        </div>
    @endforeach
    <button class="btn btn-primary">إضافة</button>
</form>
@endsection

@extends('layouts.account')
@section('title', 'بياناتي - '.config('clinic.name'))
@section('page_title', 'بياناتي')
@section('page_subtitle', 'عدّل بياناتك الشخصية وكلمة السر')
@section('inline_errors', true)

@section('page')
    <div class="grid gap-6 lg:grid-cols-2">
        <div class="card h-fit">
            <h2 class="mb-5 flex items-center gap-2 font-extrabold text-slate-900"><x-icon name="user" class="h-5 w-5 text-brand-600" /> البيانات الشخصية</h2>
            <form method="POST" action="{{ route('account.profile.update') }}" class="space-y-4">
                @csrf @method('PATCH')
                <div>
                    <label class="label" for="name">الاسم بالكامل</label>
                    <input id="name" name="name" value="{{ old('name', auth('web')->user()->name) }}" class="input" required>
                    @error('name') <p class="err"><x-icon name="warning" class="h-4 w-4" /> {{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="label" for="phone">رقم الموبايل</label>
                    <input id="phone" name="phone" value="{{ old('phone', auth('web')->user()->phone) }}" class="input text-end" dir="ltr" inputmode="tel" required>
                    @error('phone') <p class="err"><x-icon name="warning" class="h-4 w-4" /> {{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="label">الإيميل</label>
                    <input value="{{ auth('web')->user()->email }}" class="input bg-slate-50 text-slate-400" dir="ltr" disabled>
                    <p class="mt-1 text-xs font-semibold text-slate-400">الإيميل مبيغيرش — هو بيانات دخولك.</p>
                </div>
                <button class="btn btn-primary w-full"><x-icon name="check" class="h-4.5 w-4.5" /> حفظ البيانات</button>
            </form>
        </div>

        <div class="card h-fit">
            <h2 class="mb-5 flex items-center gap-2 font-extrabold text-slate-900"><x-icon name="key" class="h-5 w-5 text-brand-600" /> تغيير كلمة السر</h2>
            <form method="POST" action="{{ route('account.password.update') }}" class="space-y-4">
                @csrf @method('PUT')
                <div>
                    <label class="label" for="current_password">كلمة السر الحالية</label>
                    <input id="current_password" type="password" name="current_password" class="input" dir="ltr" required>
                    @error('current_password') <p class="err"><x-icon name="warning" class="h-4 w-4" /> {{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="label" for="password">كلمة السر الجديدة</label>
                    <input id="password" type="password" name="password" class="input" dir="ltr" required>
                    @error('password') <p class="err"><x-icon name="warning" class="h-4 w-4" /> {{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="label" for="password_confirmation">تأكيد كلمة السر</label>
                    <input id="password_confirmation" type="password" name="password_confirmation" class="input" dir="ltr" required>
                </div>
                <button class="btn btn-secondary w-full"><x-icon name="lock" class="h-4.5 w-4.5" /> تغيير كلمة السر</button>
            </form>
        </div>
    </div>
@endsection

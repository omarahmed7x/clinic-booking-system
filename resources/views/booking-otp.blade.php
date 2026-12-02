@extends('layouts.app')
@section('inline_errors', true)
@section('noindex', '1')
@section('title', 'تأكيد رقم الموبايل - '.config('clinic.name'))

@section('content')
<meta name="robots" content="noindex">
<div class="mx-auto max-w-md px-4 py-14">
    <div class="text-center">
        <span class="mx-auto grid h-16 w-16 place-items-center rounded-3xl bg-brand-50 text-brand-600 ring-1 ring-brand-100"><x-icon name="shield" class="h-7 w-7" /></span>
        <h1 class="mt-4 text-2xl font-black text-slate-900">تأكيد رقم الموبايل</h1>
        <p class="mt-1.5 text-sm text-slate-500">بعّتنا لك كود من 6 أرقام على موبايلك. اكتبه هنا عشان يتم الحجز. الكود صالح {{ \App\Support\Otp::TTL_MINUTES }} دقائق.</p>
    </div>

    @if (session('ok'))<p class="mt-5 rounded-xl bg-emerald-50 p-3 text-sm font-bold text-emerald-700 ring-1 ring-emerald-200">{{ session('ok') }}</p>@endif

    <form method="POST" action="{{ route('booking.otp.verify') }}" class="card mt-6 space-y-4">
        @csrf
        <div>
            <label class="label" for="code">كود التأكيد</label>
            <input id="code" name="code" dir="ltr" inputmode="numeric" maxlength="6" class="input text-center font-mono text-xl tracking-[0.5em]" placeholder="••••••" autocomplete="one-time-code" autofocus>
            @error('code')<p class="err">{{ $message }}</p>@enderror
        </div>
        <button class="btn btn-primary w-full"><x-icon name="check" class="h-4.5 w-4.5" /> تأكيد وإتمام الحجز</button>
    </form>

    <form method="POST" action="{{ route('booking.otp.resend') }}" class="mt-3 text-center">
        @csrf
        <button class="text-sm font-bold text-brand-600 hover:underline">موصلكش الكود؟ ابعت كود جديد</button>
    </form>
    <p class="mt-4 text-center text-xs text-slate-400"><a href="{{ route('booking.create') }}" class="hover:underline">رجوع لنموذج الحجز</a> — المحاولات محدودة حمايةً لحجزك.</p>
</div>
@endsection

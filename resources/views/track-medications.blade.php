@extends('layouts.app')
@section('inline_errors', true)
@section('noindex', '1')
@section('title', 'تتبع علاجك - '.config('clinic.name'))

@section('content')
<meta name="robots" content="noindex">
<div class="mx-auto max-w-2xl px-4 py-14">
    <div class="text-center">
        <span class="mx-auto grid h-16 w-16 place-items-center rounded-3xl bg-emerald-50 text-emerald-600 ring-1 ring-emerald-100"><x-icon name="pill" class="h-7 w-7" /></span>
        <h1 class="mt-4 text-2xl font-black text-slate-900">تتبع علاجك</h1>
        <p class="mt-1.5 text-sm text-slate-500">اكتب <b>كود الحجز</b> و<b>رقم الموبايل</b> اللي اتحجز بيه — الاتنين مع بعض، عشان حماية بياناتك الطبية.</p>
    </div>

    <form method="POST" action="{{ route('booking.track.meds.lookup') }}" class="card mt-7 space-y-4">
        @csrf
        @error('track')<p class="rounded-xl bg-rose-50 p-3 text-sm font-bold text-rose-700 ring-1 ring-rose-200">{{ $message }}</p>@enderror
        <div>
            <label class="label" for="code">كود الحجز</label>
            <input id="code" name="code" value="{{ old('code', $prefillCode ?? '') }}" dir="ltr" class="input text-center font-mono tracking-widest" placeholder="ABC123" autocomplete="off">
            @error('code')<p class="err">{{ $message }}</p>@enderror
        </div>
        <div>
            <label class="label" for="phone">رقم الموبايل اللي اتحجز بيه</label>
            <input id="phone" name="phone" value="{{ old('phone') }}" dir="ltr" class="input text-center" placeholder="01012345678" autocomplete="off">
            @error('phone')<p class="err">{{ $message }}</p>@enderror
        </div>
        <button class="btn btn-primary w-full"><x-icon name="search" class="h-4.5 w-4.5" /> عرض الروشتة</button>
        <p class="text-center text-xs text-slate-400">لحمايتك: المحاولات محدودة، والصفحة دي مش بتتخزن في المتصفح.</p>
    </form>

    @isset ($a)
        @if ($p)
            @include('partials.prescription-card', ['p' => $p, 'a' => $a])
        @else
            <div class="card mt-7 text-center">
                <p class="py-4 text-sm font-bold text-slate-600">لسه الدكتور ماكتبش روشتة لحجزك.</p>
                <p class="pb-2 text-xs text-slate-400">أول ما الدكتور ينشر الروشتة هتظهر هنا بنفس الكود والرقم.</p>
            </div>
        @endif
    @endisset
</div>
@endsection

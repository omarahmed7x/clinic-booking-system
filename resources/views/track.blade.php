@extends('layouts.app')
@section('inline_errors', true)
@section('noindex', '1')
@section('title', 'تتبع حجزك - '.config('clinic.name'))

@section('content')
<div class="mx-auto max-w-xl px-4 py-14">
    <div class="text-center">
        <span class="mx-auto grid h-16 w-16 place-items-center rounded-3xl bg-brand-50 text-brand-600 ring-1 ring-brand-100"><x-icon name="search" class="h-7 w-7" /></span>
        <h1 class="mt-4 text-2xl font-black text-slate-900">تتبع حالة حجزك</h1>
        <p class="mt-1.5 text-sm text-slate-500">اكتب <b>كود الحجز</b> اللي ظهر لك بعد ما حجزت (مثال: ABC123).</p>
    </div>

    <form method="POST" action="{{ route('booking.track.lookup') }}" class="card mt-7 space-y-4">
        @csrf
        @error('track')<p class="rounded-xl bg-rose-50 p-3 text-sm font-bold text-rose-700 ring-1 ring-rose-200">{{ $message }}</p>@enderror
        <div>
            <label class="label" for="code">كود الحجز</label>
            <input id="code" name="code" value="{{ old('code') }}" dir="ltr" class="input text-center font-mono tracking-widest" placeholder="ABC123" autocomplete="off">
            @error('code')<p class="err">{{ $message }}</p>@enderror
        </div>
        <button class="btn btn-primary w-full"><x-icon name="search" class="h-4.5 w-4.5" /> عرض الحالة</button>
@if (\App\Support\Prescriptions::canRead())        <a href="{{ route('booking.track.meds') }}" class="btn btn-secondary w-full"><x-icon name="pill" class="h-4.5 w-4.5" /> تتبع علاجك (الروشتة)</a>@endif
        <p class="text-center text-xs text-slate-400">لحمايتك: المحاولات محدودة، والنتيجة بتعرض حالة الحجز وموعده بس.</p>
    </form>

    @isset ($results)
        <div class="mt-7 space-y-3">
            @foreach ($results as $a)
                <div class="card">
                    <div class="flex items-center justify-between border-b border-dashed border-slate-200 pb-3">
                        <span class="text-sm font-bold text-slate-500">كود الحجز</span>
                        <span class="rounded-xl bg-slate-900 px-3.5 py-1 font-mono text-base font-black tracking-widest text-white" dir="ltr">{{ $a->code }}</span>
                    </div>
                    <dl class="mt-3.5 space-y-3 text-sm">
                        <div class="flex items-center justify-between">
                            <dt class="flex items-center gap-2 font-semibold text-slate-500"><x-icon name="stethoscope" class="h-4.5 w-4.5 text-brand-500" /> الدكتور</dt>
                            <dd class="font-extrabold text-slate-900">{{ $a->doctor->name }}</dd>
                        </div>
                        @if ($a->service)
                            <div class="flex items-center justify-between">
                                <dt class="flex items-center gap-2 font-semibold text-slate-500"><x-icon name="sparkles" class="h-4.5 w-4.5 text-brand-500" /> الخدمة</dt>
                                <dd class="font-extrabold text-slate-900">{{ $a->service->name }}</dd>
                            </div>
                        @endif
                        <div class="flex items-center justify-between">
                            <dt class="flex items-center gap-2 font-semibold text-slate-500"><x-icon name="calendar" class="h-4.5 w-4.5 text-brand-500" /> اليوم</dt>
                            <dd class="font-extrabold text-slate-900">{{ $a->date_label }}</dd>
                        </div>
                        <div class="flex items-center justify-between">
                            <dt class="flex items-center gap-2 font-semibold text-slate-500"><x-icon name="clock" class="h-4.5 w-4.5 text-brand-500" /> الساعة</dt>
                            <dd class="font-extrabold text-slate-900">{{ $a->time_label }}</dd>
                        </div>
                        <div class="flex items-center justify-between border-t border-slate-100 pt-3">
                            <dt class="font-semibold text-slate-500">الحالة</dt>
                            <dd>@include('partials.status-badge', ['status' => $a->status, 'label' => $a->status_label])</dd>
                        </div>
                    </dl>
                </div>
            @endforeach
            <p class="text-center text-xs font-semibold text-slate-400">لو عندك استفسار عن الحجز، كلم العيادة ومعاك الكود. الدفع كاش في العيادة عند الزيارة.</p>
        </div>
    @endisset
</div>
@endsection

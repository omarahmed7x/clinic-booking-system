@extends('layouts.app')
@section('noindex', '1')
@section('title', 'تم استلام حجزك - '.config('clinic.name'))

@section('content')
<div class="mx-auto max-w-2xl px-4 py-14">
    <div class="text-center">
        <span class="mx-auto grid h-20 w-20 place-items-center rounded-full bg-gradient-to-br from-emerald-400 to-emerald-600 text-white shadow-xl shadow-emerald-500/30">
            <x-icon name="check" class="h-10 w-10" />
        </span>
        <h1 class="mt-5 text-3xl font-black text-slate-900">تم استلام حجزك بنجاح</h1>
        <p class="mt-2 text-slate-500">حجزك دلوقتي <b class="text-amber-600">قيد الانتظار</b> — العيادة هتراجعه وتأكده في أقرب وقت.</p>
    </div>

    <div class="card mt-8">
        <div class="flex items-center justify-between border-b border-dashed border-slate-200 pb-4">
            <span class="text-sm font-bold text-slate-500">رقم الحجز</span>
            <span class="rounded-xl bg-slate-900 px-4 py-1.5 font-mono text-lg font-black tracking-widest text-white" dir="ltr">{{ $appointment->code }}</span>
        </div>
        <dl class="mt-4 space-y-3.5 text-sm">
            <div class="flex items-center justify-between">
                <dt class="flex items-center gap-2 font-semibold text-slate-500"><x-icon name="user" class="h-4.5 w-4.5 text-brand-500" /> المريض</dt>
                <dd class="font-extrabold text-slate-900">{{ $appointment->patient_name }}</dd>
            </div>
            <div class="flex items-center justify-between">
                <dt class="flex items-center gap-2 font-semibold text-slate-500"><x-icon name="stethoscope" class="h-4.5 w-4.5 text-brand-500" /> الدكتور</dt>
                <dd class="font-extrabold text-slate-900">{{ $appointment->doctor->name }}</dd>
            </div>
            @if ($appointment->service)
                <div class="flex items-center justify-between">
                    <dt class="flex items-center gap-2 font-semibold text-slate-500"><x-icon name="sparkles" class="h-4.5 w-4.5 text-brand-500" /> الخدمة</dt>
                    <dd class="font-extrabold text-slate-900">{{ $appointment->service->name }}</dd>
                </div>
            @endif
            <div class="flex items-center justify-between">
                <dt class="flex items-center gap-2 font-semibold text-slate-500"><x-icon name="calendar" class="h-4.5 w-4.5 text-brand-500" /> اليوم</dt>
                <dd class="font-extrabold text-slate-900">{{ $appointment->date_label }}</dd>
            </div>
            <div class="flex items-center justify-between">
                <dt class="flex items-center gap-2 font-semibold text-slate-500"><x-icon name="clock" class="h-4.5 w-4.5 text-brand-500" /> الساعة</dt>
                <dd class="font-extrabold text-slate-900">{{ $appointment->time_label }}</dd>
            </div>
            <div class="flex items-center justify-between border-t border-slate-100 pt-3.5">
                <dt class="font-semibold text-slate-500">الحالة</dt>
                <dd>@include('partials.status-badge', ['status' => $appointment->status, 'label' => $appointment->status_label])</dd>
            </div>
        </dl>

        <p class="mt-5 flex items-center gap-2 rounded-xl border border-slate-200 p-4 text-start text-sm font-bold text-slate-600"><x-icon name="wallet" class="h-4.5 w-4.5 text-emerald-600" /> الدفع كاش في العيادة عند الزيارة.</p>

        @php
            $calStart = $appointment->startsAt();
            $calUrl = 'https://calendar.google.com/calendar/render?'.http_build_query([
                'action' => 'TEMPLATE',
                'text' => 'ميعاد كشف - '.config('clinic.name'),
                'dates' => $calStart->format('Ymd\THis').'/'.$calStart->copy()->addMinutes(30)->format('Ymd\THis'),
                'ctz' => config('app.timezone'),
                'details' => 'كود الحجز: '.$appointment->code.' — الدكتور: '.$appointment->doctor->name,
            ]);
        @endphp
        <a href="{{ $calUrl }}" target="_blank" rel="noopener noreferrer" class="btn btn-secondary mt-3 w-full"><x-icon name="calendar-check" class="h-5 w-5" /> أضف الميعاد لتقويمك</a>

        <a href="{{ $whatsappUrl }}" target="_blank" rel="noopener" class="btn btn-primary mt-6 w-full">
            <x-icon name="whatsapp" class="h-5 w-5" /> تأكيد الحجز على واتساب
        </a>
        <a href="{{ route('booking.track') }}" class="btn btn-secondary mt-3 w-full"><x-icon name="search" class="h-4.5 w-4.5" /> تتبع حالة حجزك</a>
        <p class="mt-3 text-center text-xs font-semibold text-slate-400">احتفظ برقم الحجز — تقدر بيه تتابع حالة حجزك في أي وقت من صفحة تتبع الحجز.</p>
    </div>

    @if ($isGuest)
        <div class="card mt-5 flex flex-col items-start gap-3 bg-gradient-to-l from-brand-50 to-cyan-50 ring-brand-100 sm:flex-row sm:items-center">
            <span class="grid h-11 w-11 shrink-0 place-items-center rounded-2xl bg-white text-brand-600 shadow-sm"><x-icon name="user-plus" class="h-5.5 w-5.5" /></span>
            <div class="flex-1 text-sm leading-7 text-brand-900">
                <b>نصيحة:</b> تقدر تتابع حالة حجزك من صفحة <a href="{{ route('booking.track') }}" class="font-extrabold underline">تتبع الحجز</a> بكود الحجز. ولو عملت حساب مجاني هتشوف كل حجوزاتك في مكان واحد ويوصلك إشعار أول ما العيادة تأكد.
            </div>
            <a href="{{ route('register') }}" class="btn btn-primary btn-sm shrink-0">إنشاء حساب</a>
        </div>
    @else
        <div class="mt-5 text-center">
            <a href="{{ route('account.index') }}" class="btn btn-secondary"><x-icon name="user" class="h-4.5 w-4.5" /> متابعة حجوزاتي من حسابي</a>
        </div>
    @endif
</div>
@endsection

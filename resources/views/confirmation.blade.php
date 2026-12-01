@extends('layouts.app')
@section('title', 'تم الحجز - '.config('clinic.name'))

@section('content')
<div class="mx-auto max-w-xl px-4 py-14">
    <div class="card text-center">
        <div class="mx-auto grid h-20 w-20 place-items-center rounded-full bg-emerald-100 text-4xl text-emerald-600">✓</div>
        <h1 class="mt-5 text-2xl font-extrabold">تم تسجيل حجزك بنجاح</h1>
        <p class="mt-2 text-slate-500">
            @if ($appointment->status === 'cancelled') الحجز ده اتلغى.
            @elseif ($appointment->status === 'confirmed') الحجز مؤكد ✅
            @else حجزك <b>قيد الانتظار</b>. أول ما العيادة تأكده هيوصلك إشعار على حسابك وعلى الإيميل. @endif
        </p>

        <div class="mt-6 rounded-2xl bg-slate-50 p-5 text-start">
            <div class="mb-3 flex items-center justify-between">
                <span class="text-sm text-slate-500">رقم الحجز</span>
                <span dir="ltr" class="rounded-lg bg-brand-600 px-3 py-1 font-mono text-lg font-bold tracking-widest text-white">{{ $appointment->code }}</span>
            </div>
            <dl class="space-y-2.5 text-sm">
                @foreach ([
                    'المريض' => $appointment->patient_name,
                    'الدكتور' => $appointment->doctor->name.' - '.$appointment->doctor->specialty,
                    'اليوم' => $appointment->date_label,
                    'الساعة' => $appointment->time_label,
                    'الخدمة' => $appointment->service?->name ?? 'كشف عادي',
                    'الحالة' => $appointment->status_label,
                ] as $k => $v)
                    <div class="flex justify-between gap-4 border-b border-slate-200 pb-2 last:border-0"><dt class="text-slate-500">{{ $k }}</dt><dd class="font-bold">{{ $v }}</dd></div>
                @endforeach
            </dl>
        </div>

        <a href="{{ route('account.index') }}" class="btn btn-primary mt-6 w-full py-3.5 text-lg">حجوزاتي</a>
        <a href="{{ $whatsappUrl }}" target="_blank" rel="noopener" class="btn mt-3 w-full bg-[#25D366] py-2.5 text-white hover:bg-[#1ebe5b]">💬 تواصل مع العيادة على واتساب (اختياري)</a>
        <a href="{{ route('home') }}" class="mt-3 inline-block text-sm font-semibold text-slate-500 hover:text-brand-700">الرجوع للرئيسية</a>
        <p class="mt-5 text-xs text-slate-400">📍 {{ config('clinic.address') }}</p>
    </div>
</div>
@endsection

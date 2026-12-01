@extends('layouts.app')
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

        @php $gateway = \App\Services\Payments\PaymentMethods::find((string) $appointment->payment_method); @endphp
        @if ($gateway)
            <div class="mt-5 rounded-xl border border-slate-200 p-4 text-start">
                <div class="flex items-center gap-2 text-sm font-extrabold text-slate-900"><x-icon name="wallet" class="h-4.5 w-4.5 text-emerald-600" /> طريقة الدفع: {{ $gateway->label() }}</div>
                @if ($gateway->instructions())
                    <p class="mt-1.5 whitespace-pre-line text-sm leading-7 text-slate-600">{{ $gateway->instructions() }}</p>
                @endif
                @if ($appointment->payment_reference)
                    <p class="mt-1 text-xs text-slate-500">رقم المرجع المسجل: <b dir="ltr">{{ $appointment->payment_reference }}</b></p>
                @endif
                @if ($appointment->payment_receipt_path)
                    <p class="mt-1 flex items-center gap-1.5 text-xs font-bold text-emerald-700"><x-icon name="check-circle" class="h-4 w-4" /> إيصال التحويل اتبعت للعيادة.</p>
                @elseif ($gateway->acceptsProof() && ! in_array($appointment->status, ['cancelled', 'rejected'], true))
                    @php
                        $proofAction = $isGuest
                            ? \Illuminate\Support\Facades\URL::temporarySignedRoute('booking.proof', now()->addHours(48), ['code' => $appointment->code])
                            : route('booking.proof', $appointment->code);
                    @endphp
                    <form method="POST" action="{{ $proofAction }}" enctype="multipart/form-data" class="mt-3 space-y-2">
                        @csrf
                        <input name="payment_reference" dir="ltr" class="input !py-2 text-sm" placeholder="رقم مرجع التحويل (اختياري)" value="{{ old('payment_reference') }}">
                        <div class="flex items-center gap-2">
                            <input type="file" name="receipt" accept="image/png,image/jpeg,image/webp,application/pdf" class="flex-1 text-xs">
                            <button class="btn btn-outline btn-sm shrink-0"><x-icon name="send" class="h-4 w-4" /> إرسال الإثبات</button>
                        </div>
                        @error('payment_reference')<p class="err">{{ $message }}</p>@enderror
                        @error('receipt')<p class="err">{{ $message }}</p>@enderror
                    </form>
                @endif
            </div>
        @endif

        <a href="{{ $whatsappUrl }}" target="_blank" rel="noopener" class="btn btn-success mt-6 w-full">
            <x-icon name="whatsapp" class="h-5 w-5" /> تأكيد الحجز على واتساب
        </a>
        <p class="mt-3 text-center text-xs font-semibold text-slate-400">احتفظ برقم الحجز — هتحتاجه لو استفسرت عن ميعادك.</p>
    </div>

    @if ($isGuest)
        <div class="card mt-5 flex flex-col items-start gap-3 bg-gradient-to-l from-brand-50 to-cyan-50 ring-brand-100 sm:flex-row sm:items-center">
            <span class="grid h-11 w-11 shrink-0 place-items-center rounded-2xl bg-white text-brand-600 shadow-sm"><x-icon name="user-plus" class="h-5.5 w-5.5" /></span>
            <div class="flex-1 text-sm leading-7 text-brand-900">
                <b>نصيحة:</b> لو عملت حساب مجاني هتقدر تتابع حالة حجزك لحظة بلحظة، وتشوف تاريخ كشوفاتك، ويوصلك إشعار أول ما العيادة تأكد.
            </div>
            <a href="{{ route('register') }}" class="btn btn-primary btn-sm shrink-0">إنشاء حساب</a>
        </div>
    @else
        <div class="mt-5 text-center">
            <a href="{{ route('account.index') }}" class="btn btn-outline"><x-icon name="user" class="h-4.5 w-4.5" /> متابعة حجوزاتي من حسابي</a>
        </div>
    @endif
</div>
@endsection

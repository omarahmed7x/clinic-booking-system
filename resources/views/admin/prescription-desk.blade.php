@extends('layouts.admin')
@section('title', 'الروشتة (استقبال) '.$a->code)

@section('content')
<div class="mx-auto max-w-2xl space-y-4">
    <a href="{{ route('admin.appointments.show', $a) }}" class="btn btn-secondary btn-sm"><x-icon name="arrow-left" class="h-4 w-4" /> رجوع للحجز</a>

    <div class="card space-y-2">
        <div class="text-xs text-slate-400">حجز {{ $a->code }} · {{ $a->doctor->name }}</div>
        <h1 class="text-lg font-extrabold">حالة الروشتة</h1>
        @if ($published)
            <p class="rounded-xl bg-emerald-50 p-3 text-sm font-bold text-emerald-800">منشورة · نسخة {{ $published['version'] }} · {{ $published['at']?->format('Y/m/d') }}</p>
        @elseif ($inPrep)
            <p class="rounded-xl bg-amber-50 p-3 text-sm font-bold text-amber-800">قيد الإعداد عند الدكتور.</p>
        @else
            <p class="rounded-xl bg-slate-50 p-3 text-sm font-bold text-slate-600 dark:bg-navy-800 dark:text-slate-300">لا توجد روشتة منشورة.</p>
        @endif
        <p class="text-xs text-slate-500">الاستقبال بيشوف الحالة بس. محتوى الروشتة مش متاح لك.</p>
    </div>

    @if (session('wa_url'))
        <div class="card space-y-2 ring-2 ring-emerald-300">
            <p class="text-sm font-bold">جاهز. الرسالة مش بتتبعت تلقائيًا، لازم تدوس «إرسال» في واتساب بإيدك.</p>
            <a class="btn btn-primary" target="_blank" rel="noopener noreferrer" href="{{ session('wa_url') }}"><x-icon name="whatsapp" class="h-5 w-5" /> افتح واتساب بالرسالة</a>
        </div>
    @endif
    @error('deliver')<p class="err">{{ $message }}</p>@enderror
    @error('request')<p class="err">{{ $message }}</p>@enderror

    @if ($published)
        <form method="POST" action="{{ route('admin.appointments.rx-desk.deliver', $a) }}" class="card space-y-3" autocomplete="off">
            @csrf
            <h2 class="text-base font-extrabold">إرسال تعليمات الاستلام</h2>
            <p class="text-xs leading-5 text-slate-500">اسأل المتصل واكتب اللي قاله. لازم كود الحجز + (الاسم الكامل أو آخر 4 أرقام من الموبايل المسجل). الرسالة بتروح للرقم المسجل في الحجز بس. ماتقولش كود الحجز للمتصل ولا أي معلومة طبية.</p>
            <div><label class="label" for="d_code">كود الحجز (إجباري)</label><input id="d_code" name="code" class="input font-mono" dir="ltr" required value="{{ old('code') }}"></div>
            <div><label class="label" for="d_name">الاسم الكامل</label><input id="d_name" name="name" class="input" value="{{ old('name') }}"></div>
            <div><label class="label" for="d_p4">آخر 4 أرقام من الموبايل</label><input id="d_p4" name="phone4" class="input" dir="ltr" inputmode="numeric" maxlength="4" value="{{ old('phone4') }}"></div>
            <p class="text-[11px] text-slate-400">اتبعت النهارده لحجز ده: {{ $deliveries }} من 3.</p>
            <button class="btn btn-primary" @disabled(! $canDeliver)><x-icon name="whatsapp" class="h-5 w-5" /> تأكيد التحقق وتجهيز الرسالة</button>
        </form>
    @else
        <div class="card space-y-3">
            <button class="btn btn-primary" disabled>إرسال تعليمات الاستلام (مفيش روشتة منشورة)</button>
            @if ($pendingRequest)
                <p class="text-sm font-bold text-amber-800">في طلب مفتوح للدكتور من {{ $pendingRequest->created_at?->format('Y/m/d') }}.</p>
                <form method="POST" action="{{ route('admin.rx-requests.cancel', $pendingRequest) }}">@csrf<button class="btn btn-secondary btn-sm">إلغاء الطلب</button></form>
            @else
                <form method="POST" action="{{ route('admin.appointments.rx-desk.request', $a) }}" class="space-y-3">
                    @csrf
                    <h2 class="text-base font-extrabold">طلب الروشتة من الدكتور</h2>
                    <p class="rounded-xl bg-rose-50 p-3 text-xs font-bold text-rose-800">ممنوع تكتب أي معلومة طبية (أدوية، أعراض، تشخيص) في الملاحظة.</p>
                    <div><label class="label" for="r_reason">السبب</label>
                        <select id="r_reason" name="reason_code" class="input">@foreach (\App\Models\PrescriptionRequest::REASONS as $k => $v)<option value="{{ $k }}">{{ $v }}</option>@endforeach</select></div>
                    <div><label class="label" for="r_note">ملاحظة (اختياري، 200 حرف)</label><input id="r_note" name="note" class="input" maxlength="200"></div>
                    <button class="btn btn-primary" @disabled(! $canRequest)>إرسال الطلب</button>
                </form>
            @endif
        </div>
    @endif

    @if ($recent->isNotEmpty())
        <div class="card"><h2 class="mb-2 text-sm font-extrabold">آخر الطلبات</h2>
            <ul class="space-y-1 text-sm">@foreach ($recent as $r)<li class="flex justify-between"><span>{{ $r->created_at?->format('Y/m/d') }}</span><span class="font-bold">{{ ['pending' => 'مفتوح', 'fulfilled' => 'اتنفّذ', 'declined' => 'اعتذر الدكتور: '.(\App\Models\PrescriptionRequest::DECLINES[$r->decline_code] ?? ''), 'cancelled' => 'اتلغى', 'expired' => 'انتهى'][$r->status] }}</span></li>@endforeach</ul></div>
    @endif
</div>
@endsection

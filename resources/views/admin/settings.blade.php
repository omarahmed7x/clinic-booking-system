@extends('layouts.admin')
@section('title', 'إعدادات العيادة')

@section('content')
<form method="POST" action="{{ route('admin.settings.update') }}" class="max-w-3xl space-y-4">
    @csrf @method('PUT')

    <div class="card space-y-4">
        <h2 class="flex items-center gap-2 text-base font-extrabold text-slate-900"><x-icon name="building" class="h-5 w-5 text-brand-600" /> بيانات العيادة (بتظهر في الموقع)</h2>
        <div class="grid gap-4 sm:grid-cols-2">
            <div><label class="label">اسم العيادة</label><input name="clinic_name" class="input" value="{{ old('clinic_name', $s('clinic_name')) }}">@error('clinic_name')<p class="err">{{ $message }}</p>@enderror</div>
            <div><label class="label">العملة</label><input name="currency" class="input" value="{{ old('currency', $s('currency', 'جنيه')) }}" required>@error('currency')<p class="err">{{ $message }}</p>@enderror</div>

    <div>
        <label class="label" for="reminder_template">قالب رسالة التذكير على واتساب</label>
        <textarea id="reminder_template" name="reminder_template" rows="2" class="input" placeholder="أهلًا {اسم}، تفكير بميعادك يوم {يوم} الساعة {ساعة} مع {دكتور}. كود الحجز: {كود}">{{ old('reminder_template', \App\Models\Setting::get('reminder_template')) }}</textarea>
        <p class="mt-1 text-xs text-slate-500">البدائل المتاحة: {اسم} {دكتور} {يوم} {ساعة} {كود} — بيستخدموا تلقائيًا في زرار "تذكير" في الحجوزات. لو فاضي بتستخدم الرسالة الافتراضية.</p>
        @error('reminder_template')<p class="err">{{ $message }}</p>@enderror
    </div>

        </div>
        <div><label class="label">جملة تعريفية قصيرة</label><input name="clinic_tagline" class="input" value="{{ old('clinic_tagline', $s('clinic_tagline')) }}">@error('clinic_tagline')<p class="err">{{ $message }}</p>@enderror</div>
        <div class="grid gap-4 sm:grid-cols-2">
            <div><label class="label">تليفون العيادة</label><input name="clinic_phone" class="input" dir="ltr" value="{{ old('clinic_phone', $s('clinic_phone')) }}">@error('clinic_phone')<p class="err">{{ $message }}</p>@enderror</div>
            <div><label class="label">رقم واتساب (بكود الدولة بدون +)</label><input name="clinic_whatsapp" class="input" dir="ltr" placeholder="2010xxxxxxxx" value="{{ old('clinic_whatsapp', $s('clinic_whatsapp')) }}">@error('clinic_whatsapp')<p class="err">{{ $message }}</p>@enderror</div>
        </div>
        <div><label class="label">العنوان</label><input name="clinic_address" class="input" value="{{ old('clinic_address', $s('clinic_address')) }}">@error('clinic_address')<p class="err">{{ $message }}</p>@enderror</div>
        <div><label class="label">مواعيد العمل (نص يظهر في الموقع)</label><input name="clinic_hours_text" class="input" value="{{ old('clinic_hours_text', $s('clinic_hours_text')) }}">@error('clinic_hours_text')<p class="err">{{ $message }}</p>@enderror</div>
    </div>

    <div class="card space-y-4">
        <h2 class="flex items-center gap-2 text-base font-extrabold text-slate-900"><x-icon name="clock" class="h-5 w-5 text-brand-600" /> قواعد الحجز</h2>
        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label class="label">الإلغاء متاح قبل الميعاد بـ (ساعة)</label>
                <input type="number" min="0" max="240" name="cancel_hours_before" class="input" value="{{ old('cancel_hours_before', $s('cancel_hours_before', 2)) }}" required>
                <p class="mt-1 text-xs text-slate-500">صفر يعني الإلغاء متاح لآخر لحظة.</p>
                @error('cancel_hours_before')<p class="err">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="label">تغيير الميعاد متاح قبل الموعد بـ (ساعة)</label>
                <input type="number" min="0" max="240" name="reschedule_hours_before" class="input" value="{{ old('reschedule_hours_before', $s('reschedule_hours_before', 12)) }}" required>
                @error('reschedule_hours_before')<p class="err">{{ $message }}</p>@enderror
            </div>
        </div>
        <div>
            <label class="label">أيام الأسبوع المغلقة (العيادة كلها)</label>
            <div class="flex flex-wrap gap-1.5">
                @foreach (\App\Models\WorkingHour::DAYS as $wd => $label)
                    <label><input type="checkbox" name="closed_weekdays[]" value="{{ $wd }}" class="peer sr-only" @checked(in_array($wd, \App\Models\Setting::closedWeekdays()))><span class="day-chip">{{ $label }}</span></label>
                @endforeach
            </div>
            <p class="mt-1 text-xs text-slate-500">اليوم المغلق مش بيتختار في صفحة الحجز خالص (مثلاً الجمعة). اليوم الاستثنائي للدكتور بيقدر يفتح يوم مغلق.</p>
        </div>
        <div data-holidays>
            <label class="label">أجازات العيادة الرسمية</label>
            <div class="flex items-center gap-2">
                <input type="date" class="input !w-auto" data-holidays-date min="{{ today()->toDateString() }}">
                <button type="button" class="btn btn-outline btn-sm" data-holidays-add><x-icon name="plus" class="h-4 w-4" /> إضافة اليوم</button>
            </div>
            <div class="mt-2 flex min-h-[2.5rem] flex-wrap items-center gap-1.5 rounded-xl border border-slate-200 p-2" data-holidays-list></div>
            <textarea name="holidays" class="hidden">{{ old('holidays', $s('holidays')) }}</textarea>
            <p class="mt-1 text-xs text-slate-500">في الأيام دي مش هيظهر أي ميعاد للحجز لأي دكتور.</p>
            @error('holidays')<p class="err">{{ $message }}</p>@enderror
        </div>
    </div>

    {{-- v7: طرق الدفع متعطّلة مؤقتًا بطلب العيادة — الدفع كاش عند الزيارة.
         الكود والإعدادات محفوظين للمستقبل (بوابات Paymob/Fawry لما تتوصل فعليًا). --}}
    </div>

    <div class="flex gap-3">
        <button class="btn btn-primary"><x-icon name="check" class="h-5 w-5" /> حفظ الإعدادات</button>
    </div>
</form>

{{-- لوجو العيادة: فورم مستقل (رفع ملف) --}}
@php $logo = \App\Models\Setting::logoUrl(); @endphp
<div class="card mt-4 max-w-3xl space-y-3">
    <h2 class="flex items-center gap-2 text-base font-extrabold text-slate-900"><x-icon name="image" class="h-5 w-5 text-brand-600" /> لوجو العيادة</h2>
    <p class="text-sm text-slate-500">بيظهر في الموقع ولوحة التحكم وصفحة الدخول والطباعة. PNG أو JPG أو WebP، أقل من 1 ميجا.</p>
    <div class="flex flex-wrap items-center gap-4">
        @if ($logo)
            <img src="{{ $logo }}" alt="اللوجو الحالي" class="h-16 w-16 rounded-2xl bg-white object-contain ring-1 ring-slate-200">
        @else
            <span class="grid h-16 w-16 place-items-center rounded-2xl bg-slate-100 text-slate-400"><x-icon name="image" class="h-7 w-7" /></span>
        @endif
        <form method="POST" action="{{ route('admin.settings.logo') }}" enctype="multipart/form-data" class="flex flex-wrap items-center gap-2">
            @csrf
            <input type="file" name="logo" accept="image/png,image/jpeg,image/webp" class="text-sm" required>
            <button class="btn btn-primary btn-sm"><x-icon name="check" class="h-4 w-4" /> رفع اللوجو</button>
        </form>
        @if ($logo)
            <form method="POST" action="{{ route('admin.settings.logo.delete') }}" data-confirm="حذف اللوجو الحالي؟">@csrf @method('DELETE')<button class="btn btn-danger btn-sm"><x-icon name="trash" class="h-4 w-4" /> حذف</button></form>
        @endif
    </div>
    @error('logo')<p class="err">{{ $message }}</p>@enderror
</div>
@endsection

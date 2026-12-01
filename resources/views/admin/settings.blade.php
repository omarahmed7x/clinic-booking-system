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
            <label class="label">أجازات العيادة الرسمية (تاريخ في كل سطر YYYY-MM-DD)</label>
            <textarea name="holidays" rows="4" class="input font-mono" dir="ltr" placeholder="2026-01-07&#10;2026-04-17">{{ old('holidays', $s('holidays')) }}</textarea>
            <p class="mt-1 text-xs text-slate-500">في الأيام دي مش هيظهر أي ميعاد للحجز لأي دكتور.</p>
            @error('holidays')<p class="err">{{ $message }}</p>@enderror
        </div>
    </div>

    <div class="flex gap-3">
        <button class="btn btn-primary"><x-icon name="check" class="h-5 w-5" /> حفظ الإعدادات</button>
    </div>
</form>
@endsection

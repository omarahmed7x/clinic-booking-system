@extends('layouts.admin')
@section('title', $member->exists ? 'تعديل موظف' : 'إضافة موظف')

@section('content')
<form method="POST" action="{{ $member->exists ? route('admin.staff.update', $member) : route('admin.staff.store') }}" class="card max-w-2xl space-y-4" autocomplete="off">
    @csrf
    @if ($member->exists) @method('PUT') @endif
    <div><label class="label" for="name">الاسم</label><input id="name" name="name" class="input" value="{{ old('name', $member->name) }}" required>@error('name')<p class="err">{{ $message }}</p>@enderror</div>
    <div>
        <label class="label" for="username">اسم المستخدم (للدخول)</label>
        <input id="username" name="username" dir="ltr" autocapitalize="none" class="input" value="{{ old('username', $member->username) }}" required>
        <p class="mt-1 text-xs text-slate-500">حروف إنجليزية أو أرقام، من 3 لـ 30 حرف، بدون مسافات.</p>
        @error('username')<p class="err">{{ $message }}</p>@enderror
    </div>

    @if ($member->isOwner())
        <div><label class="label">الدور</label><div class="rounded-xl bg-slate-50 px-4 py-3 text-sm font-bold text-slate-600">صاحب العيادة (ثابت، ميتغيّرش)</div></div>
    @elseif ($member->isDoctor())
        <div>
            <label class="label">الدور</label>
            <div class="rounded-xl bg-slate-50 px-4 py-3 text-sm font-bold text-slate-600">دكتور (ثابت)</div>
            @if ($member->doctorProfile)
                <p class="mt-1 text-xs text-slate-500">بيانات الدكتور وجدوله وصورته بتتدار من <a class="font-bold text-brand-700 underline" href="{{ route('admin.doctors.edit', $member->doctorProfile) }}">صفحة الأطباء</a>.</p>
            @endif
        </div>
    @else
        <div>
            <label class="label" for="role">الدور</label>
            <select id="role" name="role" class="input" required>
                @foreach ($roles as $r)
                    <option value="{{ $r }}" @selected(old('role', $member->exists ? $member->role : 'secretary') === $r)>{{ $labels[$r] }}</option>
                @endforeach
            </select>
            @error('role')<p class="err">{{ $message }}</p>@enderror
            <p class="mt-1 text-xs text-slate-500">حسابات الدكاترة بتتعمل من صفحة الأطباء (ملف + حساب في خطوة واحدة).</p>
        </div>
    @endif

    <div>
        <label class="label" for="password">{{ $member->exists ? 'كلمة سر جديدة (سيبها فاضية لو مش عايز تغيّرها)' : 'كلمة السر' }}</label>
        <input id="password" name="password" type="password" dir="ltr" autocomplete="new-password" class="input" @required(! $member->exists)>
        <p class="mt-1 text-xs text-slate-500">12 حرف على الأقل، فيها حروف وأرقام.</p>
        @error('password')<p class="err">{{ $message }}</p>@enderror
    </div>
    <div><label class="label" for="password_confirmation">تأكيد كلمة السر</label><input id="password_confirmation" name="password_confirmation" type="password" dir="ltr" autocomplete="new-password" class="input"></div>
    <div class="flex gap-3"><button class="btn btn-primary"><x-icon name="check" class="h-5 w-5" /> حفظ</button><a href="{{ route('admin.staff.index') }}" class="btn btn-secondary">رجوع</a></div>
</form>

@if ($member->exists)
<div class="card mt-4 max-w-2xl space-y-3">
    <h2 class="flex items-center gap-2 text-base font-extrabold"><x-icon name="camera" class="h-5 w-5 text-brand-600" /> الصورة الشخصية</h2>
    <p class="text-sm text-slate-500">صاحب العيادة بس هو اللي بيضيف أو بيغيّر صور الموظفين والأطباء.</p>
    <div class="flex flex-wrap items-center gap-4">
        @if ($member->avatar_url)
            <img src="{{ $member->avatar_url }}" alt="" width="80" height="80" class="h-20 w-20 rounded-full object-cover">
        @else
            <span class="grid h-20 w-20 place-items-center rounded-full bg-gradient-to-br from-brand-500 to-cyan-500 text-2xl font-black text-white">{{ mb_substr($member->name, 0, 1) }}</span>
        @endif
        <form method="POST" action="{{ route('admin.staff.avatar.update', $member) }}" enctype="multipart/form-data" class="flex flex-col gap-2">
            @csrf @method('PUT')
            <input type="file" name="avatar" accept="image/png,image/jpeg,image/webp" class="text-sm" required>
            <div class="flex gap-2">
                <button class="btn btn-primary btn-sm"><x-icon name="check" class="h-4 w-4" /> رفع الصورة</button>
                @if ($member->avatar_url)<button form="staffAvatarDelete" class="btn btn-danger btn-sm"><x-icon name="trash" class="h-4 w-4" /> حذف</button>@endif
            </div>
        </form>
        <form id="staffAvatarDelete" method="POST" action="{{ route('admin.staff.avatar.delete', $member) }}" data-confirm="حذف صورة {{ $member->name }}؟" data-confirm-title="حذف الصورة">@csrf @method('DELETE')</form>
    </div>
    <p class="text-xs text-slate-400">JPG أو PNG أو WebP، أقل من 2 ميجا.</p>
    @error('avatar')<p class="err">{{ $message }}</p>@enderror
</div>
@endif
@endsection

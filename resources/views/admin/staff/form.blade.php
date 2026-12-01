@extends('layouts.admin')
@section('title', $member->exists ? 'تعديل موظف' : 'إضافة موظف')

@section('content')
<form method="POST" action="{{ $member->exists ? route('admin.staff.update', $member) : route('admin.staff.store') }}" class="card max-w-xl space-y-4" autocomplete="off">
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
    @else
        <div>
            <label class="label" for="role">الدور</label>
            <select id="role" name="role" class="input" required>
                @foreach ($roles as $r)
                    <option value="{{ $r }}" @selected(old('role', $member->exists ? $member->role : 'secretary') === $r)>{{ $labels[$r] }}</option>
                @endforeach
            </select>
            @error('role')<p class="err">{{ $message }}</p>@enderror
        </div>
    @endif

    <div id="doctorLinkBox" class="hidden">
        <label class="label" for="doctor_id">ربط بملف دكتور</label>
        <select id="doctor_id" name="doctor_id" class="input">
            <option value="">— بدون ربط —</option>
            @foreach ($doctors as $d)
                <option value="{{ $d->id }}" @selected((string) old('doctor_id', $member->doctorProfile?->id) === (string) $d->id)>{{ $d->name }}</option>
            @endforeach
        </select>
        <p class="mt-1 text-xs text-slate-500">حساب الدكتور لازم يترابط بملفه عشان يشوف حجوزاته وجدوله.</p>
        @error('doctor_id')<p class="err">{{ $message }}</p>@enderror
    </div>

    <div>
        <label class="label" for="password">{{ $member->exists ? 'كلمة سر جديدة (سيبها فاضية لو مش عايز تغيّرها)' : 'كلمة السر' }}</label>
        <input id="password" name="password" type="password" dir="ltr" autocomplete="new-password" class="input" @required(! $member->exists)>
        <p class="mt-1 text-xs text-slate-500">8 حروف على الأقل، فيها حروف وأرقام.</p>
        @error('password')<p class="err">{{ $message }}</p>@enderror
    </div>
    <div><label class="label" for="password_confirmation">تأكيد كلمة السر</label><input id="password_confirmation" name="password_confirmation" type="password" dir="ltr" autocomplete="new-password" class="input"></div>
    <div class="flex gap-3"><button class="btn btn-primary"><x-icon name="check" class="h-5 w-5" /> حفظ</button><a href="{{ route('admin.staff.index') }}" class="btn btn-outline">رجوع</a></div>
</form>

<script nonce="{{ request()->attributes->get('csp_nonce') }}">
    const roleSel = document.getElementById('role');
    const linkBox = document.getElementById('doctorLinkBox');
    function syncDoctorLink() {
        linkBox.classList.toggle('hidden', !roleSel || roleSel.value !== 'doctor');
    }
    if (roleSel) roleSel.addEventListener('change', syncDoctorLink);
    @if ($member->isOwner()) linkBox.classList.add('hidden'); @else syncDoctorLink(); @endif
</script>
@endsection

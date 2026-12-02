@extends('layouts.admin')
@section('title', 'حسابي')
@section('content')
@php $me = auth('staff')->user(); @endphp
<div class="grid max-w-3xl gap-4 lg:grid-cols-2">
    {{-- الصورة الشخصية --}}
    <div class="card space-y-3">
        <h2 class="flex items-center gap-2 text-base font-extrabold text-slate-900"><x-icon name="camera" class="h-5 w-5 text-brand-600" /> صورتك الشخصية</h2>
        <p class="text-sm text-slate-500">بتظهر في اللوحة، ولو دكتور بتظهر في كارتك على الموقع.</p>
        <div class="flex items-center gap-4">
            @if ($me->avatar_url)
                <img src="{{ $me->avatar_url }}" alt="" class="h-16 w-16 rounded-2xl object-cover ring-1 ring-slate-200">
            @else
                <span class="grid h-16 w-16 place-items-center rounded-2xl bg-gradient-to-br from-brand-500 to-cyan-500 text-xl font-black text-white">{{ mb_substr($me->name, 0, 1) }}</span>
            @endif
            @if ($me->isOwner())
            <form method="POST" action="{{ route('admin.avatar.update') }}" enctype="multipart/form-data" class="flex flex-col gap-2">
                @csrf @method('PUT')
                <input type="file" name="avatar" accept="image/png,image/jpeg,image/webp" class="text-sm" required>
                <div class="flex gap-2">
                    <button class="btn btn-primary btn-sm"><x-icon name="check" class="h-4 w-4" /> رفع</button>
                    @if ($me->avatar_url)
                        <button form="avatarDelete" class="btn btn-danger btn-sm"><x-icon name="trash" class="h-4 w-4" /> حذف</button>
                    @endif
                </div>
            </form>
            <form id="avatarDelete" method="POST" action="{{ route('admin.avatar.delete') }}" data-confirm="حذف صورتك الشخصية؟">@csrf @method('DELETE')</form>
            @else
            <p class="rounded-xl bg-slate-50 p-3 text-xs leading-6 text-slate-500 dark:bg-navy-800">صورة الحساب بيغيّرها صاحب العيادة بس.</p>
            @endif
        </div>
    </div>

    {{-- كلمة السر --}}
    <form method="POST" action="{{ route('admin.password.update') }}" class="card space-y-4">
        <h2 class="flex items-center gap-2 text-base font-extrabold text-slate-900"><x-icon name="key" class="h-5 w-5 text-brand-600" /> تغيير كلمة السر</h2>
        @csrf @method('PUT')
        <div>
            <label class="label" for="current_password">كلمة السر الحالية</label>
            <input id="current_password" name="current_password" type="password" dir="ltr" autocomplete="current-password" class="input" required>
            @error('current_password') <p class="err">{{ $message }}</p> @enderror
        </div>
        <div>
            <label class="label" for="password">كلمة السر الجديدة</label>
            <input id="password" name="password" type="password" dir="ltr" autocomplete="new-password" class="input" required>
            <p class="mt-1 text-xs text-slate-500">12 حرف على الأقل، فيها حروف وأرقام.</p>
            @error('password') <p class="err">{{ $message }}</p> @enderror
        </div>
        <div>
            <label class="label" for="password_confirmation">تأكيد كلمة السر الجديدة</label>
            <input id="password_confirmation" name="password_confirmation" type="password" dir="ltr" autocomplete="new-password" class="input" required>
        </div>
        <button class="btn btn-primary"><x-icon name="check" class="h-5 w-5" /> حفظ</button>
    </form>
</div>
@endsection

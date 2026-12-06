@extends('layouts.admin')
@section('title', 'الموظفون')

@section('content')
<div class="sticky-tools mb-5 flex flex-wrap items-center justify-between gap-3">
    <form method="GET" class="relative w-full sm:w-72">
        <span class="pointer-events-none absolute inset-y-0 start-0 grid w-10 place-items-center text-slate-400"><x-icon name="search" class="h-5 w-5" /></span>
        <input name="q" value="{{ request('q') }}" placeholder="بحث بالاسم أو اسم المستخدم" class="input ps-10">
    </form>
    <a href="{{ route('admin.staff.create') }}" class="btn btn-primary btn-sm"><x-icon name="user-plus" class="h-4 w-4" /> إضافة موظف</a>
</div>
<div class="card divide-y divide-slate-100 !p-0 dark:divide-white/10">
    @forelse ($members as $m)
        @php $canManage = $me->isOwner() || in_array($m->role, ['secretary', 'doctor'], true); @endphp
        <div class="flex flex-wrap items-center gap-4 p-4">
            @if ($m->avatar_url)
                <img src="{{ $m->avatar_url }}" alt="" width="44" height="44" class="h-11 w-11 shrink-0 rounded-full object-cover">
            @else
                <span class="grid h-11 w-11 shrink-0 place-items-center rounded-full bg-gradient-to-br from-brand-500 to-cyan-500 font-black text-white">{{ mb_substr($m->name, 0, 1) }}</span>
            @endif
            <div class="min-w-0 flex-1">
                <div class="break-words font-bold leading-6">{{ $m->name }}</div>
                <div class="text-start text-xs text-slate-500" dir="ltr">{{ $m->username ?? 'بدون اسم مستخدم' }}</div>
                @if ($m->role === 'doctor')
                    @if ($m->role === 'doctor')
                        <div class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">حساب طبيب · {{ $m->doctorProfile?->specialtyModel?->name ?: ($m->doctorProfile?->specialty ?: 'بدون تخصص') }}</div>
                    @endif
                @endif
            </div>
            <span class="badge bg-brand-50 text-brand-700 ring-1 ring-brand-100">{{ $m->role_label }}</span>
            @if ($m->hasTwoFactor())
                <span class="badge bg-cyan-50 text-cyan-700 ring-1 ring-cyan-200" title="التحقق بخطوتين شغال"><x-icon name="shield" class="h-3.5 w-3.5" /> 2FA</span>
            @endif
            <span class="badge {{ $m->is_active ? 'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-200' : 'bg-slate-100 text-slate-500 ring-1 ring-slate-200' }}">{{ $m->is_active ? 'شغال' : 'موقوف' }}</span>
            <div class="flex flex-wrap gap-2">
                @if ($canManage)
                    <a href="{{ route('admin.staff.edit', $m) }}" class="btn btn-secondary btn-sm"><x-icon name="pencil" class="h-4 w-4" /> تعديل</a>
                @endif
                @if ($canManage && ! $m->isOwner() && ! $m->is($me))
                    <form method="POST" action="{{ route('admin.staff.toggle', $m) }}">@csrf @method('PATCH')<button class="btn btn-secondary btn-sm"><x-icon name="ban" class="h-4 w-4" /> {{ $m->is_active ? 'إيقاف' : 'تفعيل' }}</button></form>
                    @if ($m->hasTwoFactor())
                        <form method="POST" action="{{ route('admin.staff.reset-2fa', $m) }}" data-confirm="تصفير التحقق بخطوتين للحساب ده؟">@csrf<button class="btn btn-secondary btn-sm" title="تصفير 2FA"><x-icon name="shield" class="h-4 w-4" /> تصفير 2FA</button></form>
                    @endif
                    <form method="POST" action="{{ route('admin.staff.destroy', $m) }}" data-confirm="حذف حساب الموظف نهائيًا؟">@csrf @method('DELETE')<button class="icon-btn text-rose-500" title="حذف"><x-icon name="trash" class="h-5 w-5" /></button></form>
                @endif
            </div>
        </div>
    @empty
        <div class="p-12 text-center text-slate-400">مفيش موظفين</div>
    @endforelse
</div>
<div class="mt-4">{{ $members->links() }}</div>
@endsection

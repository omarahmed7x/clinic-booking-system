@extends('layouts.admin')
@section('title', $user->name)
@section('content')
<a href="{{ route('admin.users.index', ['tab' => $user->isPatient() ? 'patients' : 'staff']) }}" class="text-sm font-bold text-brand-700">← الحسابات</a>
<div class="card mt-3 flex flex-wrap items-center justify-between gap-4">
    <div>
        <h1 class="text-2xl font-extrabold">{{ $user->name }}</h1>
        <div class="mt-1 text-sm text-slate-500"><span dir="ltr">{{ $user->email }}</span> · <span dir="ltr">{{ $user->phone ?? 'بدون موبايل' }}</span></div>
        <div class="mt-2 flex gap-2"><span class="badge bg-slate-100 text-slate-700">{{ $user->role_label }}</span><span class="badge {{ $user->is_active ? 'bg-emerald-100 text-emerald-800' : 'bg-red-100 text-red-700' }}">{{ $user->is_active ? 'مفعّل' : 'موقوف' }}</span></div>
        <div class="mt-2 text-xs text-slate-400">انضم {{ $user->created_at->locale('ar')->isoFormat('D MMMM YYYY') }}</div>
    </div>
    @if (! $user->is(auth()->user()))
    <div class="flex gap-2">
        <form method="POST" action="{{ route('admin.users.toggle', $user) }}">@csrf @method('PATCH')<button class="btn btn-outline btn-sm">{{ $user->is_active ? 'إيقاف الحساب' : 'تفعيل الحساب' }}</button></form>
        @unless ($user->isOwner())
            <form method="POST" action="{{ route('admin.users.destroy', $user) }}" onsubmit="return confirm('حذف الحساب؟ الحجوزات هتفضل في السجل.')">@csrf @method('DELETE')<button class="btn btn-danger btn-sm">حذف</button></form>
        @endunless
    </div>
    @endif
</div>

@if ($user->isPatient())
<h2 class="mt-8 mb-3 text-lg font-extrabold">حجوزات المريض</h2>
<div class="card overflow-x-auto !p-0">
    <table class="w-full text-sm">
        <tbody class="divide-y divide-slate-100">
            @forelse ($appointments as $a)
                <tr><td class="px-4 py-3 font-mono font-bold" dir="ltr">{{ $a->code }}</td><td class="px-4 py-3">{{ $a->doctor->name }}</td><td class="px-4 py-3">{{ $a->date_label }} · {{ $a->time_label }}</td><td class="px-4 py-3">@include('partials.status-badge', ['status' => $a->status])</td></tr>
            @empty
                <tr><td class="px-4 py-10 text-center text-slate-400">مفيش حجوزات</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
@endif
@endsection

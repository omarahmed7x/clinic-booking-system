@extends('layouts.admin')
@section('title', 'الحسابات')
@section('content')
<div class="flex flex-wrap items-center justify-between gap-3">
    <h1 class="text-2xl font-extrabold">الحسابات</h1>
    <a href="{{ route('admin.users.create') }}" class="btn btn-primary btn-sm">+ سكرتير جديد</a>
</div>
<p class="mt-1 text-sm text-slate-500">الصفحة دي ظاهرة لصاحب العيادة بس. السكرتير مبيشوفش حسابات المرضى.</p>

<div class="mt-5 flex gap-1 rounded-2xl bg-white p-1.5 ring-1 ring-slate-200 sm:w-fit">
    <a href="{{ route('admin.users.index') }}" class="rounded-xl px-4 py-2 text-sm font-bold {{ $tab === 'patients' ? 'bg-brand-600 text-white' : 'text-slate-600 hover:bg-slate-100' }}">المرضى ({{ $counts['patients'] }})</a>
    <a href="{{ route('admin.users.index', ['tab' => 'staff']) }}" class="rounded-xl px-4 py-2 text-sm font-bold {{ $tab === 'staff' ? 'bg-brand-600 text-white' : 'text-slate-600 hover:bg-slate-100' }}">الإدارة ({{ $counts['staff'] }})</a>
</div>

<form method="GET" class="mt-4 flex max-w-md gap-2">
    <input type="hidden" name="tab" value="{{ $tab }}">
    <input name="q" value="{{ request('q') }}" placeholder="بحث بالاسم / الإيميل / الموبايل" class="input">
    <button class="btn btn-primary">بحث</button>
</form>

<div class="card mt-5 overflow-x-auto !p-0">
    <table class="w-full text-sm">
        <thead class="bg-slate-50 text-slate-500"><tr>@foreach (['الاسم', 'الإيميل', 'الموبايل', 'الدور', 'حجوزات', 'الحالة', ''] as $h)<th class="px-4 py-3 text-start font-bold">{{ $h }}</th>@endforeach</tr></thead>
        <tbody class="divide-y divide-slate-100">
            @forelse ($users as $u)
                <tr class="hover:bg-slate-50">
                    <td class="px-4 py-3 font-bold">{{ $u->name }}</td>
                    <td class="px-4 py-3" dir="ltr">{{ $u->email }}</td>
                    <td class="px-4 py-3" dir="ltr">{{ $u->phone ?? '-' }}</td>
                    <td class="px-4 py-3">{{ $u->role_label }}</td>
                    <td class="px-4 py-3">{{ $u->appointments_count }}</td>
                    <td class="px-4 py-3"><span class="badge {{ $u->is_active ? 'bg-emerald-100 text-emerald-800' : 'bg-red-100 text-red-700' }}">{{ $u->is_active ? 'مفعّل' : 'موقوف' }}</span></td>
                    <td class="px-4 py-3">
                        <div class="flex gap-1.5">
                            <a href="{{ route('admin.users.show', $u) }}" class="btn btn-outline btn-sm">عرض</a>
                            @if (! $u->is(auth()->user()))
                                <form method="POST" action="{{ route('admin.users.toggle', $u) }}">@csrf @method('PATCH')<button class="btn btn-outline btn-sm">{{ $u->is_active ? 'إيقاف' : 'تفعيل' }}</button></form>
                            @endif
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" class="px-4 py-12 text-center text-slate-400">مفيش حسابات</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
<div class="mt-4">{{ $users->links() }}</div>
@endsection

@extends('layouts.admin')
@section('title', 'الخدمات')

@section('content')
<div class="flex items-center justify-between">
    <h1 class="text-2xl font-extrabold">الخدمات</h1>
    <a href="{{ route('admin.services.create') }}" class="btn btn-primary btn-sm">+ خدمة جديدة</a>
</div>
<div class="card mt-6 divide-y divide-slate-100 !p-0">
    @foreach ($services as $s)
        <div class="flex flex-wrap items-center gap-4 p-4">
            <div class="grid h-11 w-11 place-items-center rounded-xl bg-brand-50 text-xl">{{ $s->icon }}</div>
            <div class="min-w-0 flex-1"><div class="font-bold">{{ $s->name }}</div><div class="truncate text-sm text-slate-500">{{ $s->description }}</div></div>
            <div class="font-bold text-brand-700">{{ $s->price }} جنيه</div>
            <span class="badge {{ $s->is_active ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-100 text-slate-500' }}">{{ $s->is_active ? 'ظاهرة' : 'مخفية' }}</span>
            <a href="{{ route('admin.services.edit', $s) }}" class="btn btn-outline btn-sm">تعديل</a>
            <form method="POST" action="{{ route('admin.services.destroy', $s) }}" onsubmit="return confirm('حذف الخدمة؟')">@csrf @method('DELETE')<button class="btn btn-danger btn-sm">حذف</button></form>
        </div>
    @endforeach
</div>
@endsection

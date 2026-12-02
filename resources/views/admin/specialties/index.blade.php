@extends('layouts.admin')
@section('title', 'التخصصات')

@section('content')
<div class="mb-5 flex justify-end">
    <a href="{{ route('admin.specialties.create') }}" class="btn btn-primary btn-sm"><x-icon name="plus" class="h-4 w-4" /> تخصص جديد</a>
</div>
<div class="card divide-y divide-slate-100 !p-0">
    @forelse ($specialties as $s)
        <div class="flex flex-wrap items-center gap-4 p-4">
            <div class="grid h-11 w-11 place-items-center rounded-xl bg-brand-50 text-brand-700"><x-icon :name="$s->icon" class="h-6 w-6" /></div>
            <div class="min-w-0 flex-1"><div class="font-bold">{{ $s->name }}</div><div class="truncate text-sm text-slate-500">{{ $s->description }}</div></div>
            <span class="badge bg-slate-100 text-slate-600 ring-1 ring-slate-200">{{ $s->doctors_count }} دكتور</span>
            <span class="badge {{ $s->is_active ? 'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-200' : 'bg-slate-100 text-slate-500 ring-1 ring-slate-200' }}">{{ $s->is_active ? 'ظاهر' : 'مخفي' }}</span>
            <a href="{{ route('admin.specialties.edit', $s) }}" class="btn btn-secondary btn-sm"><x-icon name="pencil" class="h-4 w-4" /> تعديل</a>
            <form method="POST" action="{{ route('admin.specialties.destroy', $s) }}" data-confirm="حذف التخصص؟">@csrf @method('DELETE')<button class="btn btn-danger btn-sm"><x-icon name="trash" class="h-4 w-4" /> حذف</button></form>
        </div>
    @empty
        <p class="p-6 text-center text-sm text-slate-500">لسه مفيش تخصصات. ضيف أول تخصص عشان تقدر تربط الدكاترة بيه.</p>
    @endforelse
</div>
@endsection

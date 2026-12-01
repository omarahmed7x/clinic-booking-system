@extends('layouts.admin')
@section('title', 'الأطباء')

@section('content')
<div class="mb-5 flex justify-end">
    <a href="{{ route('admin.doctors.create') }}" class="btn btn-primary btn-sm"><x-icon name="plus" class="h-4 w-4" /> دكتور جديد</a>
</div>
<div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
    @foreach ($doctors as $d)
        <div class="card">
            <div class="flex items-center gap-3">
                <div class="grid h-12 w-12 place-items-center rounded-xl text-lg font-extrabold text-white" style="background: {{ $d->color }}">{{ $d->initial }}</div>
                <div class="min-w-0 flex-1"><div class="truncate font-extrabold">{{ $d->name }}</div><div class="text-xs text-slate-500">{{ $d->specialty }}</div></div>
                <span class="badge {{ $d->is_active ? 'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-200' : 'bg-slate-100 text-slate-500 ring-1 ring-slate-200' }}">{{ $d->is_active ? 'ظاهر' : 'مخفي' }}</span>
            </div>
            <div class="mt-4 text-sm text-slate-500">الكشف {{ $d->fee }} جنيه · الموعد {{ $d->slot_minutes }} دقيقة · {{ $d->appointments_count }} حجز</div>
            <div class="mt-4 flex flex-wrap gap-2">
                <a href="{{ route('admin.doctors.edit', $d) }}" class="btn btn-outline btn-sm"><x-icon name="pencil" class="h-4 w-4" /> تعديل</a>
                <a href="{{ route('admin.schedule.show', $d) }}" class="btn btn-outline btn-sm"><x-icon name="calendar" class="h-4 w-4" /> الجدول</a>
                <form method="POST" action="{{ route('admin.doctors.destroy', $d) }}" data-confirm="حذف الدكتور وكل حجوزاته؟">@csrf @method('DELETE')<button class="btn btn-danger btn-sm"><x-icon name="trash" class="h-4 w-4" /> حذف</button></form>
            </div>
        </div>
    @endforeach
</div>
@endsection

@extends('layouts.admin')
@section('title', 'الأطباء')

@section('content')
<div class="flex items-center justify-between">
    <h1 class="text-2xl font-extrabold">الأطباء</h1>
    <a href="{{ route('admin.doctors.create') }}" class="btn btn-primary btn-sm">+ دكتور جديد</a>
</div>
<div class="mt-6 grid gap-4 md:grid-cols-2 xl:grid-cols-3">
    @foreach ($doctors as $d)
        <div class="card">
            <div class="flex items-center gap-3">
                <div class="grid h-12 w-12 place-items-center rounded-xl text-lg font-extrabold text-white" style="background: {{ $d->color }}">{{ $d->initial }}</div>
                <div class="flex-1"><div class="font-extrabold">{{ $d->name }}</div><div class="text-xs text-slate-500">{{ $d->specialty }}</div></div>
                <span class="badge {{ $d->is_active ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-100 text-slate-500' }}">{{ $d->is_active ? 'ظاهر' : 'مخفي' }}</span>
            </div>
            <div class="mt-4 text-sm text-slate-500">الكشف {{ $d->fee }} جنيه · الموعد {{ $d->slot_minutes }} دقيقة · {{ $d->appointments_count }} حجز</div>
            <div class="mt-4 flex gap-2">
                <a href="{{ route('admin.doctors.edit', $d) }}" class="btn btn-outline btn-sm">تعديل</a>
                <form method="POST" action="{{ route('admin.doctors.destroy', $d) }}" onsubmit="return confirm('حذف الدكتور وكل حجوزاته؟')">@csrf @method('DELETE')<button class="btn btn-danger btn-sm">حذف</button></form>
            </div>
        </div>
    @endforeach
</div>
@endsection

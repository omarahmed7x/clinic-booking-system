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
                @if ($d->photo_url)
                    <img src="{{ $d->photo_url }}" alt="" width="48" height="48" loading="lazy" class="h-12 w-12 shrink-0 rounded-full object-cover">
                @else
                    <div class="dcol-{{ $d->id }} grid h-12 w-12 shrink-0 place-items-center rounded-full text-lg font-extrabold text-white">{{ $d->initial }}</div>
                @endif
                <div class="min-w-0 flex-1">
                    <div class="break-words font-extrabold leading-6">{{ $d->displayName() }}</div>
                    <div class="text-xs text-slate-500">{{ $d->specialty }}</div>
                </div>
                <div class="flex flex-col items-end gap-1">
                    <span class="badge {{ $d->is_active ? 'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-200' : 'bg-slate-100 text-slate-500 ring-1 ring-slate-200' }}">{{ $d->is_active ? 'ظاهر' : 'مخفي' }}</span>
                    @if ($d->is_featured)
                        <span class="badge bg-amber-50 text-amber-700 ring-1 ring-amber-200"><x-icon name="star" class="h-3 w-3" /> مميز</span>
                    @endif
                    @unless ($d->accepting_bookings)
                        <span class="badge bg-rose-50 text-rose-700 ring-1 ring-rose-200">الحجز متوقف</span>
                    @endunless
                </div>
            </div>
            <div class="mt-4 text-sm text-slate-500">الكشف {{ $d->fee }} جنيه · الموعد {{ $d->slot_minutes }} دقيقة · {{ $d->appointments_count }} حجز · ترتيب {{ $d->sort_order }}</div>
            <div class="mt-1 text-xs {{ $d->account ? 'text-emerald-700' : 'text-amber-700' }}">
                {{ $d->account ? 'ليه حساب دخول: '.$d->account->username : 'لسه مفيش حساب دخول' }}
            </div>
            <div class="mt-4 flex flex-wrap gap-2">
                <a href="{{ route('admin.doctors.edit', $d) }}" class="btn btn-secondary btn-sm"><x-icon name="pencil" class="h-4 w-4" /> تعديل</a>
                <a href="{{ route('admin.schedule.show', $d) }}" class="btn btn-secondary btn-sm"><x-icon name="calendar" class="h-4 w-4" /> الجدول</a>
                <form method="POST" action="{{ route('admin.doctors.toggle-bookings', $d) }}">@csrf @method('PATCH')
                    <button class="btn {{ $d->accepting_bookings ? 'btn-secondary' : 'btn-primary' }} btn-sm"><x-icon name="{{ $d->accepting_bookings ? 'ban' : 'check' }}" class="h-4 w-4" /> {{ $d->accepting_bookings ? 'إيقاف الحجز مؤقتًا' : 'فتح الحجز' }}</button>
                </form>
                @if (\App\Support\Prescriptions::layer1())
                    <form method="POST" action="{{ route('admin.doctors.toggle-prescribe', $d) }}">@csrf @method('PATCH')
                        <button class="btn btn-secondary btn-sm"><x-icon name="{{ $d->can_prescribe ? 'ban' : 'check' }}" class="h-4 w-4" /> {{ $d->can_prescribe ? 'سحب تصريح الروشتات' : 'السماح بالروشتات' }}</button>
                    </form>
                @endif
                <form method="POST" action="{{ route('admin.doctors.destroy', $d) }}" data-confirm="حذف الدكتور وكل حجوزاته وحساب دخوله؟">@csrf @method('DELETE')<button class="btn btn-danger btn-sm"><x-icon name="trash" class="h-4 w-4" /> حذف</button></form>
            </div>
        </div>
    @endforeach
</div>
@endsection

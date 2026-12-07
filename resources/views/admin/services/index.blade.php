@extends('layouts.admin')
@section('title', 'الخدمات')

@section('content')
<div class="mb-5 flex justify-end">
    <a href="{{ route('admin.services.create') }}" class="btn btn-primary btn-sm"><x-icon name="plus" class="h-4 w-4" /> خدمة جديدة</a>
</div>
<div class="card divide-y divide-slate-100 !p-0">
    @foreach ($services as $s)
        <div class="flex flex-wrap items-center gap-4 p-4">
            <div class="grid h-11 w-11 place-items-center rounded-xl bg-brand-50 text-brand-700"><x-icon :name="$s->icon" class="h-6 w-6" /></div>
            <div class="min-w-0 flex-1">
                <div class="font-bold">
                    {{ $s->name }}
                    @if ($s->parent)<span class="text-xs font-semibold text-slate-400">· تحت {{ $s->parent->name }}</span>@endif
                </div>
                <div class="truncate text-sm text-slate-500">
                    {{ $s->category ?: 'بدون تصنيف' }}
                    · {{ $s->requires_specialty ? 'تخصص + ' : '' }}{{ $s->requires_doctor ? 'دكتور' : 'من غير دكتور' }}
                    @if ($s->duration_minutes) · {{ $s->duration_minutes }} دقيقة @endif
                    · {{ $s->providers->count() }} مقدّم خدمة
                    @if ($s->children_count) · {{ $s->children_count }} خدمة فرعية @endif
                </div>
            </div>
            @if ($s->isCheckup())
                <div class="text-xs font-bold text-slate-500 dark:text-slate-400">السعر حسب كل دكتور</div>
            @elseif (! $s->price_set)
                <div class="text-xs font-bold text-amber-700 dark:text-amber-300">السعر غير محدد</div>
            @elseif ((int) $s->price === 0)
                <div class="text-xs font-bold text-emerald-700 dark:text-emerald-300">مجاني</div>
            @else
                <div class="font-bold text-brand-700 dark:text-brand-300">{{ number_format((float) $s->price, 0) }} جنيه</div>
            @endif
            <span class="badge {{ $s->is_active ? 'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-200' : 'bg-slate-100 text-slate-500 ring-1 ring-slate-200' }}">{{ $s->is_active ? 'ظاهرة' : 'مخفية' }}</span>
            <a href="{{ route('admin.services.edit', $s) }}" class="btn btn-secondary btn-sm"><x-icon name="pencil" class="h-4 w-4" /> تعديل</a>
            <form method="POST" action="{{ route('admin.services.destroy', $s) }}" data-confirm="حذف الخدمة؟">@csrf @method('DELETE')<button class="btn btn-danger btn-sm"><x-icon name="trash" class="h-4 w-4" /> حذف</button></form>
        </div>
    @endforeach
</div>
@endsection

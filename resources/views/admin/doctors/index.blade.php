@extends('layouts.admin')
@section('title', 'الأطباء')

@section('content')
<div class="mb-5 flex items-center justify-between gap-3">
    <div class="text-sm font-bold text-slate-500">{{ $doctors->count() }} دكتور</div>
    <a href="{{ route('admin.doctors.create') }}" class="btn btn-primary btn-sm"><x-icon name="plus" class="h-4 w-4" /> دكتور جديد</a>
</div>

<div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
    @foreach ($doctors as $d)
        <article class="card flex flex-col">
            {{-- هوية الدكتور --}}
            <div class="flex items-start gap-3">
                @if ($d->photo_url)
                    <img src="{{ $d->photo_url }}" alt="" width="56" height="56" loading="lazy" class="h-14 w-14 shrink-0 rounded-full object-cover ring-2 ring-white shadow-sm dark:ring-navy-800">
                @else
                    <div class="dcol-{{ $d->id }} grid h-14 w-14 shrink-0 place-items-center rounded-full text-lg font-extrabold text-white ring-2 ring-white shadow-sm dark:ring-navy-800">{{ $d->initial }}</div>
                @endif
                <div class="min-w-0 flex-1">
                    <h3 class="break-words text-[15px] font-extrabold leading-6 text-slate-900 dark:text-white">{{ $d->displayName() }}</h3>
                    <div class="mt-1 flex flex-wrap items-center gap-1.5">
                        <span class="inline-flex items-center gap-1 rounded-full bg-brand-50 px-2 py-0.5 text-[11px] font-bold text-brand-700 ring-1 ring-brand-100 dark:bg-brand-500/10 dark:text-brand-200 dark:ring-brand-500/30">
                            <x-icon name="stethoscope" class="h-3 w-3" /> {{ $d->specialty ?: 'بدون تخصص' }}
                        </span>
                        <span class="inline-flex items-center gap-1 rounded-full px-2 py-0.5 text-[11px] font-bold ring-1 {{ $d->is_active ? 'bg-emerald-50 text-emerald-700 ring-emerald-200 dark:bg-emerald-500/10 dark:text-emerald-300 dark:ring-emerald-500/30' : 'bg-slate-100 text-slate-500 ring-slate-200 dark:bg-white/5 dark:text-slate-400 dark:ring-white/10' }}">
                            <span class="h-1.5 w-1.5 rounded-full {{ $d->is_active ? 'bg-emerald-500' : 'bg-slate-400' }}"></span>
                            {{ $d->is_active ? 'ظاهر' : 'مخفي' }}
                        </span>
                        @if ($d->is_featured)
                            <span class="inline-flex items-center gap-1 rounded-full bg-amber-50 px-2 py-0.5 text-[11px] font-bold text-amber-700 ring-1 ring-amber-200 dark:bg-amber-500/10 dark:text-amber-300 dark:ring-amber-500/30"><x-icon name="star" class="h-3 w-3" /> مميز</span>
                        @endif
                    </div>
                </div>
            </div>

            @unless ($d->accepting_bookings)
                <div class="mt-3 flex items-center gap-1.5 rounded-xl bg-rose-50 px-3 py-1.5 text-[11px] font-bold text-rose-700 ring-1 ring-rose-200 dark:bg-rose-500/10 dark:text-rose-300 dark:ring-rose-500/30">
                    <x-icon name="ban" class="h-3.5 w-3.5" /> الحجز متوقف مؤقتًا
                </div>
            @endunless

            {{-- بيانات منظمة --}}
            <dl class="mt-4 grid grid-cols-3 gap-2 rounded-xl bg-slate-50 p-2.5 ring-1 ring-slate-100 dark:bg-white/5 dark:ring-white/5">
                <div class="text-center">
                    <dt class="text-[10px] font-bold text-slate-400">الكشف</dt>
                    <dd class="mt-0.5 text-sm font-extrabold text-slate-800 dark:text-slate-100">{{ (int) $d->fee }} <span class="text-[10px] font-bold text-slate-400">جنيه</span></dd>
                </div>
                <div class="border-x border-slate-200 text-center dark:border-white/10">
                    <dt class="text-[10px] font-bold text-slate-400">مدة الموعد</dt>
                    <dd class="mt-0.5 text-sm font-extrabold text-slate-800 dark:text-slate-100">{{ (int) $d->slot_minutes }} <span class="text-[10px] font-bold text-slate-400">دقيقة</span></dd>
                </div>
                <div class="text-center">
                    <dt class="text-[10px] font-bold text-slate-400">الحجوزات</dt>
                    <dd class="mt-0.5 text-sm font-extrabold text-slate-800 dark:text-slate-100">{{ (int) $d->appointments_count }}</dd>
                </div>
            </dl>

            <div class="mt-2.5 flex items-center gap-1.5 text-[11px] font-bold {{ $d->account ? 'text-emerald-700 dark:text-emerald-300' : 'text-amber-700 dark:text-amber-300' }}">
                <x-icon name="user" class="h-3.5 w-3.5" />
                {{ $d->account ? 'حساب دخول: '.$d->account->username : 'لسه مفيش حساب دخول' }}
            </div>

            {{-- فعل أساسي واحد + الباقي في قائمة --}}
            <div class="mt-auto flex items-center gap-2 pt-4">
                <a href="{{ route('admin.doctors.edit', $d) }}" class="btn btn-primary btn-sm flex-1 justify-center"><x-icon name="pencil" class="h-4 w-4" /> تعديل</a>
                <details class="card-menu relative shrink-0">
                    <summary class="btn btn-secondary btn-sm cursor-pointer list-none" aria-label="المزيد"><x-icon name="dots" class="h-4 w-4" /></summary>
                    <div class="menu-panel text-sm">
                        <a href="{{ route('admin.schedule.show', $d) }}" class="menu-item"><x-icon name="calendar" class="h-4 w-4" /> الجدول</a>
                        <form method="POST" action="{{ route('admin.doctors.toggle-bookings', $d) }}">@csrf @method('PATCH')
                            <button type="submit" class="menu-item w-full"><x-icon name="{{ $d->accepting_bookings ? 'ban' : 'check' }}" class="h-4 w-4" /> {{ $d->accepting_bookings ? 'إيقاف الحجز مؤقتًا' : 'فتح الحجز' }}</button>
                        </form>
                        @if (\App\Support\Prescriptions::layer1())
                            <form method="POST" action="{{ route('admin.doctors.toggle-prescribe', $d) }}">@csrf @method('PATCH')
                                <button type="submit" class="menu-item w-full"><x-icon name="{{ $d->can_prescribe ? 'ban' : 'check' }}" class="h-4 w-4" /> {{ $d->can_prescribe ? 'سحب تصريح الروشتات' : 'السماح بالروشتات' }}</button>
                            </form>
                        @endif
                        <div class="my-1 h-px bg-slate-100 dark:bg-white/10"></div>
                        <form method="POST" action="{{ route('admin.doctors.destroy', $d) }}" data-confirm="حذف الدكتور وكل حجوزاته وحساب دخوله؟">@csrf @method('DELETE')
                            <button type="submit" class="menu-item w-full text-rose-600 dark:text-rose-300"><x-icon name="trash" class="h-4 w-4" /> حذف</button>
                        </form>
                    </div>
                </details>
            </div>
        </article>
    @endforeach
</div>
@endsection

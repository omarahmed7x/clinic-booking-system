@extends('layouts.account')
@section('title', 'حجوزاتي - '.config('clinic.name'))
@section('page_title', 'أهلًا '.auth('web')->user()->name)
@section('page_subtitle', 'دي حجوزاتك الجاية وآخر زياراتك')

@section('page')
    <div class="grid gap-4 sm:grid-cols-3">
        <div class="stat-card">
            <span class="stat-icon bg-brand-50 text-brand-600 ring-1 ring-brand-100"><x-icon name="calendar" class="h-6 w-6" /></span>
            <div><div class="text-2xl font-black text-slate-900">{{ $upcoming->count() }}</div><div class="text-xs font-bold text-slate-500">حجز جاي</div></div>
        </div>
        <div class="stat-card">
            <span class="stat-icon bg-emerald-50 text-emerald-600 ring-1 ring-emerald-100"><x-icon name="check-circle" class="h-6 w-6" /></span>
            <div><div class="text-2xl font-black text-slate-900">{{ $total }}</div><div class="text-xs font-bold text-slate-500">إجمالي حجوزاتك</div></div>
        </div>
        <div class="stat-card">
            <span class="stat-icon bg-cyan-50 text-cyan-600 ring-1 ring-cyan-100"><x-icon name="bell" class="h-6 w-6" /></span>
            <div><div class="text-2xl font-black text-slate-900">{{ auth('web')->user()->unreadNotifications()->count() }}</div><div class="text-xs font-bold text-slate-500">إشعار جديد</div></div>
        </div>
    </div>

    <h2 class="mt-8 mb-4 flex items-center gap-2 text-lg font-extrabold text-slate-900"><x-icon name="calendar-check" class="h-5 w-5 text-brand-600" /> الحجوزات الجاية</h2>
    @forelse ($upcoming as $a)
        <div class="card mb-3 flex flex-col gap-4 sm:flex-row sm:items-center">
            <div class="flex flex-1 items-center gap-4">
                <span class="grid h-13 w-13 shrink-0 place-items-center rounded-2xl text-lg font-black text-white" style="height:3.25rem;width:3.25rem;background: {{ $a->doctor->color }}">{{ $a->doctor->initial }}</span>
                <div>
                    <div class="font-extrabold text-slate-900">{{ $a->doctor->name }} <span class="text-xs font-semibold text-slate-400">· {{ $a->service?->name ?? 'كشف' }}</span></div>
                    <div class="mt-1 flex flex-wrap items-center gap-x-4 gap-y-1 text-xs font-semibold text-slate-500">
                        <span class="flex items-center gap-1"><x-icon name="calendar" class="h-4 w-4" /> {{ $a->date_label }}</span>
                        <span class="flex items-center gap-1"><x-icon name="clock" class="h-4 w-4" /> {{ $a->time_label }}</span>
                        <span class="font-mono text-slate-400" dir="ltr">#{{ $a->code }}</span>
                    </div>
                </div>
            </div>
            <div class="flex items-center gap-2 border-t border-slate-100 pt-3 sm:border-0 sm:pt-0">
                @include('partials.status-badge', ['status' => $a->status, 'label' => $a->status_label])
                <a href="{{ route('booking.show', $a->code) }}" class="btn btn-secondary btn-sm">التفاصيل</a>
                <a href="{{ route('account.reschedule.form', $a) }}" class="btn btn-secondary btn-sm"><x-icon name="calendar" class="h-4 w-4" /> تغيير الميعاد</a>
                <form method="POST" action="{{ route('account.cancel', $a) }}" data-confirm="متأكد إنك عايز تلغي الحجز ده؟">
                    @csrf @method('PATCH')
                    <button class="btn btn-danger btn-sm"><x-icon name="x" class="h-4 w-4" /> إلغاء</button>
                </form>
            </div>
        </div>
    @empty
        <div class="card py-12 text-center">
            <span class="mx-auto grid h-16 w-16 place-items-center rounded-full bg-slate-100 text-slate-400"><x-icon name="calendar" class="h-8 w-8" /></span>
            <p class="mt-4 font-bold text-slate-500">مفيش حجوزات جاية</p>
            <a href="{{ route('booking.create') }}" class="btn btn-primary mt-4">احجز ميعادك الأول</a>
        </div>
    @endforelse

    @if ($past->isNotEmpty())
        <h2 class="mt-8 mb-4 flex items-center gap-2 text-lg font-extrabold text-slate-900"><x-icon name="history" class="h-5 w-5 text-slate-400" /> آخر الزيارات</h2>
        <div class="card divide-y divide-slate-100 !p-0">
            @foreach ($past as $a)
                <div class="flex items-center justify-between gap-3 px-5 py-3.5 text-sm">
                    <div class="flex items-center gap-3">
                        <span class="grid h-9 w-9 shrink-0 place-items-center rounded-xl text-xs font-black text-white" style="background: {{ $a->doctor->color }}">{{ $a->doctor->initial }}</span>
                        <span class="font-bold text-slate-800">{{ $a->doctor->name }}</span>
                        <span class="hidden text-xs text-slate-400 sm:inline">{{ $a->date_label }} · {{ $a->time_label }}</span>
                    </div>
                    @include('partials.status-badge', ['status' => $a->status, 'label' => $a->status_label])
                </div>
            @endforeach
        </div>
        <a href="{{ route('account.history') }}" class="mt-3 inline-flex items-center gap-1.5 text-sm font-bold text-brand-600 hover:text-brand-700">شوف السجل كامل <x-icon name="chevron-left" class="h-4 w-4" /></a>
    @endif
@endsection

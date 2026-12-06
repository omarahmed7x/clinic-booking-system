@extends('layouts.admin')
@section('title', 'التقويم')

@section('content')
@php
    /** أنماط الحالات في التقويم */
    $chipStyle = [
        'pending' => 'bg-amber-50 text-amber-800 ring-amber-200 dark:bg-amber-500/10 dark:text-amber-300 dark:ring-amber-500/30',
        'confirmed' => 'bg-emerald-50 text-emerald-800 ring-emerald-200 dark:bg-emerald-500/10 dark:text-emerald-300 dark:ring-emerald-500/30',
        'completed' => 'bg-brand-50 text-brand-800 ring-brand-200 dark:bg-brand-500/10 dark:text-brand-300 dark:ring-brand-500/30',
        'cancelled' => 'bg-slate-50 text-slate-400 ring-slate-200 dark:bg-navy-800 dark:text-slate-500 dark:ring-navy-700',
        'rejected' => 'bg-slate-50 text-slate-400 ring-slate-200 dark:bg-navy-800 dark:text-slate-500 dark:ring-navy-700',
        'no_show' => 'bg-rose-50 text-rose-700 ring-rose-200 dark:bg-rose-500/10 dark:text-rose-300 dark:ring-rose-500/30',
    ];
    $rangeLabel = match ($view) {
        'day' => $anchor->locale('ar')->isoFormat('dddd D MMMM YYYY'),
        'month' => $anchor->locale('ar')->isoFormat('MMMM YYYY'),
        default => 'من '.$from->locale('ar')->isoFormat('D MMMM').' إلى '.$to->locale('ar')->isoFormat('D MMMM YYYY'),
    };
    $calUrl = fn (array $over = []) => route('admin.calendar', array_filter(array_merge(
        ['view' => $view, 'date' => $anchor->toDateString(), 'doctor' => request('doctor')], $over)));
    $weekDays = [Carbon\Carbon::SATURDAY => 'السبت', Carbon\Carbon::SUNDAY => 'الأحد', Carbon\Carbon::MONDAY => 'الاثنين', Carbon\Carbon::TUESDAY => 'الثلاثاء', Carbon\Carbon::WEDNESDAY => 'الأربعاء', Carbon\Carbon::THURSDAY => 'الخميس', Carbon\Carbon::FRIDAY => 'الجمعة'];
    $chip = function ($a) use ($chipStyle) {
        $dim = in_array($a->status, ['cancelled', 'rejected'], true) ? ' opacity-60' : '';
        $me = auth('staff')->user();
        $isDoc = $me && $me->isDoctor();
        // السكرتير بيشوف الحجز اللي خلص بلون «مؤكد» (مفيش «تم الكشف» عندها)
        $styleKey = ($me && $me->isSecretary() && $a->status === 'completed') ? 'confirmed' : $a->status;
        // اسم الدكتور بنقطة لونه جوه الشريحة — صاحب العيادة يشوف كل دكتور لمين
        $tip = $a->patient_name.' — '.$a->doctor->displayName().' — '.\App\Support\TimeFmt::display($a->start_time).' — '.\App\Models\Appointment::labelForStatus($a->status, $me);

        // الشريحة سطرين — الساعة والاسم فوق، الدكتور والحالة تحت (الحالة مكتوبة مش لون بس)
        return '<a href="'.e(route('admin.appointments.show', $a)).'" data-tip="'.e($tip).'" class="block rounded-lg px-2 py-1 text-[11px] font-bold leading-4 ring-1 '.e($chipStyle[$styleKey] ?? $chipStyle['pending']).$dim.'">'
            .'<span class="flex items-start gap-1">'
            .'<span class="shrink-0 font-mono">'.e(\App\Support\TimeFmt::display($a->start_time)).'</span>'
            .'<span class="dcol-'.$a->doctor->id.' mt-1 inline-block h-1.5 w-1.5 shrink-0 rounded-full"></span>'
            .'<span class="min-w-0 flex-1 break-words">'.e($a->patient_name).'</span>'
            .'</span>'
            .'<span class="mt-0.5 block break-words text-[10px] font-semibold opacity-75">'.($isDoc ? '' : e($a->doctor->displayName()).' · ').e(\App\Models\Appointment::labelForStatus($a->status, $me)).'</span>'
            .'</a>';
    };
    $leaveChip = fn ($l) => '<div class="block truncate rounded-lg bg-violet-100 px-2 py-1 text-[11px] font-bold text-violet-800 ring-1 ring-violet-300 dark:bg-violet-500/15 dark:text-violet-200 dark:ring-violet-500/40" title="إجازة" data-leave>إجازة: '.e($l->doctor->name).'</div>';
@endphp

<div class="flex flex-wrap items-center justify-between gap-3">
    <div>
        <h1 class="text-xl font-black text-slate-900 dark:text-white">تقويم الحجوزات</h1>
        <p class="mt-0.5 text-sm font-semibold text-brand-700 dark:text-brand-300" data-cal-range>{{ $rangeLabel }}</p>
    </div>
    <div class="flex flex-wrap items-center gap-2">
        <a href="{{ $calUrl(['view' => 'day']) }}" class="chip {{ $view === 'day' ? 'chip-on' : '' }}" data-cal-view="day">يوم</a>
        <a href="{{ $calUrl(['view' => 'week']) }}" class="chip {{ $view === 'week' ? 'chip-on' : '' }}" data-cal-view="week">أسبوع</a>
        <a href="{{ $calUrl(['view' => 'month']) }}" class="chip {{ $view === 'month' ? 'chip-on' : '' }}" data-cal-view="month">شهر</a>
    </div>
</div>

<div class="sticky-tools mt-4">
<div class="flex flex-wrap items-center gap-2">
    <a href="{{ $calUrl(['date' => $prevDate]) }}" class="btn btn-secondary !px-3" data-cal-prev title="السابق"><x-icon name="chevron-left" class="h-4 w-4" /></a>
    <a href="{{ $calUrl(['date' => today()->toDateString()]) }}" class="btn btn-secondary">النهارده</a>
    <a href="{{ $calUrl(['date' => $nextDate]) }}" class="btn btn-secondary !px-3" data-cal-next title="التالي"><x-icon name="chevron-left" class="h-4 w-4 rotate-180" /></a>
    @if ($doctors->isNotEmpty())
        <form method="GET" class="ms-auto flex items-center gap-2">
            <input type="hidden" name="view" value="{{ $view }}">
            <input type="hidden" name="date" value="{{ $anchor->toDateString() }}">
            <select name="doctor" aria-label="الدكتور" class="input !w-auto min-w-[9rem]">
                <option value="">كل الأطباء</option>
                @foreach ($doctors as $d)<option value="{{ $d->id }}" @selected((string) request('doctor') === (string) $d->id)>{{ $d->displayName() }}</option>@endforeach
            </select>
            <button class="btn btn-primary">عرض</button>
        </form>
    @endif
</div>
</div>

@if ($view === 'day')
    {{-- عرض اليوم: قائمة مرتبة بالساعة --}}
    @php $dayList = $byDate[$anchor->toDateString()] ?? collect(); @endphp
    <div class="card mt-5 !p-0 overflow-hidden">
        @foreach (($leavesByDate[$anchor->toDateString()] ?? collect()) as $l)<div class="border-b border-violet-200 p-2">{!! $leaveChip($l) !!}</div>@endforeach
        @forelse ($dayList as $a)
            <a href="{{ route('admin.appointments.show', $a) }}" class="flex items-center gap-3 border-b border-slate-100 px-4 py-3 transition last:border-0 hover:bg-slate-50 dark:border-navy-800 dark:hover:bg-navy-800/60">
                <span class="w-16 shrink-0 text-center font-mono text-sm font-black text-brand-700 dark:text-brand-300" dir="ltr">{{ \App\Models\Appointment::arTime($a->start_time) }}</span>
                <span class="dcol-{{ $a->doctor->id }} h-9 w-1.5 shrink-0 rounded-full"></span>
                <span class="min-w-0 flex-1">
                    <span class="block truncate font-bold text-slate-900 dark:text-white">{{ $a->patient_name }}</span>
                    <span class="block truncate text-xs text-slate-500 dark:text-slate-400">{{ $a->doctor->name }} — {{ $a->service?->name ?? 'كشف عادي' }}</span>
                </span>
                @include('partials.status-badge', ['status' => $a->status, 'label' => \App\Models\Appointment::labelForStatus($a->status, auth('staff')->user())])
            </a>
        @empty
            <div class="py-14 text-center text-slate-400">مفيش حجوزات في اليوم ده</div>
        @endforelse
    </div>

@elseif ($view === 'week')
    {{-- عرض الأسبوع: 7 أعمدة من السبت للجمعة --}}
    <div class="mt-5 grid grid-cols-1 gap-3 sm:grid-cols-2 md:grid-cols-4 xl:grid-cols-7">
        @foreach ($weekDays as $dow => $dayName)
            @php
                $d = $from->copy()->addDays(array_search($dow, array_keys($weekDays)));
                $list = $byDate[$d->toDateString()] ?? collect();
                $isToday = $d->isToday();
            @endphp
            <div class="card !p-3 {{ $isToday ? 'ring-2 ring-brand-500' : '' }}" data-cal-day="{{ $d->toDateString() }}">
                <div class="mb-2 flex items-center justify-between border-b border-slate-100 pb-2 dark:border-navy-800">
                    <span class="text-xs font-extrabold {{ $isToday ? 'text-brand-700 dark:text-brand-300' : 'text-slate-600 dark:text-slate-300' }}">{{ $dayName }}</span>
                    <a href="{{ $calUrl(['view' => 'day', 'date' => $d->toDateString()]) }}" class="text-xs font-bold {{ $isToday ? 'text-brand-700 dark:text-brand-300' : 'text-slate-400' }}">{{ $d->format('j/n') }}</a>
                </div>
                <div class="space-y-1.5">
                    @foreach (($leavesByDate[$d->toDateString()] ?? collect()) as $l){!! $leaveChip($l) !!}@endforeach
                    @forelse ($list as $a)
                        {!! $chip($a) !!}
                    @empty
                        <div class="py-3 text-center text-[11px] text-slate-300 dark:text-slate-600">فاضي</div>
                    @endforelse
                </div>
            </div>
        @endforeach
    </div>

@else
    {{-- عرض الشهر: شبكة تبدأ السبت --}}
    @php
        $gridStart = $from->copy()->startOfWeek(Carbon\Carbon::SATURDAY);
        $gridEnd = $to->copy()->endOfWeek(Carbon\Carbon::FRIDAY);
    @endphp
    <div class="card mt-5 !p-3 sm:!p-4">
        <div class="grid grid-cols-7 gap-1 text-center text-[11px] font-extrabold text-slate-400 dark:text-slate-500 sm:gap-2">
            @foreach ($weekDays as $dayName)<div class="py-1">{{ $dayName }}</div>@endforeach
        </div>
        <div class="mt-1 grid grid-cols-7 gap-1 sm:gap-2">
            @for ($d = $gridStart->copy(); $d->lte($gridEnd); $d->addDay())
                @php
                    $inMonth = $d->month === $anchor->month;
                    $list = $byDate[$d->toDateString()] ?? collect();
                @endphp
                <div class="min-h-[4.5rem] rounded-xl p-1.5 ring-1 sm:min-h-[6rem] {{ $d->isToday() ? 'bg-brand-50 ring-brand-300 dark:bg-brand-500/10 dark:ring-brand-500/40' : ($inMonth ? 'bg-white ring-slate-200/80 dark:bg-navy-900 dark:ring-navy-700' : 'bg-slate-50 ring-slate-100 dark:bg-navy-950 dark:ring-navy-800') }}" data-cal-day="{{ $d->toDateString() }}">
                    <a href="{{ $calUrl(['view' => 'day', 'date' => $d->toDateString()]) }}" class="mb-1 block text-end text-[11px] font-black {{ $inMonth ? 'text-slate-700 dark:text-slate-200' : 'text-slate-300 dark:text-slate-600' }}">{{ $d->day }}</a>
                    <div class="space-y-1">
                        @foreach (($leavesByDate[$d->toDateString()] ?? collect())->take(2) as $l){!! $leaveChip($l) !!}@endforeach
                        @foreach ($list->take(2) as $a)
                            {!! $chip($a) !!}
                        @endforeach
                        @if ($list->count() > 2)
                            <button type="button" class="block w-full rounded-lg text-center text-[10px] font-bold text-brand-600 hover:bg-brand-50 dark:text-brand-300 dark:hover:bg-navy-800" data-day-more
                                data-day-label="{{ $d->locale('ar')->isoFormat('dddd D MMMM YYYY') }}"
                                data-day-items="{{ $list->map(fn ($a) => ['t' => \App\Support\TimeFmt::display($a->start_time), 'p' => $a->patient_name, 'd' => auth('staff')->user()->isDoctor() ? '' : $a->doctor->displayName(), 'dc' => 'dcol-'.$a->doctor->id, 's' => \App\Models\Appointment::labelForStatus($a->status, auth('staff')->user()), 'c' => $chipStyle[(auth('staff')->user()->isSecretary() && $a->status === 'completed') ? 'confirmed' : $a->status] ?? $chipStyle['pending'], 'u' => route('admin.appointments.show', $a)])->toJson(JSON_UNESCAPED_UNICODE) }}">
                                +{{ $list->count() - 2 }} تاني
                            </button>
                        @endif
                    </div>
                </div>
            @endfor
        </div>
    </div>
@endif

<div id="dayModal" class="modal-backdrop fixed inset-0 z-[120] hidden items-center justify-center p-4" role="dialog" aria-modal="true" aria-labelledby="dayModalTitle">
    <div class="modal-card flex max-h-[85vh] w-full max-w-lg flex-col overflow-hidden rounded-2xl bg-white shadow-xl ring-1 ring-slate-200">
        <div class="flex shrink-0 items-center justify-between gap-2 border-b border-slate-100 px-4 py-3 dark:border-navy-800">
            <h3 id="dayModalTitle" class="text-sm font-extrabold text-slate-900 dark:text-white">حجوزات اليوم</h3>
            <button type="button" class="icon-btn" data-day-close aria-label="إغلاق"><x-icon name="x" class="h-4 w-4" /></button>
        </div>
        <div class="min-h-0 flex-1 overflow-y-auto p-3" data-day-list></div>
        <div class="shrink-0 border-t border-slate-100 px-4 py-2 text-end dark:border-navy-800">
            <button type="button" class="btn btn-secondary btn-sm" data-day-close>إغلاق</button>
        </div>
    </div>
</div>
@endsection

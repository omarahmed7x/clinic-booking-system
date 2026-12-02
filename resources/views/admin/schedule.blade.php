@extends('layouts.admin')
@section('title', $selfPage ? 'جدولي' : 'جدول: '.$doctor->name)

@section('content')
{{-- رأس الصفحة: سطر واحد مضغوط بدل كارت فاضي --}}
@php
    $daysOn = collect($days)->filter(fn ($l, $wd) => ($h = $doctor->workingHours->firstWhere('weekday', $wd)) && ! $h->is_off)->count();
    $upcoming = $doctor->leaves->count();
@endphp
<div class="card mb-4 flex flex-wrap items-center gap-3 !p-4">
    @if ($doctor->photo_url)
        <img src="{{ $doctor->photo_url }}" alt="" class="h-11 w-11 shrink-0 rounded-full object-cover">
    @else
        <span class="grid h-11 w-11 shrink-0 place-items-center rounded-full text-base font-black text-white" style="background: {{ $doctor->color }}">{{ $doctor->initial }}</span>
    @endif
    <div class="min-w-0">
        <div class="truncate text-sm font-extrabold text-slate-900 dark:text-white">{{ $doctor->name }}</div>
        <div class="mt-0.5 flex flex-wrap items-center gap-x-3 gap-y-1 text-[11px] font-bold text-slate-500">
            <span class="inline-flex items-center gap-1"><x-icon name="calendar-check" class="h-3.5 w-3.5 text-emerald-600" /> {{ $daysOn }} أيام عمل في الأسبوع</span>
            <span class="inline-flex items-center gap-1"><x-icon name="calendar" class="h-3.5 w-3.5 text-rose-500" /> {{ $upcoming }} إجازة جاية</span>
            @if ($locked)
                <span class="inline-flex items-center gap-1 text-amber-700 dark:text-amber-400"><x-icon name="lock" class="h-3.5 w-3.5" /> مقفول من الإدارة</span>
            @endif
        </div>
    </div>
    <div class="ms-auto flex flex-wrap gap-2">
        @if (auth('staff')->user()->isAdminLevel())
            <form method="POST" action="{{ route('admin.schedule.lock', $doctor) }}">
                @csrf @method('PUT')
                <button class="btn {{ $doctor->schedule_locked ? 'btn-secondary' : 'btn-ghost' }} btn-sm">
                    <x-icon name="{{ $doctor->schedule_locked ? 'key' : 'lock' }}" class="h-4 w-4" />
                    {{ $doctor->schedule_locked ? 'فتح جدول الدكتور' : 'قفل جدول الدكتور' }}
                </button>
            </form>
            <a href="{{ route('admin.doctors.edit', $doctor) }}" class="btn btn-secondary btn-sm"><x-icon name="pencil" class="h-4 w-4" /> بيانات الدكتور</a>
            <a href="{{ route('admin.doctors.index') }}" class="btn btn-ghost btn-sm"><x-icon name="arrow-left" class="h-4 w-4" /> الأطباء</a>
        @endif
    </div>
</div>

@if ($locked)
    <div class="card mb-4 !border-amber-200 !bg-amber-50 !p-4 dark:!border-amber-900 dark:!bg-amber-950/30">
        <p class="flex items-center gap-2 text-sm font-bold text-amber-800 dark:text-amber-300">
            <x-icon name="lock" class="h-5 w-5" />
            جدولك مقفول من الإدارة. الساعات والإجازات بتتعدّل من إدارة العيادة، ولو محتاج تغيير كلّمهم.
        </p>
    </div>
@endif

@if ($canEditHours)
{{-- ساعات العمل الأسبوعية --}}
@php $noHours = $doctor->workingHours->isEmpty(); @endphp
<div class="card mb-4">
    <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
        <h2 class="flex items-center gap-2 text-base font-extrabold text-slate-900 dark:text-white"><x-icon name="clock" class="h-5 w-5 text-brand-600" /> ساعات العمل الأسبوعية</h2>
        @if ($canEdit && ! $noHours)
            <span class="text-[11px] font-bold text-slate-400">زرار النسخ بيطبّق مواعيد اليوم على كل الأيام</span>
        @endif
    </div>

    @if ($canEdit)
        @if ($noHours)
            <p class="mb-3 rounded-xl bg-brand-50 p-3 text-xs font-bold leading-6 text-brand-800 dark:bg-brand-950/30 dark:text-brand-300">
                لسه مضفتش ساعاتك. حطّينا لك مواعيد افتراضية (10 صباحًا لـ 6 مساءً، والجمعة والسبت إجازة) — ظبّطها زي ما تحب واحفظ.
            </p>
        @endif
        <form method="POST" action="{{ route('admin.schedule.hours.update', $doctor) }}" class="space-y-2.5">
            @csrf @method('PUT')
            @foreach ($days as $wd => $label)
                @php
                    $h = $doctor->workingHours->firstWhere('weekday', $wd);
                    $off = $noHours ? in_array($wd, [5, 6], true) : (! $h || $h->is_off);
                    $from = $noHours ? '10:00' : ($h?->start_time ? substr($h->start_time, 0, 5) : '');
                    $to = $noHours ? '18:00' : ($h?->end_time ? substr($h->end_time, 0, 5) : '');
                @endphp
                <div class="flex flex-wrap items-center gap-2 rounded-xl border border-slate-200 p-2.5 transition dark:border-navy-700 {{ $off ? 'bg-slate-50/60 dark:bg-navy-800/40' : '' }}" data-day-row>
                    <label class="flex min-w-[6.5rem] cursor-pointer items-center gap-2.5">
                        <input type="checkbox" class="day-toggle peer sr-only" @checked(! $off)>
                        <span class="switch-track"></span>
                        <span class="text-sm font-extrabold {{ $off ? 'text-slate-400' : 'text-slate-900 dark:text-white' }}" data-day-label>{{ $label }}</span>
                    </label>
                    <input type="hidden" name="hours[{{ $wd }}][is_off]" value="1" class="off-flag" @disabled(! $off)>
                    <span class="rounded-full bg-slate-100 px-2 py-0.5 text-[10px] font-black text-slate-500 dark:bg-navy-700 dark:text-slate-300" data-off-badge @if (! $off) hidden @endif>مقفول</span>
                    <div class="flex flex-1 items-center gap-1.5">
                        <input type="time" name="hours[{{ $wd }}][start_time]" value="{{ $from }}" class="input day-start !w-auto flex-1 !px-2 text-center" dir="ltr" @disabled($off)>
                        <span class="text-xs font-bold text-slate-400">لـ</span>
                        <input type="time" name="hours[{{ $wd }}][end_time]" value="{{ $to }}" class="input day-end !w-auto flex-1 !px-2 text-center" dir="ltr" @disabled($off)>
                    </div>
                    <button type="button" class="btn btn-ghost btn-sm copy-day" aria-label="نسخ مواعيد {{ $label }} لكل الأيام" title="نسخ لكل الأيام"><x-icon name="copy" class="h-4 w-4" /></button>
                </div>
            @endforeach
            @error('hours')<p class="err">{{ $message }}</p>@enderror
            @error('hours.*.start_time')<p class="err">الوقت لازم يكون بصيغة صحيحة.</p>@enderror
            <div class="sticky bottom-2 z-10 mt-3 rounded-xl bg-white/95 p-2 ring-1 ring-slate-200 backdrop-blur dark:bg-navy-900/95 dark:ring-navy-700">
                <button class="btn btn-primary w-full sm:w-auto"><x-icon name="check" class="h-4 w-4" /> حفظ ساعات العمل</button>
            </div>
        </form>
    @else
        <div class="grid grid-cols-2 gap-2 sm:grid-cols-4 lg:grid-cols-7">
            @foreach ($days as $wd => $label)
                @php $h = $doctor->workingHours->firstWhere('weekday', $wd); $on = $h && ! $h->is_off; @endphp
                <div class="rounded-2xl p-3 text-center ring-1 {{ $on ? 'bg-emerald-50/70 ring-emerald-200 dark:bg-emerald-950/30 dark:ring-emerald-900' : 'bg-slate-50 ring-slate-200 dark:bg-navy-800 dark:ring-navy-700' }}">
                    <div class="text-xs font-black {{ $on ? 'text-emerald-800 dark:text-emerald-300' : 'text-slate-400' }}">{{ $label }}</div>
                    <div class="mt-1.5 text-[11px] font-bold leading-5 {{ $on ? 'text-emerald-700 dark:text-emerald-400' : 'text-slate-400' }}">
                        {{ $on ? \App\Models\Appointment::arTime($h->start_time).' - '.\App\Models\Appointment::arTime($h->end_time) : 'إجازة أسبوعية' }}
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</div>
@endif

@if ($canEditVacations)
{{-- أيام الإجازة --}}
<div class="card mb-4">
    <h2 class="mb-3 flex items-center gap-2 text-base font-extrabold text-slate-900 dark:text-white"><x-icon name="calendar" class="h-5 w-5 text-rose-600" /> أيام الإجازة</h2>
    @if ($canEdit)
        @if ($selfPage && ! \App\Support\Vacations::selfEnabled())
            <p class="mb-3 rounded-xl bg-amber-50 p-3 text-xs font-bold text-amber-800 dark:bg-amber-950/30 dark:text-amber-300">إضافة الإجازة بنفسك مقفولة حاليًا. كلّم الإدارة.</p>
        @else
            @if ($selfPage)
                {{-- أيام الإجازة الأسبوعية الثابتة: 6 أزرار أيام (الجمعة إجازة العيادة) --}}
                <div class="mb-2 rounded-xl bg-emerald-50 p-2 text-xs font-bold text-emerald-800 dark:bg-emerald-950/30 dark:text-emerald-300">
                    أيام إجازتك الأسبوعية حاليًا: {{ $vacationDays === [] ? 'مفيش (شغال طول الأسبوع)' : implode('، ', $vacationDays) }}
                </div>
                <form method="POST" action="{{ route('admin.schedule.weekly', $doctor) }}" class="mb-3 rounded-xl bg-slate-50 p-3 dark:bg-navy-800" data-vac-form data-max="6">
                    @csrf @method('PUT')
                    <div class="grid grid-cols-3 gap-1.5 sm:grid-cols-6">
                        @foreach ($weekDays as $wd)
                            @php $st = $wd['off'] ? 'off' : ($wd['colleague'] ? 'colleague' : 'free'); @endphp
                            <button type="button" class="vac-day" data-vac-day data-weekday="{{ $wd['weekday'] }}" data-state="{{ $st }}" aria-pressed="{{ $wd['vacation'] ? 'true' : 'false' }}" @disabled(in_array($st, ['off', 'colleague'], true))
                                aria-label="{{ $wd['name'] }}{{ $st === 'off' ? ' - إجازة العيادة' : ($st === 'colleague' ? ' - زميل في نفس التخصص إجازته' : ($wd['vacation'] ? ' - إجازتك' : '')) }}">
                                <span class="vac-day-name">{{ $wd['name'] }}</span>
                                <span class="vac-day-note">
                                    @if ($st === 'off') إجازة العيادة
                                    @elseif ($st === 'colleague') زميل إجازة
                                    @elseif ($wd['vacation']) إجازتك
                                    @endif
                                </span>
                            </button>
                        @endforeach
                    </div>
                    <p class="mt-2 text-xs text-slate-500">اختار الأيام اللي مش بتشتغل فيها (الجمعة إجازة العيادة أصلًا) واحفظ. الأيام دي الدكتور مش هيتحجز فيها خالص.</p>
                    <p class="mt-1 text-xs font-bold text-amber-700 dark:text-amber-400" data-vac-colleague-note hidden>في أيام مكتوب تحتها «زميل إجازة»: دكتور تاني في نفس التخصص إجازته في نفس اليوم — اختار يوم تاني.</p>
                    <div class="mt-2 rounded-xl bg-rose-50 p-2 text-xs font-bold text-rose-700 dark:bg-rose-950/30 dark:text-rose-300" data-vac-msg hidden role="status"></div>
                    @error('weekdays')<p class="err">{{ $message }}</p>@enderror
                    <div data-vac-inputs></div>
                    <button class="btn btn-primary btn-sm mt-3 w-full sm:w-auto" data-vac-submit><x-icon name="check" class="h-4 w-4" /> احفظ أيام الإجازة</button>
                </form>
            @else
                <form method="POST" action="{{ route('admin.schedule.leaves.add', $doctor) }}" class="mb-3 space-y-3 rounded-xl bg-slate-50 p-3 dark:bg-navy-800">
                    @csrf
                    <div class="grid gap-2 sm:grid-cols-2">
                        <div><label class="mb-1.5 block text-sm font-bold text-slate-700 dark:text-slate-300">من يوم</label><input type="date" name="date" class="input" min="{{ today()->toDateString() }}" value="{{ old('date') }}" required></div>
                        <div><label class="mb-1.5 block text-sm font-bold text-slate-700 dark:text-slate-300">لحد يوم (اختياري)</label><input type="date" name="date_to" class="input" min="{{ today()->toDateString() }}" value="{{ old('date_to') }}"></div>
                    </div>
                    @error('dates')<p class="err">{{ $message }}</p>@enderror
                    @error('date')<p class="err">{{ $message }}</p>@enderror
                    <input name="reason" class="input" maxlength="120" placeholder="السبب (اختياري)" value="{{ old('reason') }}">
                    <button class="btn btn-primary btn-sm w-full sm:w-auto"><x-icon name="plus" class="h-4 w-4" /> إضافة إجازة</button>
                </form>
            @endif
        @endif
    @endif
    <ul class="space-y-2">
        @forelse ($doctor->leaves as $l)
            <li class="flex items-center justify-between rounded-xl border border-slate-200 px-3 py-2 text-sm dark:border-navy-700">
                <span><span class="font-bold" dir="ltr">{{ $l->date->format('Y-m-d') }}</span>@if ($l->created_by_role && $l->created_by_role !== 'doctor') <span class="badge">من الإدارة</span>@endif @if ($l->reason) · <span class="text-slate-500">{{ $l->reason }}</span>@endif</span>
                @if ($canEdit)
                    <form method="POST" action="{{ route('admin.schedule.leaves.delete', [$doctor, $l]) }}" data-confirm="حذف الإجازة؟">@csrf @method('DELETE')<button class="icon-btn !h-8 !w-8 text-rose-600" aria-label="حذف الإجازة"><x-icon name="trash" class="h-4 w-4" /></button></form>
                @endif
            </li>
        @empty
            <li class="rounded-xl border border-dashed border-slate-200 py-6 text-center text-sm text-slate-400">مفيش إجازات جاية.</li>
        @endforelse
    </ul>
</div>
@endif

{{-- الاستراحات والأيام الاستثنائية: للإدارة بس، مش جزء من صفحة الدكتور --}}
@if (auth('staff')->user()->isAdminLevel())
    <div class="grid gap-4 lg:grid-cols-2">
        <div class="card">
            <h2 class="mb-3 flex items-center gap-2 text-base font-extrabold text-slate-900 dark:text-white"><x-icon name="clock" class="h-5 w-5 text-amber-600" /> الاستراحات الأسبوعية</h2>
            <form method="POST" action="{{ route('admin.schedule.breaks.add', $doctor) }}" class="mb-3 space-y-3 rounded-xl bg-slate-50 p-3 dark:bg-navy-800">
                @csrf
                <div>
                    <div class="mb-1.5 flex items-center justify-between">
                        <label class="text-sm font-bold text-slate-700 dark:text-slate-300">الأيام</label>
                        <button type="button" class="text-xs font-bold text-brand-700 underline" data-check-all="#breakDays input">تحديد الكل</button>
                    </div>
                    <div id="breakDays" class="flex flex-wrap gap-1.5">
                        @foreach ($days as $wd => $label)
                            <label><input type="checkbox" name="weekdays[]" value="{{ $wd }}" class="peer sr-only" @checked(in_array($wd, (array) old('weekdays', [])))><span class="day-chip">{{ $label }}</span></label>
                        @endforeach
                    </div>
                    @error('weekdays')<p class="err">{{ $message }}</p>@enderror
                </div>
                <div class="flex items-center gap-2">
                    <span class="text-xs font-bold text-slate-400">من</span>
                    <input type="time" name="start_time" value="{{ old('start_time') }}" class="input !w-auto flex-1 !px-3 text-center" dir="ltr" required>
                    <span class="text-xs font-bold text-slate-400">لـ</span>
                    <input type="time" name="end_time" value="{{ old('end_time') }}" class="input !w-auto flex-1 !px-3 text-center" dir="ltr" required>
                </div>
                @error('end_time')<p class="err">{{ $message }}</p>@enderror
                <button class="btn btn-primary btn-sm w-full"><x-icon name="plus" class="h-4 w-4" /> إضافة استراحة</button>
            </form>
            <ul class="space-y-2">
                @forelse ($doctor->breaks->sortBy(['weekday', 'start_time']) as $b)
                    <li class="flex items-center justify-between rounded-xl border border-slate-200 px-3 py-2 text-sm dark:border-navy-700">
                        <span><span class="font-bold">{{ $days[$b->weekday] }}</span> · {{ \App\Models\Appointment::arTime($b->start_time) }} - {{ \App\Models\Appointment::arTime($b->end_time) }}</span>
                        <form method="POST" action="{{ route('admin.schedule.breaks.delete', [$doctor, $b]) }}" data-confirm="حذف الاستراحة؟">@csrf @method('DELETE')<button class="icon-btn !h-8 !w-8 text-rose-600" aria-label="حذف الاستراحة"><x-icon name="trash" class="h-4 w-4" /></button></form>
                    </li>
                @empty
                    <li class="rounded-xl border border-dashed border-slate-200 py-6 text-center text-sm text-slate-400">مفيش استراحات مسجلة.</li>
                @endforelse
            </ul>
        </div>

        <div class="card">
            <h2 class="mb-3 flex items-center gap-2 text-base font-extrabold text-slate-900 dark:text-white"><x-icon name="sparkles" class="h-5 w-5 text-cyan-600" /> أيام استثنائية</h2>
            <p class="mb-2 text-xs text-slate-500">يوم بمواعيد مختلفة عن المعتاد (شغل في يوم إجازة أسبوعية، أو مواعيد أطول/أقصر).</p>
            <form method="POST" action="{{ route('admin.schedule.exceptions.add', $doctor) }}" class="mb-3 space-y-3 rounded-xl bg-slate-50 p-3 dark:bg-navy-800">
                @csrf
                <div><label class="mb-1.5 block text-sm font-bold text-slate-700 dark:text-slate-300">اليوم</label><input type="date" name="date" class="input" min="{{ today()->toDateString() }}" required>@error('date')<p class="err">{{ $message }}</p>@enderror</div>
                <div class="flex items-center gap-2">
                    <span class="text-xs font-bold text-slate-400">من</span>
                    <input type="time" name="start_time" value="{{ old('start_time') }}" class="input !w-auto flex-1 !px-3 text-center" dir="ltr" required>
                    <span class="text-xs font-bold text-slate-400">لـ</span>
                    <input type="time" name="end_time" value="{{ old('end_time') }}" class="input !w-auto flex-1 !px-3 text-center" dir="ltr" required>
                </div>
                @error('end_time')<p class="err">{{ $message }}</p>@enderror
                <button class="btn btn-primary btn-sm w-full"><x-icon name="plus" class="h-4 w-4" /> إضافة يوم استثنائي</button>
            </form>
            <ul class="space-y-2">
                @forelse ($doctor->exceptions as $x)
                    <li class="flex items-center justify-between rounded-xl border border-slate-200 px-3 py-2 text-sm dark:border-navy-700">
                        <span><span class="font-bold" dir="ltr">{{ $x->date->format('Y-m-d') }}</span> · {{ \App\Models\Appointment::arTime($x->start_time) }} - {{ \App\Models\Appointment::arTime($x->end_time) }}</span>
                        <form method="POST" action="{{ route('admin.schedule.exceptions.delete', [$doctor, $x]) }}" data-confirm="حذف اليوم الاستثنائي؟">@csrf @method('DELETE')<button class="icon-btn !h-8 !w-8 text-rose-600" aria-label="حذف اليوم الاستثنائي"><x-icon name="trash" class="h-4 w-4" /></button></form>
                    </li>
                @empty
                    <li class="rounded-xl border border-dashed border-slate-200 py-6 text-center text-sm text-slate-400">مفيش أيام استثنائية جاية.</li>
                @endforelse
            </ul>
        </div>
    </div>
@endif
@endsection

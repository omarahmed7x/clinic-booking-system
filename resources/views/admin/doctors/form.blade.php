@extends('layouts.admin')
@section('title', $doctor->exists ? 'تعديل دكتور' : 'دكتور جديد')

@section('content')
@php $account = $doctor->exists ? $doctor->account : null; @endphp

<form method="POST" action="{{ $doctor->exists ? route('admin.doctors.update', $doctor) : route('admin.doctors.store') }}" class="max-w-3xl space-y-5">
    @csrf
    @if ($doctor->exists) @method('PUT') @endif

    <div class="card grid gap-4 sm:grid-cols-2">
        <div><label class="label" for="f-name">الاسم</label><input id="f-name" name="name" class="input" value="{{ old('name', $doctor->name) }}" required>@error('name')<p class="err">{{ $message }}</p>@enderror</div>
        <div><label class="label" for="f-provider-type">النوع</label>
            <select id="f-provider-type" name="provider_type" class="input">
                @foreach (\App\Models\Doctor::TYPES as $key => $label)<option value="{{ $key }}" @selected(old('provider_type', $doctor->provider_type ?: 'doctor') === $key)>{{ $label }}</option>@endforeach
            </select>
            <p class="mt-1 text-xs text-slate-400">الفني/الوحدة بيشتغلوا بنفس الجدول والحجوزات، من غير ما يظهروا كدكاترة في الموقع.</p>
        </div>
        <div class="sm:col-span-2"><label class="label" for="f-specialty-id">التخصص الأساسي</label>
            <select id="f-specialty-id" name="specialty_id" class="input">
                <option value="">اختار التخصص</option>
                @foreach ($specialties as $sp)<option value="{{ $sp->id }}" @selected(old('specialty_id', $doctor->specialty_id) == $sp->id)>{{ $sp->name }}</option>@endforeach
            </select>@error('specialty_id')<p class="err">{{ $message }}</p>@enderror</div>
        <div class="sm:col-span-2">
            <label class="label">تخصصات إضافية (الدكتور ممكن يشتغل في أكتر من تخصص)</label>
            <div class="grid gap-2 sm:grid-cols-2">
                @foreach ($specialties as $sp)
                    <label class="flex items-center gap-2 rounded-xl border border-slate-200 px-3 py-2 text-sm font-semibold dark:border-navy-700">
                        <input type="checkbox" name="specialty_ids[]" value="{{ $sp->id }}" class="h-5 w-5 accent-brand-600" @checked(in_array($sp->id, old('specialty_ids', $selectedSpecialties)))>
                        <span>{{ $sp->name }}</span>
                        @unless ($sp->is_active)<span class="badge bg-slate-100 text-slate-500">مقفول</span>@endunless
                    </label>
                @endforeach
            </div>
            @error('specialty_ids')<p class="err">{{ $message }}</p>@enderror
        </div>
        <div class="sm:col-span-2"><label class="label" for="f-bio">نبذة</label><textarea id="f-bio" name="bio" rows="3" class="input">{{ old('bio', $doctor->bio) }}</textarea></div>
        <div><label class="label" for="f-fee">سعر الكشف ({{ \App\Models\Setting::get('currency', 'جنيه') }})</label><input type="number" min="0" id="f-fee" name="fee" class="input" value="{{ old('fee', $doctor->fee ?? 0) }}" required></div>
        <div><label class="label" for="f-slot-minutes">مدة الموعد (دقيقة)</label><input type="number" min="10" max="120" id="f-slot-minutes" name="slot_minutes" class="input" value="{{ old('slot_minutes', $doctor->slot_minutes) }}" required></div>
        <div><label class="label" for="f-max-per-day">أقصى عدد حجوزات في اليوم (اختياري)</label><input type="number" min="1" max="200" id="f-max-per-day" name="max_per_day" class="input" value="{{ old('max_per_day', $doctor->max_per_day) }}">@error('max_per_day')<p class="err">{{ $message }}</p>@enderror</div>
        <div><label class="label" for="f-sort-order">ترتيب الظهور (الأصغر الأول)</label><input type="number" min="0" max="9999" id="f-sort-order" name="sort_order" class="input" value="{{ old('sort_order', $doctor->sort_order ?? 0) }}">@error('sort_order')<p class="err">{{ $message }}</p>@enderror</div>
        <div><label class="label" for="f-color">لون الأفاتار</label><input type="color" id="f-color" name="color" class="h-11 w-24 cursor-pointer rounded-lg border border-slate-300 bg-white" value="{{ old('color', $doctor->color) }}"></div>
        <div class="flex flex-col justify-end gap-2">
            <label class="flex items-center gap-2 font-semibold"><input type="checkbox" name="is_active" value="1" class="h-5 w-5 accent-brand-600" @checked(old('is_active', $doctor->is_active))> ظاهر في الموقع</label>
            <label class="flex items-center gap-2 font-semibold"><input type="checkbox" name="is_featured" value="1" class="h-5 w-5 accent-brand-600" @checked(old('is_featured', $doctor->is_featured ?? true))> يظهر في الموقع (٦ دكاترة كحد أقصى)</label>
            <p class="text-xs text-slate-400">غير المميز مش بيظهر في الرئيسية، لكنه موجود في صفحة الحجز.</p>
        </div>
    </div>

    {{-- حساب دخول الدكتور --}}
    <div class="card">
        <h2 class="mb-1 flex items-center gap-2 text-lg font-extrabold"><x-icon name="lock" class="h-5 w-5 text-brand-600" /> حساب دخول الدكتور</h2>
        @if ($account)
            <div class="mt-2 flex flex-wrap items-center gap-3 rounded-xl bg-slate-50 px-4 py-3 text-sm">
                <span class="font-semibold text-slate-600">الحساب الحالي: <b dir="ltr">{{ $account->username }}</b></span>
                <a href="{{ route('admin.staff.edit', $account) }}" class="btn btn-secondary btn-sm"><x-icon name="pencil" class="h-4 w-4" /> تعديل الحساب وكلمة السر</a>
            </div>
        @else
            <p class="mb-3 text-sm text-slate-500">{{ $doctor->exists ? 'الدكتور ده ملوش حساب — تقدر تنشئله حساب من هنا.' : 'الدكتور بيدخل بيه يشوف حجوزاته وجدوله من /admin.' }}</p>
            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label class="label" for="f-username">اسم المستخدم</label>
                    <input id="f-username" name="username" dir="ltr" autocapitalize="none" class="input" value="{{ old('username') }}" @required(! $doctor->exists)>
                    <p class="mt-1 text-xs text-slate-500">حروف إنجليزية أو أرقام، من 3 لـ 30 حرف، بدون مسافات.</p>
                    @error('username')<p class="err">{{ $message }}</p>@enderror</div>
                <div class="hidden sm:block"></div>
                <div>
                    <label class="label" for="f-password">كلمة السر</label>
                    <input id="f-password" name="password" type="password" dir="ltr" autocomplete="new-password" class="input" @required(! $doctor->exists)>
                    <p class="mt-1 text-xs text-slate-500">12 حرف على الأقل، فيها حروف وأرقام.</p>
                    @error('password')<p class="err">{{ $message }}</p>@enderror</div>
                <div><label class="label" for="f-password-confirmation">تأكيد كلمة السر</label><input id="f-password-confirmation" name="password_confirmation" type="password" dir="ltr" autocomplete="new-password" class="input"></div>
            </div>
        @endif
    </div>

    @if (auth('staff')->user()->isOwner())
    <div class="card">
        <h2 class="mb-1 text-lg font-extrabold">نسبة العيادة من الكشف</h2>
        <p class="mb-3 text-sm text-slate-500">سيبة فاضي عشان ياخد النسبة الافتراضية من الإعدادات.</p>
        <div class="flex items-center gap-3">
            <input type="number" name="clinic_percent" min="0" max="100" step="1" class="input !w-28 text-center" placeholder="{{ \App\Support\Revenue::defaultPercent() }}" value="{{ old('clinic_percent', $doctor->clinic_percent) }}">
            <span class="text-sm font-bold text-slate-500">%</span>
        </div>
        @error('clinic_percent')<p class="err">{{ $message }}</p>@enderror
    </div>
    @endif

    {{-- v53: الخدمات اللي بيقدّمها (مش كل خدمات تخصصه) + سعر ومدة مخصوصين --}}
    <div class="card">
        <h2 class="mb-1 text-lg font-extrabold">الخدمات اللي بيقدّمها</h2>
        <p class="mb-3 text-sm text-slate-500">شيل العلامة من أي خدمة الدكتور مش بيقدّمها. السعر والمدة اختياريين لو مختلفين عن الافتراضي.</p>
        <div class="overflow-x-auto">
            <table class="w-full min-w-[26rem] text-xs">
                <thead><tr class="text-[11px] font-bold text-slate-400">
                    <th class="pb-1 text-start">الخدمة</th><th class="pb-1">يقدّمها</th><th class="pb-1">سعر مخصوص</th><th class="pb-1">مدة مخصوصة</th>
                </tr></thead>
                <tbody>
                    @forelse ($services as $sv)
                        @php $sel = $selectedServices[$sv->id] ?? null; @endphp
                        <tr class="border-t border-slate-200/70 dark:border-navy-700">
                            <td class="py-1.5 font-bold text-slate-700 dark:text-slate-200">
                                {{ $sv->name }}
                                @unless ($sv->is_active)<span class="badge bg-slate-100 text-slate-500">مخفية</span>@endunless
                                @if (($sel['source'] ?? 'manual') === 'migration')
                                    <span class="badge bg-amber-100 text-amber-700" title="الربط ده اتعمل تلقائيًا وقت الترقية كجسر توافق. راجعه وامسح اللي الدكتور مش بيقدّمه فعلاً.">ربط تلقائي — راجعه</span>
                                @endif
                            </td>
                            <td class="py-1.5 text-center"><input type="checkbox" name="service_ids[]" value="{{ $sv->id }}" class="h-5 w-5 accent-brand-600" @checked($sel !== null)></td>
                            <td class="py-1.5 text-center"><input type="number" min="0" name="service_price[{{ $sv->id }}]" class="input !w-24 !px-2 text-center" value="{{ $sel['price'] ?? '' }}"></td>
                            <td class="py-1.5 text-center"><input type="number" min="5" max="240" name="service_duration[{{ $sv->id }}]" class="input !w-20 !px-2 text-center" value="{{ $sel['duration'] ?? '' }}"></td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="py-2 text-center text-slate-400">مفيش خدمات مسجلة.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @error('service_ids')<p class="err">{{ $message }}</p>@enderror
    </div>

    {{-- ساعات العمل: تبديل لكل يوم + نسخ لكل الأيام --}}
    <div class="card">
        <h2 class="mb-1 text-lg font-extrabold">ساعات العمل الأسبوعية</h2>
        <p class="mb-4 text-sm text-slate-500">فعّل اليوم وحدد من وقت لحد وقت. زرار "نسخ لكل الأيام" بيطبّق مواعيد اليوم ده على باقي الأسبوع.</p>
        <div class="space-y-2.5">
            @foreach (\App\Models\WorkingHour::DAYS as $day => $label)
                @php $h = old("hours.$day", $hours[$day]); $off = ! empty($h['is_off']); @endphp
                <div class="flex flex-wrap items-center gap-3 rounded-xl border border-slate-200 p-3 transition {{ $off ? 'opacity-50' : '' }}" data-day-row>
                    <label class="flex w-32 cursor-pointer items-center gap-2.5">
                        <input type="checkbox" class="day-toggle peer peer-toggle" @checked(! $off)>
                        <span class="switch-track"></span>
                        <span class="text-sm font-extrabold">{{ $label }}</span>
                    </label>
                    <input type="hidden" name="hours[{{ $day }}][is_off]" value="1" class="off-flag" @disabled(! $off)>
                    <div class="flex items-center gap-2">
                        <input type="time" name="hours[{{ $day }}][start_time]" value="{{ $h['start_time'] ?? '' }}" class="input day-start !w-auto !px-3 text-center" dir="ltr" aria-label="من الوقت" @disabled($off)>
                        <input type="time" name="hours[{{ $day }}][end_time]" value="{{ $h['end_time'] ?? '' }}" class="input day-end !w-auto !px-3 text-center" dir="ltr" aria-label="لحد الوقت" @disabled($off)>
                    </div>
                    <button type="button" class="btn btn-ghost btn-sm ms-auto copy-day" data-tip="نسخ لكل الأيام" aria-label="نسخ مواعيد {{ $label }} لكل الأيام"><x-icon name="copy" class="h-4 w-4" /> نسخ لكل الأيام</button>
                </div>
            @endforeach
        </div>
    </div>

    <div class="flex gap-3">
        <button class="btn btn-primary"><x-icon name="check" class="h-5 w-5" /> حفظ</button>
        <a href="{{ route('admin.doctors.index') }}" class="btn btn-secondary">رجوع</a>
    </div>
</form>
@endsection

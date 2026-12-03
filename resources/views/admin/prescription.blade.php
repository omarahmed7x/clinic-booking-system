@extends('layouts.admin')
@section('title', auth('staff')->user()->isDoctor() ? 'روشتة: '.$a->patient_name : 'روشتة حجز '.$a->code)

@section('content')
<div class="mx-auto max-w-3xl space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <a href="{{ route('admin.appointments.show', $a) }}" class="btn btn-secondary btn-sm"><x-icon name="arrow-left" class="h-4 w-4" /> رجوع للحجز</a>
        @if ($p)
            <div class="flex gap-2">
                <button type="button" data-rx-download="sheet" class="btn btn-secondary btn-sm"><x-icon name="download" class="h-4 w-4" /> تحميل صورة</button>
                <button type="button" data-print class="btn btn-secondary btn-sm"><x-icon name="print" class="h-4 w-4" /> طباعة / PDF</button>
            </div>
        @endif
    </div>

    @if ($p && session('rx_published'))
        <div class="card flex flex-wrap items-center justify-between gap-3 bg-emerald-50 ring-1 ring-emerald-200" role="status" data-rx-success>
            <div class="text-sm font-black text-emerald-800"><x-icon name="check-circle" class="inline h-5 w-5" /> اتنشرت الروشتة بنجاح. تقدر تحمّلها أو تطبعها دلوقتي.</div>
            <div class="flex gap-2">
                <button type="button" data-rx-download="sheet" class="btn btn-primary btn-sm"><x-icon name="download" class="h-4 w-4" /> تحميل صورة</button>
                <button type="button" data-print class="btn btn-secondary btn-sm"><x-icon name="print" class="h-4 w-4" /> طباعة / PDF</button>
            </div>
        </div>
    @endif

    @if ($p)
        <script type="application/json" id="rx-data-sheet" nonce="{{ request()->attributes->get('csp_nonce') }}">{!! json_encode([
            'clinic' => \App\Models\Setting::get('clinic_name', config('clinic.name')),
            'code' => $a->code,
            'patient' => $a->patient_name,
            'doctor' => $a->doctor->name,
            'date' => $a->date_label,
            'diagnosis' => $p->diagnosis,
            'instructions' => $p->instructions,
            'follow_up' => $p->follow_up_date?->format('Y/m/d'),
            'status' => $p->isPublished() ? 'منشورة · نسخة '.$p->version : 'مسودة · نسخة '.$p->version,
            'items' => $p->items->map(fn ($i) => ['name' => $i->drug_name, 'dose' => $i->dose, 'frequency' => $i->frequency, 'duration' => $i->duration, 'instructions' => $i->instructions])->values()->all(),
        ], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!}</script>
    @endif

    <div class="card" id="prescriptionSheet">
        <div class="flex flex-wrap items-start justify-between gap-3 border-b border-dashed border-slate-200 pb-4 dark:border-navy-700">
            <div>
                @if (auth('staff')->user()->isDoctor())
                    <div class="text-xs text-slate-400">روشتة المريض</div>
                    <div class="text-xl font-black">{{ $a->patient_name }}</div>
                @else
                    <div class="text-xs text-slate-400">روشتة — حجز رقم</div>
                    <div class="font-mono text-xl font-black" dir="ltr">{{ $a->code }}</div>
                @endif
            </div>
            <div class="text-sm">
                <div><span class="text-slate-400">المريض:</span> <b>{{ $a->patient_name }}</b></div>
                <div><span class="text-slate-400">الدكتور:</span> <b>{{ $a->doctor->name }}</b></div>
                <div><span class="text-slate-400">التاريخ:</span> <b>{{ $a->date_label }}</b></div>
            </div>
            <div class="text-start">
                <div class="text-sm font-black text-brand-700 dark:text-brand-300">{{ \App\Models\Setting::get('clinic_name', config('clinic.name')) }}</div>
                @if ($p)
                    <span class="badge mt-1 {{ $p->isPublished() ? 'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-200' : 'bg-amber-50 text-amber-700 ring-1 ring-amber-200' }}">
                        {{ $p->isPublished() ? 'منشورة للمريض · نسخة '.$p->version : 'مسودة · نسخة '.$p->version }}
                    </span>
                @endif
            </div>
        </div>

        @if (! $canWrite)
            <p class="mt-4 rounded-xl bg-slate-50 p-3 text-sm font-bold text-slate-600 dark:bg-navy-800 dark:text-slate-300">عرض فقط — كتابة الروشتة وتعديلها للدكتور المعالج بس.</p>
        @endif
        @if ($p && $p->isPublished() && $canWrite)
            <p class="mt-4 rounded-xl bg-amber-50 p-3 text-xs font-bold leading-6 text-amber-800 ring-1 ring-amber-200">الروشتة دي منشورة للمريض. أي تعديل وحفظ هينشئ نسخة جديدة (النسخة القديمة بتفضل محفوظة في التاريخ).</p>
        @endif

        <form method="POST" action="{{ route('admin.appointments.prescription.store', $a) }}" class="mt-5 space-y-4">
            @csrf
            <fieldset @disabled(! $canWrite) class="space-y-4">
                <div>
                    <label class="label" for="diagnosis">التشخيص (اختياري)</label>
                    <input id="diagnosis" name="diagnosis" value="{{ old('diagnosis', $p?->diagnosis) }}" class="input" maxlength="1000">
                    @error('diagnosis')<p class="err">{{ $message }}</p>@enderror
                </div>

                <div>
                    <div class="mb-2 flex items-center justify-between">
                        <label class="label !mb-0">الأدوية</label>
                        @if ($canWrite)
                            <button type="button" id="addItem" class="btn btn-secondary btn-sm"><x-icon name="plus" class="h-4 w-4" /> أضف دواء</button>
                        @endif
                    </div>
                    @if ($canWrite)
                        <div class="mb-2 flex flex-wrap gap-1.5" data-rx-chips aria-label="اختصارات سريعة">
                            @foreach ([['instructions', 'بعد الأكل'], ['instructions', 'قبل الأكل'], ['frequency', 'مرة يوميًا'], ['frequency', 'مرتين يوميًا'], ['frequency', '3 مرات يوميًا'], ['duration', '5 أيام'], ['duration', '7 أيام'], ['duration', '10 أيام']] as [$f, $t])
                                <button type="button" class="chip" data-chip-field="{{ $f }}" data-chip-text="{{ $t }}">{{ $t }}</button>
                            @endforeach
                        </div>
                    @endif
                    @error('items')<p class="err">{{ $message }}</p>@enderror
                    <div id="items" class="space-y-2.5">
                        @php $rows = old('items') ?? ($p ? $p->items->map(fn ($i) => ['drug_name' => $i->drug_name, 'dose' => $i->dose, 'frequency' => $i->frequency, 'duration' => $i->duration, 'instructions' => $i->instructions])->all() : [['drug_name' => '', 'dose' => '', 'frequency' => '', 'duration' => '', 'instructions' => '']]); @endphp
                        @foreach ($rows as $i => $item)
                            <div class="item-row grid grid-cols-2 gap-2 rounded-2xl border border-slate-200 p-3 dark:border-navy-700 sm:grid-cols-6">
                                <input name="items[{{ $i }}][drug_name]" value="{{ $item['drug_name'] ?? '' }}" placeholder="اسم الدواء *" class="input !py-2 text-[13px] sm:col-span-2">
                                <input name="items[{{ $i }}][dose]" value="{{ $item['dose'] ?? '' }}" placeholder="الجرعة" class="input !py-2 text-[13px]">
                                <input name="items[{{ $i }}][frequency]" value="{{ $item['frequency'] ?? '' }}" placeholder="عدد المرات" class="input !py-2 text-[13px]">
                                <input name="items[{{ $i }}][duration]" value="{{ $item['duration'] ?? '' }}" placeholder="المدة" class="input !py-2 text-[13px]">
                                <div class="col-span-2 flex gap-2 sm:col-span-1">
                                    <input name="items[{{ $i }}][instructions]" value="{{ $item['instructions'] ?? '' }}" placeholder="تعليمات (بعد الأكل)" class="input !py-2 text-[13px]">
                                    @if ($canWrite)
                                        <button type="button" class="icon-btn shrink-0 text-rose-500" data-remove-item aria-label="مسح الدواء"><x-icon name="trash" class="h-4.5 w-4.5" /></button>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="label" for="instructions">تعليمات عامة</label>
                        <textarea id="instructions" name="instructions" rows="2" class="input" maxlength="2000">{{ old('instructions', $p?->instructions) }}</textarea>
                        @error('instructions')<p class="err">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label class="label" for="follow_up_date">موعد المتابعة (اختياري)</label>
                        <input type="date" id="follow_up_date" name="follow_up_date" value="{{ old('follow_up_date', $p?->follow_up_date?->toDateString()) }}" min="{{ today()->toDateString() }}" class="input">
                        @error('follow_up_date')<p class="err">{{ $message }}</p>@enderror
                    </div>
                </div>
            </fieldset>

            @if ($canWrite)
                <div class="flex flex-wrap gap-2 border-t border-slate-100 pt-4 dark:border-navy-700">
                    <button name="action" value="draft" class="btn btn-secondary"><x-icon name="check" class="h-4.5 w-4.5" /> حفظ كمسودة</button>
                    <button name="action" value="publish" class="btn btn-primary" data-confirm="نشر الروشتة للمريض؟ هيقدر يشوفها من صفحة تتبع العلاج."><x-icon name="send" class="h-4.5 w-4.5" /> نشر للمريض</button>
                </div>
            @endif
        </form>
    </div>

    {{-- صورة روشتة مكتوبة بخط اليد (اختياري) — بتتخزن مشفرة ومبتظهرش غير للمسموح لهم --}}
    <div class="card">
        <div class="flex items-center gap-2 text-sm font-extrabold text-slate-700 dark:text-slate-200">
            <x-icon name="camera" class="h-5 w-5 text-emerald-600" /> صورة روشتة مكتوبة بخط اليد (اختياري)
        </div>
        <p class="mt-1.5 text-xs leading-6 text-slate-400">لو كتبت الروشتة على ورق، صوّرها وارفعها هنا — هتظهر للمريض مع الروشتة بعد النشر، وتقدر تنشر بيها حتى من غير ما تكتب أدوية فوق.</p>

        @if ($attachmentUrl)
            <div class="mt-4">
                <a href="{{ $attachmentUrl }}" target="_blank" rel="noopener" class="block overflow-hidden rounded-2xl ring-1 ring-slate-200 dark:ring-navy-700">
                    <img src="{{ $attachmentUrl }}" alt="صورة الروشتة المرفوعة" @if (! empty($attachmentDims)) width="{{ $attachmentDims[0] }}" height="{{ $attachmentDims[1] }}" @endif class="max-h-96 w-full bg-white object-contain">
                </a>
                <div class="mt-2.5 flex flex-wrap gap-2">
                    <a href="{{ $attachmentUrl }}" download="prescription-{{ $a->code }}" class="btn btn-secondary btn-sm"><x-icon name="download" class="h-4 w-4" /> تحميل الصورة</a>
                    @if ($canWrite)
                        <form method="POST" action="{{ route('admin.appointments.prescription.attachment.delete', $a) }}">
                            @csrf @method('DELETE')
                            <button class="btn btn-secondary btn-sm text-rose-600" data-confirm="مسح صورة الروشتة؟"><x-icon name="trash" class="h-4 w-4" /> مسح الصورة</button>
                        </form>
                    @endif
                </div>
            </div>
        @endif

        @if ($canWrite)
            <form method="POST" action="{{ route('admin.appointments.prescription.attachment.upload', $a) }}" enctype="multipart/form-data" class="mt-4 flex flex-wrap items-end gap-2">
                @csrf
                <div class="min-w-[14rem] flex-1">
                    <label class="label" for="rxImage">{{ $attachmentUrl ? 'استبدال الصورة' : 'رفع صورة' }} (JPG / PNG / WebP — حد أقصى 5 ميجا)</label>
                    <input id="rxImage" name="image" type="file" accept="image/jpeg,image/png,image/webp" required class="input !py-2 text-[13px] file:me-3 file:rounded-lg file:border-0 file:bg-brand-50 file:px-3 file:py-1.5 file:text-xs file:font-bold file:text-brand-700">
                    @error('image')<p class="err">{{ $message }}</p>@enderror
                </div>
                <button class="btn btn-primary btn-sm"><x-icon name="camera" class="h-4 w-4" /> {{ $attachmentUrl ? 'استبدال' : 'رفع' }}</button>
            </form>
        @endif
    </div>
</div>

@if ($canWrite)
<script nonce="{{ request()->attributes->get('csp_nonce') }}">
(function () {
    const box = document.getElementById('items');
    const add = document.getElementById('addItem');
    if (!box || !add) return;
    const renumber = () => {
        box.querySelectorAll('.item-row').forEach((row, i) => {
            row.querySelectorAll('input').forEach((inp) => {
                inp.name = inp.name.replace(/items\[\d+\]/, 'items[' + i + ']');
            });
        });
    };
    add.addEventListener('click', () => {
        const row = box.querySelector('.item-row').cloneNode(true);
        row.querySelectorAll('input').forEach((inp) => { inp.value = ''; });
        box.appendChild(row);
        renumber();
    });
    // اختصارات سريعة: بتملا الخانة المناسبة في آخر صف كنت واقف فيه
    let lastRow = null;
    box.addEventListener('focusin', (e) => { lastRow = e.target.closest('.item-row') || lastRow; });
    document.querySelectorAll('[data-chip-field]').forEach((chip) => chip.addEventListener('click', () => {
        const row = lastRow || box.querySelector('.item-row:last-child');
        const inp = row && row.querySelector('input[name$="[' + chip.dataset.chipField + ']"]');
        if (inp) { inp.value = chip.dataset.chipText; inp.focus(); }
    }));
    box.addEventListener('click', (e) => {
        const btn = e.target.closest('[data-remove-item]');
        if (!btn) return;
        if (box.querySelectorAll('.item-row').length > 1) btn.closest('.item-row').remove();
        else btn.closest('.item-row').querySelectorAll('input').forEach((inp) => { inp.value = ''; });
        renumber();
    });
})();
</script>
@endif
@endsection

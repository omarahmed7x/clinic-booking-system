@extends('layouts.admin')
@section('title', 'روشتة حجز '.$a->code)

@section('content')
<div class="mx-auto max-w-3xl space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <a href="{{ route('admin.appointments.show', $a) }}" class="btn btn-outline btn-sm"><x-icon name="arrow-left" class="h-4 w-4" /> رجوع للحجز</a>
        <button type="button" data-print class="btn btn-outline btn-sm"><x-icon name="print" class="h-4 w-4" /> طباعة</button>
    </div>

    <div class="card" id="prescriptionSheet">
        <div class="flex flex-wrap items-start justify-between gap-3 border-b border-dashed border-slate-200 pb-4 dark:border-navy-700">
            <div>
                <div class="text-xs text-slate-400">روشتة — حجز رقم</div>
                <div class="font-mono text-xl font-black" dir="ltr">{{ $a->code }}</div>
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
                            <button type="button" id="addItem" class="btn btn-outline btn-sm"><x-icon name="plus" class="h-4 w-4" /> أضف دواء</button>
                        @endif
                    </div>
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
                    <button name="action" value="draft" class="btn btn-outline"><x-icon name="check" class="h-4.5 w-4.5" /> حفظ كمسودة</button>
                    <button name="action" value="publish" class="btn btn-primary" data-confirm="نشر الروشتة للمريض؟ هيقدر يشوفها من صفحة تتبع العلاج."><x-icon name="send" class="h-4.5 w-4.5" /> نشر للمريض</button>
                </div>
            @endif
        </form>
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

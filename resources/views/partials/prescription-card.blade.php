{{-- كارت روشتة منشورة: بيحتاج $p (Prescription مع items) و $a (Appointment) --}}
<div class="card" id="rx">
    <div class="flex flex-wrap items-start justify-between gap-3 border-b border-dashed border-slate-200 pb-4">
        <div>
            <div class="text-xs text-slate-400">روشتة — حجز رقم</div>
            <div class="font-mono text-lg font-black" dir="ltr">{{ $a->code }}</div>
        </div>
        <div class="text-start text-sm">
            <div class="font-black text-brand-700">{{ \App\Models\Setting::get('clinic_name', config('clinic.name')) }}</div>
            <div class="text-slate-500">{{ $p->doctor->name }} · {{ $a->date_label }}</div>
        </div>
    </div>
    @if ($p->diagnosis)
        <p class="mt-4 text-sm"><span class="font-bold text-slate-500">التشخيص: </span><span class="font-extrabold">{{ $p->diagnosis }}</span></p>
    @endif
    <div class="mt-4 overflow-x-auto">
        <table class="w-full text-sm">
            <thead><tr class="border-b border-slate-200 text-xs text-slate-400">
                <th class="py-2 text-start font-bold">الدواء</th><th class="py-2 text-start font-bold">الجرعة</th><th class="py-2 text-start font-bold">عدد المرات</th><th class="py-2 text-start font-bold">المدة</th><th class="py-2 text-start font-bold">تعليمات</th>
            </tr></thead>
            <tbody>
                @foreach ($p->items as $item)
                    <tr class="border-b border-slate-100 last:border-0">
                        <td class="py-2.5 font-extrabold">{{ $item->drug_name }}</td>
                        <td class="py-2.5">{{ $item->dose }}</td>
                        <td class="py-2.5">{{ $item->frequency }}</td>
                        <td class="py-2.5">{{ $item->duration }}</td>
                        <td class="py-2.5 text-slate-500">{{ $item->instructions }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    @if ($p->instructions)
        <p class="mt-4 rounded-xl bg-slate-50 p-3 text-sm leading-7"><b>تعليمات: </b>{{ $p->instructions }}</p>
    @endif
    @if ($p->follow_up_date)
        <p class="mt-3 flex items-center gap-2 text-sm font-bold text-brand-700"><x-icon name="calendar-check" class="h-4.5 w-4.5" /> موعد المتابعة: {{ $p->follow_up_date->format('Y/m/d') }}</p>
    @endif
    <button type="button" data-print class="btn btn-outline mt-5 w-full print:hidden"><x-icon name="print" class="h-4.5 w-4.5" /> طباعة الروشتة</button>
</div>

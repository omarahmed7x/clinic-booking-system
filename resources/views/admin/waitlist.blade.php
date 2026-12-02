@extends('layouts.admin')
@section('title', 'قائمة الانتظار')

@section('content')
<div class="grid gap-4 lg:grid-cols-3">
    <div class="card lg:col-span-1">
        <h2 class="mb-3 flex items-center gap-2 text-base font-extrabold text-slate-900 dark:text-white"><x-icon name="plus" class="h-5 w-5 text-brand-600" /> إضافة مريض للانتظار</h2>
        <form method="POST" action="{{ route('admin.waitlist.store') }}" class="space-y-3">
            @csrf
            @if ($ownDoctor)
                <input type="hidden" name="doctor_id" value="{{ $ownDoctor->id }}">
                <p class="rounded-xl bg-slate-50 px-3 py-2 text-sm font-bold text-slate-600 dark:bg-navy-800 dark:text-slate-300">الدكتور: {{ $ownDoctor->name }}</p>
            @else
            <div>
                <label class="label" for="doctor_id">الدكتور</label>
                <select id="doctor_id" name="doctor_id" class="input" required>
                    <option value="">اختار</option>
                    @foreach ($doctors as $d)<option value="{{ $d->id }}" @selected(old('doctor_id') == $d->id)>{{ $d->name }}</option>@endforeach
                </select>
                @error('doctor_id')<p class="err">{{ $message }}</p>@enderror
            </div>
            @endif
            <div><label class="label" for="patient_name">اسم المريض</label><input id="patient_name" name="patient_name" value="{{ old('patient_name') }}" class="input" required>@error('patient_name')<p class="err">{{ $message }}</p>@enderror</div>
            <div><label class="label" for="patient_phone">الموبايل</label><input id="patient_phone" name="patient_phone" value="{{ old('patient_phone') }}" dir="ltr" class="input text-right" placeholder="01012345678" required>@error('patient_phone')<p class="err">{{ $message }}</p>@enderror</div>
            <div><label class="label" for="preferred_date">يوم مفضل (اختياري)</label><input type="date" id="preferred_date" name="preferred_date" value="{{ old('preferred_date') }}" min="{{ today()->toDateString() }}" class="input">@error('preferred_date')<p class="err">{{ $message }}</p>@enderror</div>
            <div><label class="label" for="note">ملاحظة</label><input id="note" name="note" value="{{ old('note') }}" class="input"></div>
            <button class="btn btn-primary w-full"><x-icon name="check" class="h-4.5 w-4.5" /> إضافة</button>
        </form>
    </div>
    <div class="card lg:col-span-2">
        <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
            <h2 class="flex items-center gap-2 text-base font-extrabold text-slate-900 dark:text-white"><x-icon name="clock" class="h-5 w-5 text-amber-600" /> المنتظرين ({{ $entries->total() }})</h2>
            @if (! $ownDoctor)
            <form method="GET" data-auto-submit><select name="doctor" class="input !w-auto"><option value="">كل الأطباء</option>@foreach ($doctors as $d)<option value="{{ $d->id }}" @selected(request('doctor') == $d->id)>{{ $d->name }}</option>@endforeach</select></form>
            @endif
        </div>
        <ul class="space-y-2.5">
            @forelse ($entries as $e)
                <li class="flex flex-wrap items-center gap-3 rounded-2xl border border-slate-200 px-4 py-3 dark:border-navy-700">
                    <span class="grid h-10 w-10 shrink-0 place-items-center rounded-xl text-sm font-black text-white" style="background: {{ $e->doctor->color }}">{{ mb_substr($e->patient_name, 0, 1) }}</span>
                    <div class="min-w-0 flex-1">
                        <div class="font-extrabold">{{ $e->patient_name }} <span class="text-xs font-bold text-slate-400" dir="ltr">{{ $e->patient_phone }}</span></div>
                        <div class="text-xs text-slate-500">{{ $e->doctor->name }}@if ($e->preferred_date) · يفضل {{ $e->preferred_date->format('Y/m/d') }} @endif @if ($e->note) · {{ $e->note }} @endif</div>
                    </div>
                    @if (isset($offers[$e->id]))
                        <div class="w-full rounded-xl bg-emerald-50 px-3 py-2 text-xs font-bold text-emerald-700 ring-1 ring-emerald-200 dark:bg-emerald-500/10 dark:text-emerald-300 dark:ring-emerald-500/30">
                            فيه ميعاد فاضي: {{ $offers[$e->id]['label'] }}
                            @unless ($ownDoctor)<a href="{{ $offers[$e->id]['wa'] }}" target="_blank" rel="noopener" class="ms-2 underline">ابعتله واتساب</a>@endunless
                        </div>
                    @endif
                    <div class="flex gap-1.5">
                        @unless ($ownDoctor)<a href="{{ route('admin.bookings.create', ['waitlist' => $e->id]) }}" class="btn btn-primary btn-sm">حجز ميعاد</a>@endunless
                        <form method="POST" action="{{ route('admin.waitlist.update', $e) }}" data-confirm="شيل المريض من قائمة الانتظار؟">@csrf @method('PATCH')<input type="hidden" name="status" value="cancelled"><button class="btn btn-danger btn-sm">إزالة</button></form>
                        <form method="POST" action="{{ route('admin.waitlist.destroy', $e) }}" data-confirm="مسح نهائي من قائمة الانتظار؟">@csrf @method('DELETE')<button class="btn btn-ghost btn-sm" title="مسح نهائي"><x-icon name="trash" class="h-4 w-4" /></button></form>
                    </div>
                </li>
            @empty
                <li class="rounded-2xl border border-dashed border-slate-200 py-10 text-center text-sm text-slate-400 dark:border-navy-700">قائمة الانتظار فاضية.</li>
            @endforelse
        </ul>
        <div class="mt-4">{{ $entries->links() }}</div>
    </div>
</div>
<script nonce="{{ request()->attributes->get('csp_nonce') }}">
    document.querySelectorAll('[data-auto-submit] select').forEach((el) => el.addEventListener('change', () => el.form.requestSubmit()));
</script>
@endsection

@extends('layouts.admin')
@section('title', 'تذكيرات اليوم')

@section('content')
<div class="space-y-4">
    <div class="card">
        <h2 class="flex items-center gap-2 text-base font-extrabold text-slate-900 dark:text-white"><x-icon name="bell" class="h-5 w-5 text-brand-600" /> محتاجين تذكير ({{ $pending->count() }})</h2>
        <p class="mt-1 text-xs text-slate-500">الحجوزات المؤكدة النهارده وبكرة. دوس «واتساب» يفتح المحادثة برسالة جاهزة، وابعتها بنفسك، وبعدها دوس «اتبعت».</p>
        <ul class="mt-4 space-y-2.5">
            @forelse ($pending as $a)
                <li class="flex flex-wrap items-center gap-3 rounded-2xl border border-slate-200 px-4 py-3 dark:border-navy-700">
                    <div class="grid h-12 w-16 shrink-0 place-items-center rounded-xl bg-slate-50 text-center text-xs font-black text-slate-700 dark:bg-navy-800 dark:text-slate-200">
                        <span>{{ $a->date->isToday() ? 'النهارده' : 'بكرة' }}</span><span dir="ltr">{{ $a->time_label }}</span>
                    </div>
                    <div class="min-w-0 flex-1">
                        <div class="font-extrabold">{{ $a->patient_name }} <span class="text-xs font-bold text-slate-400" dir="ltr">{{ $a->patient_phone }}</span></div>
                        <div class="text-xs text-slate-500">{{ $a->doctor->name }} · كود {{ $a->code }}</div>
                    </div>
                    <div class="flex gap-1.5">
                        <a href="{{ $a->wa_url }}" target="_blank" rel="noopener" class="btn btn-secondary btn-sm"><x-icon name="whatsapp" class="h-4 w-4" /> واتساب</a>
                        <form method="POST" action="{{ route('admin.reminders.sent', $a) }}">@csrf @method('PATCH')<button class="btn btn-primary btn-sm"><x-icon name="check" class="h-4 w-4" /> اتبعت</button></form>
                    </div>
                </li>
            @empty
                <li class="rounded-2xl border border-dashed border-slate-200 py-10 text-center text-sm text-slate-400 dark:border-navy-700">مفيش تذكيرات مستنية. كل الحجوزات اتبلّغت.</li>
            @endforelse
        </ul>
    </div>
    @if ($done->isNotEmpty())
    <div class="card">
        <h2 class="flex items-center gap-2 text-base font-extrabold text-slate-900 dark:text-white"><x-icon name="check" class="h-5 w-5 text-emerald-600" /> اتبعتلهم ({{ $done->count() }})</h2>
        <ul class="mt-3 divide-y divide-slate-100 text-sm dark:divide-navy-700">
            @foreach ($done as $a)
                <li class="flex items-center justify-between gap-3 py-2"><span>{{ $a->patient_name }} · {{ $a->doctor->name }}</span><span class="text-xs text-slate-400" dir="ltr">{{ $a->time_label }}</span></li>
            @endforeach
        </ul>
    </div>
    @endif
</div>
@endsection

@extends('layouts.admin')
@section('title', 'حالة النظام')

@section('content')
<div>
    <h1 class="text-xl font-black text-slate-900 dark:text-white">حالة النظام</h1>
    <p class="mt-0.5 text-sm text-slate-500 dark:text-slate-400">فحص سريع لكل اللي لازم يكون شغال. مفيش هنا بيانات مرضى ولا كلمات سر.</p>
</div>
<div class="card mt-4 divide-y divide-slate-100 p-0 dark:divide-slate-700">
    @foreach ($checks as $c)
        @php($dot = ['ok' => 'bg-emerald-500', 'warn' => 'bg-amber-500', 'bad' => 'bg-rose-500'][$c['level']])
        <div class="flex items-start gap-3 px-4 py-3">
            <span class="mt-1.5 h-2.5 w-2.5 shrink-0 rounded-full {{ $dot }}"></span>
            <div class="min-w-0 flex-1">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <span class="text-sm font-bold text-slate-700 dark:text-slate-200">{{ $c['label'] }}</span>
                    <span class="text-sm font-semibold text-slate-900 dark:text-white" dir="auto">{{ $c['value'] }}</span>
                </div>
                @if ($c['hint'])<p class="mt-1 text-xs text-slate-500 dark:text-slate-400">{{ $c['hint'] }}</p>@endif
            </div>
        </div>
    @endforeach
</div>
@endsection

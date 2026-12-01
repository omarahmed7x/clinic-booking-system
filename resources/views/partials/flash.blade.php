@if (session('ok') || session('info') || $errors->any())
    <div class="mx-auto max-w-3xl space-y-2 px-4 pt-4">
        @if (session('ok'))
            <div class="flex items-center gap-2.5 rounded-xl bg-emerald-50 px-4 py-3 text-sm font-bold text-emerald-800 ring-1 ring-emerald-200">
                <x-icon name="check-circle" class="h-5 w-5 shrink-0 text-emerald-500" /> {{ session('ok') }}
            </div>
        @endif
        @if (session('info'))
            <div class="flex items-center gap-2.5 rounded-xl bg-sky-50 px-4 py-3 text-sm font-bold text-sky-800 ring-1 ring-sky-200">
                <x-icon name="info" class="h-5 w-5 shrink-0 text-sky-500" /> {{ session('info') }}
            </div>
        @endif
        @if ($errors->any() && ! View::hasSection('inline_errors'))
            <div class="flex items-start gap-2.5 rounded-xl bg-rose-50 px-4 py-3 text-sm font-bold text-rose-800 ring-1 ring-rose-200">
                <x-icon name="warning" class="mt-0.5 h-5 w-5 shrink-0 text-rose-500" />
                <div>{{ $errors->first() }}</div>
            </div>
        @endif
    </div>
@endif

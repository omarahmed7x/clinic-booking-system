@if (session('ok') || session('info') || session('error') || $errors->any())
    <div class="mx-auto max-w-3xl space-y-2 px-4 pt-4">
        @if (session('ok'))<span hidden data-flash-toast="{{ session('ok') }}"></span>@endif
        @if (session('info'))<span hidden data-flash-toast="{{ session('info') }}" data-flash-kind="info"></span>@endif
        @if (session('error'))<span hidden data-flash-toast="{{ session('error') }}" data-flash-kind="error"></span>@endif
        @if ($errors->any())<span hidden data-flash-toast="{{ $errors->first() }}" data-flash-kind="error"></span>@endif
        @if ($errors->any() && ! View::hasSection('inline_errors'))
            <div class="flex items-start gap-2.5 rounded-xl bg-rose-50 px-4 py-3 text-sm font-bold text-rose-800 ring-1 ring-rose-200">
                <x-icon name="warning" class="mt-0.5 h-5 w-5 shrink-0 text-rose-500" />
                <div>{{ $errors->first() }}</div>
            </div>
        @endif
    </div>
@endif

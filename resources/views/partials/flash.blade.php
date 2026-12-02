@if (session('ok') || session('info') || session('error') || $errors->any())
    <div class="mx-auto max-w-3xl space-y-2 px-4 pt-4">
        @if (session('ok'))<span hidden data-flash-toast="{{ session('ok') }}"></span>@endif
        @if (session('info'))<span hidden data-flash-toast="{{ session('info') }}" data-flash-kind="info"></span>@endif
        @if (session('error'))<span hidden data-flash-toast="{{ session('error') }}" data-flash-kind="error"></span>@endif
        @if ($errors->any())<span hidden data-flash-toast="{{ $errors->first() }}" data-flash-kind="error"></span>@endif
    </div>
@endif

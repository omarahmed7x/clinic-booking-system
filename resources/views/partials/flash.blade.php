@if (session('ok'))
    <div role="status" class="mb-5 flex items-start gap-3 rounded-xl bg-emerald-50 px-4 py-3 font-semibold text-emerald-800 ring-1 ring-emerald-200"><span>✅</span><span>{{ session('ok') }}</span></div>
@endif
@if (session('info'))
    <div role="status" class="mb-5 flex items-start gap-3 rounded-xl bg-sky-50 px-4 py-3 font-semibold text-sky-800 ring-1 ring-sky-200"><span>ℹ️</span><span>{{ session('info') }}</span></div>
@endif

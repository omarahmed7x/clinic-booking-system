@php
    $styles = [
        'pending' => 'bg-amber-50 text-amber-700 ring-1 ring-amber-200',
        'confirmed' => 'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-200',
        'cancelled' => 'bg-rose-50 text-rose-600 ring-1 ring-rose-200',
        'completed' => 'bg-brand-50 text-brand-700 ring-1 ring-brand-200',
        'rejected' => 'bg-rose-50 text-rose-600 ring-1 ring-rose-200',
        'no_show' => 'bg-slate-100 text-slate-600 ring-1 ring-slate-300',
    ];
    $dots = [
        'pending' => 'bg-amber-500',
        'confirmed' => 'bg-emerald-500',
        'cancelled' => 'bg-rose-500',
        'completed' => 'bg-brand-500',
        'rejected' => 'bg-rose-500',
        'no_show' => 'bg-slate-400',
    ];
@endphp
<span class="badge {{ $styles[$status] ?? 'bg-slate-100 text-slate-600 ring-1 ring-slate-200' }}">
    <span class="h-1.5 w-1.5 rounded-full {{ $dots[$status] ?? 'bg-slate-400' }}"></span>
    {{ $label }}
</span>

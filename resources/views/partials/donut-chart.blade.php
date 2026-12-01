@php
    // دونات SVG لتوزيع الحالات. $byStatus: [status => count]
    $colors = ['pending' => '#f59e0b', 'confirmed' => '#2558eb', 'completed' => '#10b981', 'cancelled' => '#94a3b8', 'rejected' => '#f43f5e', 'no_show' => '#fb923c'];
    $total = max(0, array_sum($byStatus));
    $offset = 25; // بداية من أعلى الدائرة
@endphp
<div class="flex items-center gap-5">
    <svg viewBox="0 0 42 42" class="h-36 w-36 shrink-0" role="img" aria-label="توزيع الحالات">
        <circle cx="21" cy="21" r="15.9155" fill="none" stroke="#e6ebf4" stroke-width="5" class="dark:stroke-navy-700" />
        @if ($total)
            @foreach ($colors as $key => $color)
                @php
                    $c = (int) ($byStatus[$key] ?? 0);
                    if (! $c) continue;
                    $pct = $c / $total * 100;
                @endphp
                <circle cx="21" cy="21" r="15.9155" fill="none" stroke="{{ $color }}" stroke-width="5"
                    stroke-dasharray="{{ round($pct, 2) }} {{ round(100 - $pct, 2) }}" stroke-dashoffset="{{ round($offset, 2) }}" stroke-linecap="butt">
                    <title>{{ \App\Models\Appointment::STATUS_LABELS[$key] }}: {{ $c }}</title>
                </circle>
                @php $offset -= $pct; @endphp
            @endforeach
        @endif
        <text x="21" y="20" text-anchor="middle" class="chart-value" style="font-size: 8px;">{{ $total }}</text>
        <text x="21" y="26.5" text-anchor="middle" class="chart-tick" style="font-size: 3.4px;">حجز</text>
    </svg>
    <ul class="flex-1 space-y-1.5 text-sm">
        @foreach ($colors as $key => $color)
            <li class="flex items-center justify-between gap-2">
                <span class="flex items-center gap-2"><span class="h-2.5 w-2.5 rounded-full" style="background: {{ $color }}"></span>{{ \App\Models\Appointment::STATUS_LABELS[$key] }}</span>
                <b>{{ (int) ($byStatus[$key] ?? 0) }}</b>
            </li>
        @endforeach
    </ul>
</div>

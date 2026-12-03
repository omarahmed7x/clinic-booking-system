@php
    // رسم بياني SVG للحجوزات في 7 أيام (بدون مكتبات خارجية) — نسخة v30: شبكة أوضح، أعمدة متدرّجة، تمييز النهاردة
    $W = 640; $H = 230; $padX = 26; $padTop = 34; $padBottom = 44;
    $plotH = $H - $padTop - $padBottom;
    $max = max(1, (int) $days->max('count'));
    // سقف "مريح" للرسم: أقرب رقم يخلي الأعمدة مش لازقة في السقف
    $top = $max <= 4 ? 4 : (int) (ceil($max / 4) * 4);
    $n = $days->count();
    $bw = 44;
    $gap = ($W - 2 * $padX - $n * $bw) / max(1, $n - 1);
    $todayLabel = now()->format('j/n');
    $lines = [0, 0.25, 0.5, 0.75, 1];
@endphp
<div dir="ltr" class="w-full">
<svg viewBox="0 0 {{ $W }} {{ $H }}" class="w-full" role="img" aria-label="رسم بياني لعدد الحجوزات في الأيام الجاية">
    <defs>
        <linearGradient id="barGrad" x1="0" y1="1" x2="0" y2="0">
            <stop offset="0%" stop-color="#1d45d8" />
            <stop offset="100%" stop-color="#38bdf8" />
        </linearGradient>
        <linearGradient id="barGradToday" x1="0" y1="1" x2="0" y2="0">
            <stop offset="0%" stop-color="#0e7490" />
            <stop offset="100%" stop-color="#22d3ee" />
        </linearGradient>
    </defs>

    @foreach ($lines as $f)
        @php $y = $padTop + $plotH - $f * $plotH; @endphp
        <line x1="{{ $padX }}" y1="{{ $y }}" x2="{{ $W - $padX }}" y2="{{ $y }}"
              class="{{ $f === 0 ? 'chart-axis' : 'chart-grid' }}" @if ($f > 0) stroke-dasharray="3 6" @endif />
        @if ($f > 0)
            <text x="{{ $padX - 8 }}" y="{{ $y + 3.5 }}" text-anchor="end" class="chart-tick chart-tick-xs">{{ (int) round($top * $f) }}</text>
        @endif
    @endforeach

    @foreach ($days as $i => $d)
        @php
            $count = (int) $d['count'];
            $h = max($count > 0 ? 10 : 3, (int) round($count / $top * $plotH));
            $x = $W - $padX - ($i + 1) * $bw - $i * $gap;
            $y = $padTop + $plotH - $h;
            $isToday = $d['date'] === $todayLabel;
        @endphp
        @if ($isToday)
            <rect x="{{ $x - 6 }}" y="{{ $padTop - 10 }}" width="{{ $bw + 12 }}" height="{{ $plotH + 10 }}" rx="12" class="chart-today-bg" />
        @endif
        <rect x="{{ $x }}" y="{{ $y }}" width="{{ $bw }}" height="{{ $h }}" rx="9"
              fill="url(#{{ $isToday ? 'barGradToday' : 'barGrad' }})" opacity="{{ $count ? '1' : '0.22' }}">
            <title>{{ $d['label'] }} — {{ $count }} {{ $count === 1 ? 'حجز' : 'حجوزات' }}</title>
        </rect>
        <text x="{{ $x + $bw / 2 }}" y="{{ $y - 8 }}" text-anchor="middle" class="chart-value">{{ $count }}</text>
        <text x="{{ $x + $bw / 2 }}" y="{{ $H - 20 }}" text-anchor="middle" class="chart-label {{ $isToday ? 'chart-label-today' : '' }}"><tspan x="{{ $x + $bw / 2 }}">{{ $d['day'] }}</tspan><tspan x="{{ $x + $bw / 2 }}" dy="12" class="chart-label-date">{{ $d['date'] }}</tspan></text>
    @endforeach
</svg>
</div>

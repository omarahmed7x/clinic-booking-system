@php
    // رسم بياني SVG احترافي لعدد الحجوزات في 7 أيام (بدون مكتبات خارجية)
    $W = 560; $H = 190; $padX = 18; $padTop = 26; $padBottom = 30;
    $plotH = $H - $padTop - $padBottom;
    $max = max(1, $days->max('count'));
    $n = $days->count();
    $bw = 46;
    $gap = ($W - 2 * $padX - $n * $bw) / max(1, $n - 1);
    $lines = [0, 0.5, 1];
@endphp
<div dir="ltr">
<svg viewBox="0 0 {{ $W }} {{ $H }}" class="w-full" role="img" aria-label="رسم بياني للحجوزات">
    <defs>
        <linearGradient id="barGrad" x1="0" y1="1" x2="0" y2="0">
            <stop offset="0%" stop-color="#2558eb" />
            <stop offset="100%" stop-color="#22d3ee" />
        </linearGradient>
    </defs>
    @foreach ($lines as $f)
        @php $y = $padTop + $plotH - $f * $plotH; @endphp
        <line x1="{{ $padX }}" y1="{{ $y }}" x2="{{ $W - $padX }}" y2="{{ $y }}" class="{{ $f === 0 ? 'chart-axis' : 'chart-grid' }}" @if($f > 0) stroke-dasharray="4 5" @endif />
    @endforeach
    @foreach ($days as $i => $d)
        @php
            $h = max($d['count'] > 0 ? 8 : 3, round($d['count'] / $max * $plotH));
            $x = $W - $padX - ($i + 1) * $bw - $i * $gap;
            $y = $padTop + $plotH - $h;
        @endphp
        <rect x="{{ $x }}" y="{{ $y }}" width="{{ $bw }}" height="{{ $h }}" rx="7" fill="url(#barGrad)" opacity="{{ $d['count'] ? '1' : '0.25' }}">
            <title>{{ $d['label'] }}: {{ $d['count'] }}</title>
        </rect>
        <text x="{{ $x + $bw / 2 }}" y="{{ $y - 7 }}" text-anchor="middle" class="chart-value">{{ $d['count'] }}</text>
        <text x="{{ $x + $bw / 2 }}" y="{{ $H - 9 }}" text-anchor="middle" class="chart-label">{{ $d['label'] }}</text>
    @endforeach
</svg>
</div>

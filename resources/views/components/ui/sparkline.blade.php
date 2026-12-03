@props(['values' => [], 'color' => '#5fd38a', 'highlight' => null, 'class' => 'w-full h-9'])
@php
    // Sparkline SVG server-side: tanpa JS, ringan untuk kartu ringkasan
    $v = array_values(array_map('floatval', $values));
    $n = count($v);
    $min = $n ? min($v) : 0; $max = $n ? max($v) : 1; $span = ($max - $min) ?: 1;
    $pts = [];
    foreach ($v as $i => $y) { $pts[] = [round($i / max($n - 1, 1) * 100, 2), round(28 - ($y - $min) / $span * 24, 2)]; }
    $line = collect($pts)->map(fn($p) => $p[0].','.$p[1])->join(' ');
    $id = 'sg'.substr(md5($line.$color), 0, 8);
    $hi = $highlight !== null && isset($pts[$highlight]) ? $pts[$highlight] : null;
@endphp
@if($n > 1)
<svg {{ $attributes->merge(['class' => $class]) }} viewBox="0 0 100 32" preserveAspectRatio="none" aria-hidden="true">
    <defs><linearGradient id="{{ $id }}" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="{{ $color }}" stop-opacity=".35"/><stop offset="1" stop-color="{{ $color }}" stop-opacity="0"/></linearGradient></defs>
    <polygon points="0,32 {{ $line }} 100,32" fill="url(#{{ $id }})"/>
    <polyline points="{{ $line }}" fill="none" stroke="{{ $color }}" stroke-width="1.6" vector-effect="non-scaling-stroke" stroke-linejoin="round" stroke-linecap="round"/>
    @if($hi)<circle cx="{{ $hi[0] }}" cy="{{ $hi[1] }}" r="2.2" fill="{{ $color }}" vector-effect="non-scaling-stroke"/>@endif
</svg>
@endif

@props(['zone', 'score' => null])
@php
    $cls = \App\Models\RiskScore::badgeClass($zone);
    $icon = match ($zone) { 'Sangat Tinggi', 'Tinggi' => 'alert', 'Sedang' => 'warning', default => 'check' };
@endphp
<span {{ $attributes->merge(['class' => "badge $cls"]) }}><x-ui.icon :name="$icon" stroke="2.2" class="" />{{ $zone }}@if($score !== null)<span class="opacity-75 font-medium">· {{ round($score) }}</span>@endif</span>

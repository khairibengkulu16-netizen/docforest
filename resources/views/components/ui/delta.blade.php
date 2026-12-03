@props(['value', 'suffix' => '%'])
{{-- naik = risiko bertambah (merah), turun = membaik (hijau) --}}
@if($value !== null)
<span class="delta {{ $value > 0 ? 'up' : ($value < 0 ? 'down' : 'flat') }}">@if($value != 0)<x-ui.icon :name="$value > 0 ? 'arrow-up' : 'arrow-down'" class="w-3 h-3" stroke="2.4" />@endif{{ abs($value) }}{{ $suffix }}</span>
@endif

@props(['label', 'icon' => null])
<div {{ $attributes->merge(['class' => 'field']) }}>
    <label>@if($icon)<x-ui.icon :name="$icon" />@endif{{ $label }}</label>
    {{ $slot }}
</div>

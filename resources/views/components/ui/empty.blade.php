@props(['icon' => 'info', 'title', 'text' => null])
<div {{ $attributes->merge(['class' => 'empty']) }}>
    <span class="empty-icon"><x-ui.icon :name="$icon" class="w-6 h-6" /></span>
    <p class="font-semibold mt-2">{{ $title }}</p>
    @if($text)<p class="text-sm muted max-w-sm">{{ $text }}</p>@endif
    {{ $slot }}
</div>

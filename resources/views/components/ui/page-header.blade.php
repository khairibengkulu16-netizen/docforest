@props(['title', 'subtitle' => null, 'eyebrow' => null])
<div class="flex flex-col md:flex-row md:items-end justify-between gap-4 mb-5 stagger">
    <div class="max-w-3xl">
        @if($eyebrow)<div class="eyebrow mb-1.5">{{ $eyebrow }}</div>@endif
        <h1 class="text-[24px] sm:text-[28px] lg:text-[32px] font-bold leading-tight tracking-[-0.03em]">{{ $title }}</h1>
        @if($subtitle)<p class="text-[14px] sm:text-[15px] text-[#cfe0da] mt-1.5">{{ $subtitle }}</p>@endif
    </div>
    @if(trim($slot))<div class="flex flex-wrap items-center gap-2 md:shrink-0">{{ $slot }}</div>@endif
</div>

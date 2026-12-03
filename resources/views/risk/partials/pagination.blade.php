<div class="flex flex-col sm:flex-row items-center justify-between gap-3 px-5 py-4 border-t border-white/5">
    <span class="text-sm muted">Menampilkan <b class="text-white num">{{ $paginator->firstItem() ?? 0 }}–{{ $paginator->lastItem() ?? 0 }}</b> dari <b class="text-white num">{{ number_format($paginator->total(), 0, ',', '.') }}</b> data</span>
    @if($paginator->lastPage() > 1)
        @php
            $cur = $paginator->currentPage();
            $from = max(1, min($cur - 2, $paginator->lastPage() - 4));
            $to = min($paginator->lastPage(), $from + 4);
        @endphp
        <nav class="flex items-center gap-1.5" aria-label="Halaman">
            <a class="page-link {{ $cur === 1 ? 'opacity-40 pointer-events-none' : '' }}" href="{{ $paginator->previousPageUrl() }}" aria-label="Sebelumnya"><x-ui.icon name="chevron-left" class="w-4 h-4" /></a>
            @if($from > 1)<a class="page-link" href="{{ $paginator->url(1) }}">1</a>@if($from > 2)<span class="muted px-1">…</span>@endif @endif
            @for($p = $from; $p <= $to; $p++)
                <a class="page-link num {{ $p === $cur ? 'active' : '' }}" href="{{ $paginator->url($p) }}" @if($p === $cur) aria-current="page" @endif>{{ $p }}</a>
            @endfor
            @if($to < $paginator->lastPage())@if($to < $paginator->lastPage() - 1)<span class="muted px-1">…</span>@endif<a class="page-link num" href="{{ $paginator->url($paginator->lastPage()) }}">{{ $paginator->lastPage() }}</a>@endif
            <a class="page-link {{ $cur === $paginator->lastPage() ? 'opacity-40 pointer-events-none' : '' }}" href="{{ $paginator->nextPageUrl() }}" aria-label="Berikutnya"><x-ui.icon name="chevron-right" class="w-4 h-4" /></a>
        </nav>
    @endif
</div>

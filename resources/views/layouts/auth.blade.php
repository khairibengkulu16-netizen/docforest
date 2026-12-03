<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $pageTitle ?? 'Masuk' }} · SPATIO</title>
    <meta name="description" content="SPATIO — pemetaan risiko konflik manusia–satwa liar Sumatra berbasis data spasial-temporal dan machine learning.">
    <meta name="theme-color" content="#04150f">
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <script src="https://cdn.tailwindcss.com/3.4.16"></script>
    <script defer src="https://unpkg.com/alpinejs@3.14.1/dist/cdn.min.js"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/spatio.css') }}?v={{ @filemtime(public_path('css/spatio.css')) }}">
</head>
<body class="app-bg">
@php
    // ponytail: ringkasan data untuk panel kiri; aman bila tabel belum ada
    try {
        $stats = [
            [number_format(\DB::table('risk_cells')->count(), 0, ',', '.'), 'sel grid dipantau'],
            [number_format(\App\Models\ConflictIncident::count(), 0, ',', '.'), 'catatan interaksi'],
            ['8', 'provinsi Sumatra'],
        ];
    } catch (\Throwable) { $stats = []; }
@endphp
<div class="min-h-[100dvh] grid lg:grid-cols-[1.1fr_1fr]">
    <aside class="relative hidden lg:flex flex-col justify-between p-12 overflow-hidden border-r border-white/5">
        <div class="absolute inset-0 bg-[url('{{ asset('img/hutan-kerinci.jpg') }}')] bg-cover bg-center"></div>
        <div class="absolute inset-0 bg-[radial-gradient(800px_500px_at_20%_20%,rgba(95,211,138,.18),transparent_60%)]"></div>
        <div class="absolute inset-x-0 bottom-0 h-2/3 bg-gradient-to-t from-[#04150f] via-[#04150f]/85 to-transparent"></div>

        <a href="{{ route('login') }}" class="relative flex items-center gap-3">
            <svg viewBox="0 0 48 56" class="w-11 h-14 text-[#5fd38a] drop-shadow-[0_0_16px_rgba(95,211,138,.45)]" fill="currentColor" aria-hidden="true"><path d="M24 2 11 18h6L8 29h8L6 41h14v6h8v-6h14L32 29h8l-9-11h6L24 2Z"/><path d="M10 51c5-3 9-3 14 0s9 3 14 0" stroke="currentColor" stroke-width="3" fill="none" stroke-linecap="round"/></svg>
            <span class="font-extrabold text-[28px] tracking-[-0.03em]">SPATIO</span>
        </a>

        <div class="relative max-w-xl stagger">
            <div class="eyebrow">Sistem pemetaan risiko konflik satwa</div>
            <h1 class="text-[40px] leading-[1.08] font-bold tracking-[-0.035em] mt-3">Lihat lebih awal di mana manusia dan satwa liar akan bertemu.</h1>
            <p class="text-[#cfe0da] mt-4 leading-relaxed max-w-[52ch]">Machine learning spasial-temporal untuk gajah, harimau, beruang madu, tapir, dan orangutan Sumatra — membantu prioritas patroli dan mitigasi.</p>
            @if($stats)
                <div class="grid grid-cols-3 gap-3 mt-8">
                    @foreach($stats as [$v, $l])
                        <div class="glass !rounded-2xl p-4"><div class="text-2xl font-bold num">{{ $v }}</div><div class="text-xs muted mt-0.5">{{ $l }}</div></div>
                    @endforeach
                </div>
            @endif
        </div>
        <p class="relative text-xs muted leading-relaxed">Data: GBIF · OpenStreetMap · NASA POWER · geoBoundaries<span class="photo-credit block mt-1"><a href="https://commons.wikimedia.org/wiki/File:Panorama_Bukit_Tapan_Taman_Nasional_Kerinci_Seblat.jpg" target="_blank" rel="noopener">Foto: Panorama Bukit Tapan, TN Kerinci Seblat</a> oleh Rico Yuliyanto · <a href="https://creativecommons.org/licenses/by-sa/4.0/" target="_blank" rel="noopener">CC BY-SA 4.0</a></span></p>
    </aside>

    <main class="flex items-center justify-center p-6 sm:p-10">
        <div class="w-full max-w-[420px] stagger">
            <div class="lg:hidden flex items-center gap-2 mb-8"><svg viewBox="0 0 48 56" class="w-9 h-11 text-[#5fd38a]" fill="currentColor" aria-hidden="true"><path d="M24 2 11 18h6L8 29h8L6 41h14v6h8v-6h14L32 29h8l-9-11h6L24 2Z"/></svg><span class="font-extrabold text-2xl">SPATIO</span></div>
            @if(session('status'))
                <div class="glass !rounded-xl p-3.5 mb-5 text-sm flex gap-2.5 !border-[#5fd38a]/40"><x-ui.icon name="check" class="w-5 h-5 green flex-none" />{{ session('status') }}</div>
            @endif
            @yield('content')
        </div>
    </main>
</div>
</body>
</html>

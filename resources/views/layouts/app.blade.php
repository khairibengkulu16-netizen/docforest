<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $pageTitle ?? ([
        'documents.index' => 'Dokumen Instansi', 'documents.personal' => 'Dokumen Saya', 'documents.create' => 'Upload Dokumen',
        'documents.show' => 'Pratinjau Dokumen', 'documents.edit' => 'Ubah Dokumen', 'admin.users' => 'Manajemen User',
        'admin.approvals' => 'Persetujuan Akses', 'admin.documents' => 'Semua Dokumen', 'notifications.index' => 'Notifikasi',
    ][Route::currentRouteName()] ?? 'SPATIO') }} · SPATIO</title>
    <meta name="description" content="SPATIO — pemetaan risiko konflik manusia–satwa liar Sumatra berbasis data spasial-temporal dan machine learning.">
    <meta name="theme-color" content="#04150f">
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">

    <script src="https://cdn.tailwindcss.com/3.4.16"></script>
    <script defer src="https://unpkg.com/alpinejs@3.14.1/dist/cdn.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" crossorigin="" />
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" crossorigin=""></script>
    <script src="https://unpkg.com/leaflet.heat@0.2.0/dist/leaflet-heat.js"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/spatio.css') }}?v={{ @filemtime(public_path('css/spatio.css')) }}">
    @stack('head')
</head>
<body class="app-bg">
<a href="#konten" class="skip-link">Lewati ke konten</a>
@php
    $currentRoute = Route::currentRouteName() ?? '';
    $me = auth()->user();
    $unreadCount = $me ? $me->notificationsApp()->where('is_read', false)->count() : 0;
    $latestNotes = $me ? $me->notificationsApp()->latest()->take(5)->get() : collect();
    $nav = [
        ['home', 'Dashboard', 'home', ['home']],
        ['risk.map', 'Peta Risiko', 'map-pin', ['risk.map']],
        ['risk.analytics', 'Analitik', 'chart', ['risk.analytics']],
        ['risk.prediction', 'Prediksi ML', 'brain', ['risk.prediction']],
        ['incidents.index', 'Data', 'database', ['incidents.']],
        ['risk.reports', 'Laporan', 'report', ['risk.reports', 'reports.']],
        ['documents.index', 'Dokumen', 'folder', ['documents.']],
    ];
    if ($me?->role === 'admin') {
        $nav[] = ['admin.users', 'Admin', 'admin', ['admin.']];
    }
@endphp

<div x-data="{mobileOpen:false}" @keydown.escape.window="mobileOpen=false" class="min-h-screen">
    @auth
    <div x-show="mobileOpen" x-cloak x-transition.opacity @click="mobileOpen=false" class="fixed inset-0 bg-black/70 backdrop-blur-[2px] z-40 lg:hidden"></div>

    <aside :class="mobileOpen ? 'translate-x-0 shadow-[20px_0_60px_rgba(0,0,0,.6)]' : '-translate-x-full'" class="sidebar fixed left-0 top-0 h-[100dvh] w-[270px] lg:w-[250px] z-50 overflow-y-auto flex flex-col transition-transform duration-300 ease-out lg:!translate-x-0 lg:!shadow-none" aria-label="Navigasi utama">
        <a href="{{ route('home') }}" class="flex items-start gap-3 px-5 pt-6 pb-6">
            <svg viewBox="0 0 48 56" class="w-11 h-14 flex-none text-[#5fd38a] drop-shadow-[0_0_14px_rgba(95,211,138,.35)]" fill="currentColor" aria-hidden="true"><path d="M24 2 11 18h6L8 29h8L6 41h14v6h8v-6h14L32 29h8l-9-11h6L24 2Z"/><path d="M10 51c5-3 9-3 14 0s9 3 14 0" stroke="currentColor" stroke-width="3" fill="none" stroke-linecap="round"/></svg>
            <div class="brand-text min-w-0">
                <div class="font-extrabold text-[25px] leading-none tracking-[-0.03em]">SPATIO</div>
                <div class="text-[10.5px] leading-snug text-[#bcd3cb] mt-1.5">Spatio-Temporal Machine Learning for Human-Wildlife Conflict Risk Mapping in Tropical Forest Landscapes</div>
            </div>
        </a>

        <nav class="px-3 flex-1">
            @foreach($nav as [$route, $label, $icon, $prefixes])
                @php $active = collect($prefixes)->contains(fn($p) => $currentRoute === $p || str_starts_with($currentRoute, $p)); @endphp
                <a href="{{ route($route) }}" class="sidebar-link {{ $active ? 'active' : '' }}" @if($active) aria-current="page" @endif>
                    <x-ui.icon :name="$icon" />
                    <span class="nav-text">{{ $label }}@if($active && $route==='incidents.index')<span class="block text-[11px] text-[#bcd3cb] font-normal -mt-0.5">{{ $me?->name }}</span>@endif</span>
                </a>
            @endforeach
        </nav>

        <div class="px-3 pb-5 pt-3 border-t border-white/5 mx-3">
            <a href="{{ route('profile.edit') }}" class="sidebar-link {{ $currentRoute==='profile.edit'?'active':'' }}"><x-ui.icon name="settings" /><span class="nav-text">Pengaturan</span></a>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button class="sidebar-link w-full text-left"><x-ui.icon name="logout" /><span class="nav-text">Logout</span></button>
            </form>
        </div>
    </aside>
    @endauth

    <main class="main-wrap {{ $me ? 'lg:ml-[250px]' : '' }} min-h-screen forest-top">
        @auth
        <header class="h-16 sm:h-[80px] px-3 sm:px-6 lg:px-8 flex items-center gap-2 sm:gap-4 sticky top-0 z-30 bg-[#04150f]/35 backdrop-blur-md border-b border-white/[.04]">
            <button @click="mobileOpen=true" class="lg:hidden icon-btn !w-10 !h-10 flex-none" aria-label="Buka menu" :aria-expanded="mobileOpen"><x-ui.icon name="menu" class="w-6 h-6" /></button>
            <form action="{{ route('incidents.index') }}" class="flex-1 min-w-0 max-w-[540px] relative" role="search" x-data="globalSearch()" @submit="if(active >= 0 && items[active]){ $event.preventDefault(); go(items[active]) }"
                  @keydown.window.slash="if(!['INPUT','TEXTAREA','SELECT'].includes(document.activeElement.tagName)){ $event.preventDefault(); $refs.q.focus() }" @click.outside="open=false">
                <label class="flex items-center gap-2.5 sm:gap-3 rounded-2xl border border-[#2c8a5c]/60 bg-[#05221a]/80 px-3 sm:px-4 h-10 sm:h-11 transition focus-within:border-[#5fd38a] focus-within:shadow-[0_0_0_3px_rgba(95,211,138,.12)]">
                    <x-ui.icon name="search" class="w-[18px] h-[18px] text-[#cfe0da]" />
                    <input x-ref="q" name="q" x-model="q" @input.debounce.250ms="fetchItems()" @focus="q.length >= 2 && (open = true)"
                           @keydown.arrow-down.prevent="move(1)" @keydown.arrow-up.prevent="move(-1)" @keydown.escape="open=false; $refs.q.blur()"
                           placeholder="Cari lokasi, satwa, kabupaten…" aria-label="Cari lokasi, satwa, atau kabupaten" autocomplete="off"
                           role="combobox" :aria-expanded="open" aria-controls="search-results" class="bg-transparent outline-none flex-1 min-w-0 w-full text-[14.5px] placeholder:text-[#a9c2b9]">
                    <svg x-show="loading" x-cloak class="w-4 h-4 animate-spin muted" viewBox="0 0 24 24" fill="none"><circle cx="12" cy="12" r="9" stroke="currentColor" stroke-opacity=".3" stroke-width="3"/><path d="M21 12a9 9 0 0 0-9-9" stroke="currentColor" stroke-width="3" stroke-linecap="round"/></svg>
                    <span class="kbd hidden md:inline" x-show="!q">/</span>
                </label>
                <div x-show="open" x-cloak x-transition.opacity.duration.150ms id="search-results" role="listbox"
                     class="absolute left-0 right-0 mt-2 glass menu-solid !rounded-2xl p-2 z-50 max-h-[70vh] overflow-y-auto">
                    <template x-for="(it, idx) in items" :key="idx">
                        <div>
                            <div x-show="idx === 0 || items[idx-1].group !== it.group" class="px-3 pt-2 pb-1 text-[11px] font-semibold muted" x-text="it.group"></div>
                            <a :href="it.url" @mouseenter="active = idx" role="option" :aria-selected="active === idx"
                               class="flex items-center gap-3 px-3 py-2 rounded-xl transition" :class="active === idx ? 'bg-[#22a052]/20' : 'hover:bg-white/5'">
                                <span class="w-8 h-8 rounded-[10px] bg-white/5 flex items-center justify-center green flex-none"><template x-if="it.icon==='area'"><x-ui.icon name="area" class="w-[18px] h-[18px]" /></template><template x-if="it.icon==='tree'"><x-ui.icon name="tree" class="w-[18px] h-[18px]" /></template><template x-if="it.icon==='paw'"><x-ui.icon name="paw" class="w-[18px] h-[18px]" /></template><template x-if="it.icon==='map-pin'"><x-ui.icon name="map-pin" class="w-[18px] h-[18px]" /></template></span>
                                <span class="flex-1 min-w-0"><span class="block text-sm font-medium truncate" x-text="it.title"></span><span class="block text-xs muted truncate" x-text="it.subtitle"></span></span>
                                <span x-show="it.zone" class="badge !text-[11px]" :class="['Tinggi','Sangat Tinggi'].includes(it.zone) ? 'badge-high' : (it.zone === 'Sedang' ? 'badge-mid' : 'badge-low')" x-text="it.zone"></span>
                            </a>
                        </div>
                    </template>
                    <template x-if="loading && items.length === 0">
                        <div class="p-1 space-y-1.5">@for($i = 0; $i < 3; $i++)<div class="flex items-center gap-3 px-2 py-2"><div class="skel w-8 h-8 !rounded-[10px]"></div><div class="flex-1 space-y-1.5"><div class="skel h-3 w-2/3"></div><div class="skel h-2.5 w-1/3"></div></div></div>@endfor</div>
                    </template>
                    <p x-show="!loading && items.length === 0" class="px-3 py-5 text-sm muted text-center">Tidak ada hasil untuk “<span x-text="q"></span>”.</p>
                    <button type="button" x-show="q.length >= 2" @click="$el.closest('form').submit()" class="w-full mt-1 flex items-center gap-2 px-3 py-2.5 rounded-xl text-sm green hover:bg-white/5 border-t border-white/5">
                        <x-ui.icon name="search" class="w-4 h-4" /><span>Cari “<span x-text="q"></span>” di semua data konflik</span><x-ui.icon name="arrow-right" class="w-4 h-4 ml-auto" /></button>
                </div>
            </form>
            <div class="hidden md:block flex-1"></div>

            <div class="relative" x-data="{open:false}">
                <button @click="open=!open" @click.outside="open=false" class="icon-btn !w-11 !h-11 relative" aria-label="Notifikasi ({{ $unreadCount }} belum dibaca)">
                    <x-ui.icon name="bell" class="w-6 h-6" />
                    @if($unreadCount>0)<span class="absolute top-1.5 right-1.5 min-w-[17px] h-[17px] px-1 rounded-full bg-[#e5484d] text-[10px] font-bold flex items-center justify-center border-2 border-[#04150f]">{{ min($unreadCount, 9) }}</span>@endif
                </button>
                <div x-show="open" x-cloak x-transition.origin.top.right class="fixed sm:absolute left-3 right-3 sm:left-auto sm:right-0 top-16 sm:top-auto mt-2 sm:w-[340px] glass menu-solid !rounded-2xl p-2 z-50">
                    <div class="flex items-center justify-between px-3 py-2"><span class="font-semibold">Notifikasi</span><a href="{{ route('notifications.index') }}" class="text-xs green">Lihat semua</a></div>
                    @forelse($latestNotes as $n)
                        <a href="{{ route('notifications.index') }}" class="flex gap-3 px-3 py-2.5 rounded-xl hover:bg-white/5">
                            <span class="mt-1.5 w-2 h-2 rounded-full flex-none {{ $n->is_read ? 'bg-white/20' : 'bg-[#5fd38a] shadow-[0_0_8px_#5fd38a]' }}"></span>
                            <span class="text-sm"><span class="{{ $n->is_read ? 'muted' : '' }}">{{ \Illuminate\Support\Str::limit($n->message, 90) }}</span><span class="block text-xs muted mt-0.5">{{ $n->created_at->diffForHumans() }}</span></span>
                        </a>
                    @empty
                        <p class="px-3 py-6 text-sm muted text-center">Belum ada notifikasi.</p>
                    @endforelse
                </div>
            </div>

            <div class="relative" x-data="{open:false}">
                <button @click="open=!open" @click.outside="open=false" class="flex items-center gap-3 rounded-2xl pl-1 pr-2 py-1 hover:bg-white/5 transition" aria-haspopup="menu">
                    <img class="avatar" src="https://ui-avatars.com/api/?name={{ urlencode($me->name) }}&background=1f7a45&color=fff&bold=true" alt="Foto profil {{ $me->name }}">
                    <span class="text-left hidden sm:block"><span class="block text-[14.5px] font-semibold leading-tight">{{ $me->name }}</span><span class="block text-[13px] muted">{{ $me->role === 'admin' ? 'Administrator' : 'Operator' }}</span></span>
                    <x-ui.icon name="chevron-down" class="w-4 h-4 muted" />
                </button>
                <div x-show="open" x-cloak x-transition.origin.top.right class="absolute right-0 mt-2 w-52 glass menu-solid !rounded-2xl p-1.5 text-sm z-50" role="menu">
                    <a href="{{ route('profile.edit') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-xl hover:bg-white/5" role="menuitem"><x-ui.icon name="user" class="w-4 h-4" />Profil & Pengaturan</a>
                    <a href="{{ route('documents.personal') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-xl hover:bg-white/5" role="menuitem"><x-ui.icon name="folder" class="w-4 h-4" />Dokumen Saya</a>
                    <form method="POST" action="{{ route('logout') }}">@csrf<button class="w-full flex items-center gap-2.5 px-3 py-2 rounded-xl hover:bg-white/5 text-[#ff8f86]" role="menuitem"><x-ui.icon name="logout" class="w-4 h-4" />Logout</button></form>
                </div>
            </div>
        </header>
        @endauth

        <div id="konten" class="content-pad px-6 lg:px-8 pb-12 pt-4 max-w-[1680px]">
            @php
                $subnav = str_starts_with($currentRoute, 'documents.')
                    ? ['documents.index' => 'Dokumen Instansi', 'documents.personal' => 'Dokumen Saya', 'documents.create' => 'Upload Dokumen']
                    : (str_starts_with($currentRoute, 'admin.') ? ['admin.users' => 'Manajemen User', 'admin.approvals' => 'Persetujuan Akses', 'admin.documents' => 'Semua Dokumen'] : []);
            @endphp
            @if($subnav)
                <div class="glass px-2 mb-5 flex overflow-x-auto">
                    @foreach($subnav as $r => $label)<a href="{{ route($r) }}" class="tab {{ $currentRoute === $r ? 'active' : '' }}">{{ $label }}</a>@endforeach
                </div>
            @endif
            <div id="page-content">@yield('content')</div>
            {{-- kerangka berkilau yang menggantikan konten selama pindah halaman --}}
            <div id="page-skel" aria-hidden="true">
                <div class="skel h-8 w-64 max-w-[70%] mb-3"></div>
                <div class="skel h-4 w-[28rem] max-w-[90%] mb-6"></div>
                <div class="grid grid-cols-2 xl:grid-cols-4 gap-3 mb-4">@for($i = 0; $i < 4; $i++)<div class="skel h-[120px] !rounded-2xl"></div>@endfor</div>
                <div class="grid grid-cols-1 xl:grid-cols-[1.3fr_1fr] gap-4">
                    <div class="skel h-[380px] !rounded-2xl"></div>
                    <div class="grid gap-4"><div class="skel h-[180px] !rounded-2xl"></div><div class="skel h-[180px] !rounded-2xl"></div></div>
                </div>
            </div>
            <footer class="photo-credit mt-10 pt-4 border-t border-white/5">SPATIO · <a href="https://commons.wikimedia.org/wiki/File:Panorama_Bukit_Tapan_Taman_Nasional_Kerinci_Seblat.jpg" target="_blank" rel="noopener">Foto: Panorama Bukit Tapan, TN Kerinci Seblat</a> oleh Rico Yuliyanto · <a href="https://creativecommons.org/licenses/by-sa/4.0/" target="_blank" rel="noopener">CC BY-SA 4.0</a></footer>
        </div>
    </main>
</div>

{{-- toast flash --}}
@php $toast = session('status') ? ['ok', session('status')] : (session('error') ? ['err', session('error')] : ($errors->any() ? ['err', $errors->first()] : null)); @endphp
@if($toast)
<div x-data="{show:true}" x-init="setTimeout(()=>show=false, 6000)" x-show="show" x-transition.duration.300ms role="status"
     class="toast fixed top-5 right-5 z-[70] glass !rounded-2xl p-4 pr-10 flex gap-3 items-start {{ $toast[0]==='ok' ? '!border-[#5fd38a]/40' : '!border-[#e5484d]/50' }}">
    <x-ui.icon :name="$toast[0]==='ok' ? 'check' : 'alert'" class="w-5 h-5 flex-none mt-0.5 {{ $toast[0]==='ok' ? 'green' : 'red' }}" />
    <p class="text-sm">{{ $toast[1] }}</p>
    <button @click="show=false" class="absolute top-3 right-3 muted hover:text-white" aria-label="Tutup"><x-ui.icon name="x" class="w-4 h-4" /></button>
</div>
@endif

<script>
    // Utilitas bersama: peta, warna zona, default grafik, efek spotlight kartu
    function globalSearch() {
        return {
            q: @js(request('q', '')), items: [], open: false, loading: false, active: -1, ctrl: null,
            async fetchItems() {
                if (this.q.trim().length < 2) { this.items = []; this.open = false; return; }
                this.ctrl?.abort(); this.ctrl = new AbortController(); this.loading = true; this.open = true; this.items = [];
                try {
                    const r = await fetch('{{ route('search.suggest') }}?q=' + encodeURIComponent(this.q.trim()), {signal: this.ctrl.signal, headers: {Accept: 'application/json'}});
                    this.items = r.ok ? await r.json() : []; this.active = this.items.length ? 0 : -1; this.open = true;
                } catch (e) { if (e.name !== 'AbortError') this.items = []; }
                this.loading = false;
            },
            move(d) { if (!this.open) return; const n = this.items.length; if (n) this.active = (this.active + d + n) % n; },
            go(it) { window.location = it.url; },
        };
    }
    window.SPATIO = {
        zoneColor: z => ({'Sangat Tinggi':'#e5322d','Tinggi':'#f08a24','Sedang':'#f3c51e','Rendah':'#3fbf5f'})[z] || '#3fbf5f',
        baseMap(id, {layersControl = false, ...opts} = {}) {
            const el = document.getElementById(id);
            // scroll halaman tidak dibajak peta: zoom roda mouse aktif setelah peta diklik, mati lagi saat kursor keluar
            // langsung ke posisi akhir bila diberikan (center/zoom) agar tidak memuat tile zoom 6 lalu melompat
            const map = L.map(id, {attributionControl: true, scrollWheelZoom: false, zoomSnap: .25, zoomDelta: .5, wheelPxPerZoomLevel: 110,
                center: [-0.4, 101.2], zoom: 6, ...opts});
            map.on('click focus', () => map.scrollWheelZoom.enable());
            map.on('mouseout blur', () => map.scrollWheelZoom.disable());
            const esri = s => `https://server.arcgisonline.com/ArcGIS/rest/services/${s}/MapServer/tile/{z}/{y}/{x}`;
            const ready = () => el.closest('.map-shell')?.classList.add('is-ready');
            const labels = L.tileLayer(esri('Reference/World_Boundaries_and_Places'), {maxZoom: 17, attribution: 'Esri', opacity: .85});
            const bases = {
                'Satelit': L.layerGroup([L.tileLayer(esri('World_Imagery'), {maxZoom: 17, attribution: 'Esri, Maxar'}).on('load', ready), labels]),
                'Peta Jalan': L.tileLayer(esri('World_Street_Map'), {maxZoom: 17, attribution: 'Esri'}).on('load', ready),
                'Topografi': L.tileLayer(esri('World_Topo_Map'), {maxZoom: 17, attribution: 'Esri'}).on('load', ready),
            };
            bases['Satelit'].addTo(map);
            if (layersControl) L.control.layers(bases, null, {position: 'topright'}).addTo(map);
            setTimeout(() => { map.invalidateSize(); el.closest('.map-shell')?.classList.add('is-ready'); }, 2500);
            setTimeout(() => map.invalidateSize(), 200);
            return map;
        },
        // points: [lat, lng, skor 0-1]; sel rendah (<0.25) dibuang agar sel grid yang rapat tidak saling menumpuk jadi jenuh
        heat(points) {
            return L.heatLayer(points.filter(p => p[2] >= .25), {radius: 12, blur: 15, maxZoom: 7, max: 3, minOpacity: .1,
                gradient: {0.2: '#3fbf5f', 0.4: '#f3c51e', 0.6: '#f08a24', 0.8: '#e5322d'}});
        },
        borders(map, style = {}, onLoad = null) {
            const layer = L.geoJSON(null, {style: {color: '#e8f2ee', weight: .8, opacity: .5, fill: false, ...style},
                onEachFeature: (f, l) => l.bindTooltip(f.properties.nama + ', ' + f.properties.provinsi, {sticky: true})});
            fetch('{{ asset('geo/kabupaten.geojson') }}').then(r => r.ok ? r.json() : null).then(d => { if (d) { layer.addData(d); onLoad?.(layer); } });
            return layer;
        },
    };
    if (window.Chart) {
        Object.assign(Chart.defaults, {color: '#8aa69c', borderColor: 'rgba(158,214,190,.10)'});
        Chart.defaults.font.family = "'Poppins', system-ui, sans-serif";
        Chart.defaults.font.size = 12;
        Object.assign(Chart.defaults.plugins.tooltip, {backgroundColor: 'rgba(7,31,24,.96)', borderColor: 'rgba(158,214,190,.25)', borderWidth: 1,
            padding: 10, cornerRadius: 10, titleColor: '#eef6f2', bodyColor: '#c9dbd4', boxPadding: 4, usePointStyle: true});
        Chart.defaults.animation = {duration: 900, easing: 'easeOutQuart'};
        Chart.register({id: 'ready', afterRender: c => c.canvas.classList.add('chart-ready')});
        Chart.defaults.transitions.active = {animation: {duration: 250}};
        Chart.defaults.elements.line.borderWidth = 2.2;
        Chart.defaults.elements.point.radius = 2.5;
        Chart.defaults.elements.point.hoverRadius = 5;
    }
    document.addEventListener('pointermove', e => {
        const card = e.target.closest?.('.spot');
        if (!card) return;
        const r = card.getBoundingClientRect();
        card.style.setProperty('--mx', (e.clientX - r.left) + 'px');
        card.style.setProperty('--my', (e.clientY - r.top) + 'px');
    }, {passive: true});
</script>
<div id="nav-progress" aria-hidden="true"></div>
<script type="speculationrules">
{"prefetch": [{"where": {"and": [{"href_matches": "/*"}, {"not": {"href_matches": "/logout"}}, {"not": {"href_matches": "/laporan-risiko/ekspor*"}},
    {"not": {"href_matches": "/documents/*/download"}}, {"not": {"selector_matches": "[data-no-prefetch]"}}]}, "eager": "moderate"}]}
</script>
<script>
(() => {
    const bar = document.getElementById('nav-progress');
    let guard;
    const stop = () => { clearTimeout(guard); bar.classList.remove('run'); document.body.classList.remove('is-loading'); };
    const start = () => {
        bar.classList.add('run'); document.body.classList.add('is-loading'); window.scrollTo({top: 0});
        clearTimeout(guard); guard = setTimeout(stop, 10000);   // pengaman: kalau halaman tidak berganti, tampilkan lagi kontennya
    };
    // progress bar saat pindah halaman / kirim form (kecuali unduhan & tab baru)
    document.addEventListener('click', e => {
        const a = e.target.closest('a[href]');
        if (!a || e.defaultPrevented || e.metaKey || e.ctrlKey || e.shiftKey || a.target === '_blank' || a.hasAttribute('download')) return;
        const url = new URL(a.href, location.href);
        if (url.origin !== location.origin || url.hash && url.pathname === location.pathname || /ekspor|download|javascript:/.test(a.href)) return;
        start();
    });
    document.addEventListener('submit', e => {
        const f = e.target;
        if (e.defaultPrevented) return;
        // form filter (GET): jangan kirim kolom kosong agar URL bersih (?species=gajah, bukan ?provinsi=&tahun=...)
        if (f.method.toLowerCase() === 'get') {
            f.querySelectorAll('[name]').forEach(el => { if (el.value === '') { el.disabled = true; setTimeout(() => el.disabled = false); } });
            if (/ekspor/.test(f.action)) return;
        }
        start();
    });
    window.addEventListener('pageshow', stop);

    // filter langsung diterapkan saat pilihan diubah
    document.querySelectorAll('form[data-autosubmit]').forEach(f => f.addEventListener('change', e => {
        if (e.target.matches('select')) f.requestSubmit();
    }));

    // angka KPI menghitung naik: <span class="countup" data-to="29950" data-dec="0">
    const reduce = matchMedia('(prefers-reduced-motion: reduce)').matches;
    // format sama dengan server: desimal pakai titik (0.17), ribuan pakai titik (29.950)
    const fmt = (v, d) => d > 0 ? v.toFixed(d) : Math.round(v).toLocaleString('id-ID');
    document.querySelectorAll('.countup').forEach(el => {
        const to = parseFloat(el.dataset.to), d = +(el.dataset.dec || 0);
        if (isNaN(to) || reduce) return;
        const t0 = performance.now(), dur = 900;
        const tick = t => { const k = Math.min(1, (t - t0) / dur), e = 1 - Math.pow(1 - k, 4); el.textContent = fmt(to * e, d); if (k < 1) requestAnimationFrame(tick); };
        el.textContent = fmt(0, d); requestAnimationFrame(tick);
    });
})();
</script>
@stack('scripts')
</body>
</html>

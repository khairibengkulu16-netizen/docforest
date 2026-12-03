@extends('layouts.app')

@section('content')
@php
    use App\Models\RiskScore;
    $zoneNow = RiskScore::zoneOf($now['index'] * 100);
    $auc = $run['ringkasan']['auc_roc'] ?? null;
    $bulan = RiskScore::BULAN[$f['bulan']];
    $nextBulan = RiskScore::BULAN[$f['bulan'] % 12 + 1];
    $hi = $f['bulan'] - 1;
    $dh = $now['hotspots'] - $prev['hotspots'];
@endphp

<x-ui.page-header :title="'Selamat Datang, '.auth()->user()->name" :subtitle="'Pantau dan kelola risiko konflik manusia–satwa liar berbasis data spasial dan temporal. Kondisi '.strtolower(RiskScore::SPECIES[$f['species']]).', bulan '.$bulan.', '.($f['provinsi'] ?? 'seluruh Sumatra').'.'">
    <form class="grid grid-cols-2 sm:flex sm:flex-wrap items-center gap-2 w-full md:w-auto" x-data @change="$el.submit()">
        <x-ui.field label="Wilayah" icon="layers" class="!py-1.5 sm:min-w-[150px] col-span-2 sm:col-span-1"><select name="provinsi" aria-label="Wilayah"><option value="">Seluruh Sumatra</option>@foreach(RiskScore::PROVINSI as $pv)<option @selected($f['provinsi']===$pv)>{{ $pv }}</option>@endforeach</select></x-ui.field>
        <x-ui.field label="Satwa" icon="paw" class="!py-1.5 sm:min-w-[165px]"><select name="species" aria-label="Jenis satwa">@foreach(RiskScore::SPECIES as $k=>$v)<option value="{{ $k }}" @selected($f['species']===$k)>{{ $v }}</option>@endforeach</select></x-ui.field>
        <x-ui.field label="Bulan" icon="calendar" class="!py-1.5 sm:min-w-[130px]"><select name="bulan" aria-label="Bulan">@foreach(RiskScore::BULAN as $k=>$v)<option value="{{ $k }}" @selected($f['bulan']===$k)>{{ $v }}</option>@endforeach</select></x-ui.field>
        @if($f['provinsi'] || $f['species'] !== 'semua' || $f['bulan'] !== now()->month)<a href="{{ route('home') }}" class="text-xs green hover:underline px-1">Reset</a>@endif
    </form>
</x-ui.page-header>

@if(!$run)
    <div class="glass p-5 mb-4 flex items-center gap-3"><x-ui.icon name="warning" class="w-5 h-5 amber" /><span class="text-sm">Data model belum diimpor. Jalankan <code class="kbd">php artisan spatio:import</code> di terminal.</span></div>
@endif

<div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-5 gap-3 mb-4 stagger">
    <div class="stat spot">
        <div class="flex items-center gap-3"><span class="stat-icon bg-gradient-to-br from-[#ef5b4f] to-[#c42f2b]"><x-ui.icon name="warning" /></span><span class="text-[13.5px] font-medium text-[#dbe7e3]">Indeks Risiko Konflik</span></div>
        <div class="flex items-end justify-between gap-2 mt-3">
            <div><div class="stat-value"><span class="countup" data-to="{{ $now['index'] }}" data-dec="2">{{ number_format($now['index'], 2) }}</span></div>
                <div class="text-[13px] font-semibold mt-0.5 {{ in_array($zoneNow, ['Tinggi','Sangat Tinggi']) ? 'red' : ($zoneNow==='Sedang' ? 'amber' : 'green') }}">Risiko {{ $zoneNow }}</div></div>
            <x-ui.sparkline :values="$monthly->pluck('rata')->all()" :highlight="$hi" color="#ef5b4f" class="w-24 h-10" />
        </div>
        <div class="text-xs mt-2 flex items-center gap-1.5"><x-ui.delta :value="$indexDelta" /><span class="muted">dari bulan lalu</span></div>
    </div>
    <div class="stat spot">
        <div class="flex items-center gap-3"><span class="stat-icon bg-gradient-to-br from-[#f6cf55] to-[#d9a520] !text-[#3a2a00]"><x-ui.icon name="area" /></span><span class="text-[13.5px] font-medium text-[#dbe7e3]">Area Risiko Tinggi</span></div>
        <div class="flex items-end justify-between gap-2 mt-3">
            <div class="stat-value"><span class="countup" data-to="{{ $now['high_km2'] }}">{{ number_format($now['high_km2'], 0, ',', '.') }}</span><span class="text-sm font-medium muted ml-1">km²</span></div>
            <x-ui.sparkline :values="$monthly->pluck('km2_tinggi')->all()" :highlight="$hi" color="#f2c94c" class="w-20 h-10" />
        </div>
        <div class="text-xs mt-2 flex items-center gap-1.5"><x-ui.delta :value="$areaDelta" /><span class="muted">dari bulan lalu</span></div>
    </div>
    <div class="stat spot">
        <div class="flex items-center gap-3"><span class="stat-icon bg-gradient-to-br from-[#f59a3d] to-[#d26b12]"><x-ui.icon name="flame" /></span><span class="text-[13.5px] font-medium text-[#dbe7e3]">Hotspot Terkini</span></div>
        <div class="flex items-end justify-between gap-2 mt-3">
            <div class="stat-value"><span class="countup" data-to="{{ $now['hotspots'] }}">{{ $now['hotspots'] }}</span><span class="text-sm font-medium muted ml-1">lokasi</span></div>
            <x-ui.sparkline :values="$monthly->pluck('hotspot')->all()" :highlight="$hi" color="#f08a24" class="w-24 h-10" />
        </div>
        <div class="text-xs mt-2 flex items-center gap-1.5"><x-ui.delta :value="$dh" suffix="" /><span class="muted">{{ $dh >= 0 ? 'hotspot baru' : 'hotspot berkurang' }}</span></div>
    </div>
    <div class="stat spot">
        <div class="flex items-center gap-3"><span class="stat-icon bg-gradient-to-br from-[#6aa8f8] to-[#3a78d8]"><x-ui.icon name="target" /></span><span class="text-[13.5px] font-medium text-[#dbe7e3]">Akurasi Model (AUC)</span></div>
        <div class="flex items-center justify-between gap-2 mt-3">
            <div class="stat-value">@if($auc)<span class="countup" data-to="{{ round($auc * 100, 1) }}" data-dec="1">{{ number_format($auc * 100, 1) }}</span>%@else – @endif</div>
            @if($auc)
                <svg viewBox="0 0 36 36" class="w-11 h-11 -rotate-90" aria-hidden="true"><circle cx="18" cy="18" r="15" fill="none" stroke="rgba(255,255,255,.08)" stroke-width="4"/><circle cx="18" cy="18" r="15" fill="none" stroke="#5b9cf5" stroke-width="4" stroke-linecap="round" stroke-dasharray="{{ round($auc * 94.2, 1) }} 94.2"/></svg>
            @endif
        </div>
        <div class="text-xs mt-2 muted">Random Forest + XGBoost · validasi spasial</div>
    </div>
    <div class="stat spot">
        <div class="flex items-center gap-3"><span class="stat-icon bg-gradient-to-br from-[#a996f8] to-[#7158e2]"><x-ui.icon name="calendar" /></span><span class="text-[13.5px] font-medium text-[#dbe7e3]">Prediksi {{ $nextBulan }}</span></div>
        <div class="stat-value mt-3"><span class="countup" data-to="{{ $next['kab_high'] }}">{{ $next['kab_high'] }}</span><span class="text-sm font-medium muted ml-1">kab/kota</span></div>
        <div class="text-xs mt-2 amber font-medium truncate" title="{{ $nextTop->join(', ') }}">Sangat tinggi{{ $nextTop->isNotEmpty() ? ': '.$nextTop->join(', ') : '' }}</div>
    </div>
</div>

<div class="grid grid-cols-1 xl:grid-cols-[1.3fr_1fr] gap-4 stagger">
    <section class="glass p-4">
        <div class="flex items-center justify-between mb-3 px-1"><h2 class="section-title">Peta Risiko (Heatmap)</h2>
            <a href="{{ route('risk.map') }}" class="text-sm green inline-flex items-center gap-1 hover:gap-2 transition-all">Buka peta <x-ui.icon name="arrow-right" class="w-4 h-4" /></a></div>
        <div class="map-shell h-[340px] sm:h-[440px]">
            <div id="dashboard-map" class="map-fill"></div>
            <div class="legend-box absolute left-3 bottom-3 z-[500] space-y-1.5">
                @foreach(['Tinggi' => '#e5322d', 'Sedang' => '#f3c51e', 'Rendah' => '#3fbf5f'] as $z => $c)
                    <div class="flex items-center gap-2"><span class="w-3.5 h-3.5 rounded-[5px]" style="background:{{ $c }}"></span>Risiko {{ $z }}</div>
                @endforeach
            </div>
        </div>
    </section>

    <div class="flex flex-col gap-4">
        <section class="glass p-4">
            <div class="flex items-center justify-between mb-1 px-1"><h2 class="section-title">Tren Risiko Bulanan</h2><span class="text-xs muted">% luas wilayah per zona</span></div>
            <div class="h-[215px]"><canvas id="trendChart" aria-label="Grafik persentase luas wilayah per zona risiko per bulan" role="img"></canvas></div>
        </section>
        <section class="glass p-4 flex-1">
            <div class="flex items-center justify-between mb-2 px-1"><h2 class="section-title">Notifikasi & Peringatan</h2><a href="{{ route('notifications.index') }}" class="text-xs green">Semua</a></div>
            <div class="space-y-1 text-sm">
                @foreach($warnings as $w)
                    <a href="{{ route('risk.map', ['provinsi' => $w->provinsi]) }}" class="flex items-center gap-3 rounded-xl px-2 py-2 hover:bg-white/5 transition">
                        <span class="stat-icon !w-8 !h-8 !rounded-full {{ in_array($w->zone,['Tinggi','Sangat Tinggi']) ? 'bg-[#e5484d]' : 'bg-[#f2c94c] !text-[#3a2a00]' }}"><x-ui.icon name="alert" class="!w-4 !h-4" stroke="2.2" /></span>
                        <span class="flex-1 leading-snug">Risiko {{ strtolower($w->zone) }} <b class="font-semibold">{{ round($w->risk_score) }}</b> di {{ $w->kabupaten }} – {{ $w->provinsi }}@if($w->jarak_kawasan_km < 15)<span class="block text-xs muted">Dekat {{ $w->kawasan_terdekat }}</span>@endif</span>
                        <span class="muted text-xs whitespace-nowrap">{{ $bulan }}</span>
                    </a>
                @endforeach
                @foreach($notes as $n)
                    <div class="flex items-center gap-3 px-2 py-2">
                        <span class="stat-icon !w-8 !h-8 !rounded-full bg-[#22a052]"><x-ui.icon name="info" class="!w-4 !h-4" stroke="2.2" /></span>
                        <span class="flex-1 leading-snug {{ $n->is_read ? 'muted' : '' }}">{{ $n->message }}</span>
                        <span class="muted text-xs whitespace-nowrap">{{ $n->created_at->diffForHumans() }}</span>
                    </div>
                @endforeach
                @if($warnings->isEmpty() && $notes->isEmpty())<x-ui.empty icon="bell" title="Belum ada peringatan" />@endif
            </div>
        </section>
    </div>
</div>

{{-- ===== baris 2: distribusi zona, per provinsi, kabupaten prioritas ===== --}}
<div class="grid grid-cols-1 lg:grid-cols-2 2xl:grid-cols-[1.05fr_1.05fr_1.2fr] gap-4 mt-4 stagger">
    <section class="glass spot p-5">
        <div class="flex items-start justify-between"><div><h2 class="section-title">Distribusi Zona Risiko</h2><p class="text-xs muted mt-0.5">Luas wilayah per zona · {{ $bulan }}</p></div></div>
        <div class="grid grid-cols-[124px_1fr] items-center gap-4 mt-4">
            <div class="relative h-[124px]"><canvas id="zoneChart" role="img" aria-label="Diagram distribusi zona risiko"></canvas>
                <div class="absolute inset-0 flex flex-col items-center justify-center pointer-events-none"><span class="text-[19px] font-bold num leading-none">{{ number_format($stats['luas'] / 1000, 0, ',', '.') }}<span class="text-xs font-medium">rb</span></span><span class="text-[11px] muted mt-1">km² dipantau</span></div></div>
            <div class="space-y-3 text-[13px] min-w-0">
                @foreach($zoneDist as $z => $v)
                    <div class="grid grid-cols-[10px_1fr_auto] items-start gap-x-2">
                        <span class="w-2.5 h-2.5 rounded-full mt-1" style="background:{{ $v['color'] }}"></span>
                        <span class="leading-tight whitespace-nowrap">{{ $z }}<span class="block text-[11px] muted num">{{ number_format($v['km2'], 0, ',', '.') }} km²</span></span>
                        <span class="font-semibold num">{{ $v['pct'] }}%</span>
                    </div>
                @endforeach
            </div>
        </div>
        @php $peakM = $monthly->sortByDesc('rata')->first(); $lowM = $monthly->sortBy('rata')->first(); @endphp
        @if($peakM)
        <div class="grid grid-cols-2 gap-2 mt-5">
            <div class="rounded-xl bg-[#e5484d]/10 border border-[#e5484d]/20 p-3"><div class="text-[11px] muted flex items-center gap-1"><x-ui.icon name="arrow-up" class="w-3 h-3" />Puncak musiman</div>
                <div class="font-semibold mt-0.5">{{ RiskScore::BULAN[$peakM->month] }}</div><div class="text-xs muted num">skor rata {{ round($peakM->rata, 1) }}</div></div>
            <div class="rounded-xl bg-[#3fbf5f]/10 border border-[#3fbf5f]/20 p-3"><div class="text-[11px] muted flex items-center gap-1"><x-ui.icon name="arrow-down" class="w-3 h-3" />Terendah</div>
                <div class="font-semibold mt-0.5">{{ RiskScore::BULAN[$lowM->month] }}</div><div class="text-xs muted num">skor rata {{ round($lowM->rata, 1) }}</div></div>
        </div>
        @endif
    </section>

    <section class="glass spot p-5">
        <div class="flex items-start justify-between"><div><h2 class="section-title">Risiko per Provinsi</h2><p class="text-xs muted mt-0.5">Skor rata-rata & luas risiko tinggi</p></div>
            <a href="{{ route('risk.reports', ['tab' => 'rekap', 'laporan' => 'wilayah', 'bulan' => $f['bulan'], 'species' => $f['species']]) }}" class="text-xs green inline-flex items-center gap-1">Laporan <x-ui.icon name="arrow-right" class="w-3.5 h-3.5" /></a></div>
        <div class="space-y-3 mt-4">
            @php $maxProv = max(1, $byProv->max('rata')); @endphp
            @forelse($byProv as $p)
                @php $z = RiskScore::zoneOf($p['rata']); @endphp
                <a href="{{ route('home', ['provinsi' => $p['provinsi'], 'species' => $f['species'], 'bulan' => $f['bulan']]) }}" class="block group">
                    <div class="flex items-center justify-between text-sm mb-1"><span class="group-hover:text-[#7ee2a0] transition">{{ $p['provinsi'] }}</span>
                        <span class="num"><b>{{ $p['rata'] }}</b> <span class="text-xs muted">· {{ number_format($p['km2'], 0, ',', '.') }} km²</span></span></div>
                    <div class="progress"><span style="width:{{ $p['rata'] / $maxProv * 100 }}%;background:linear-gradient(90deg,{{ RiskScore::ZONES[$z][1] }}80,{{ RiskScore::ZONES[$z][1] }})"></span></div>
                </a>
            @empty <x-ui.empty icon="layers" title="Belum ada data" /> @endforelse
        </div>
    </section>

    <section class="glass spot p-5 lg:col-span-2 2xl:col-span-1">
        <div class="flex items-start justify-between"><div><h2 class="section-title">Kabupaten Prioritas</h2><p class="text-xs muted mt-0.5">Skor sel tertinggi · {{ $bulan }}</p></div>
            <a href="{{ route('risk.prediction', ['species' => $f['species'], 'provinsi' => $f['provinsi'], 'bulan' => $f['bulan']]) }}" class="text-xs green inline-flex items-center gap-1">Prediksi <x-ui.icon name="arrow-right" class="w-3.5 h-3.5" /></a></div>
        <div class="mt-3 divide-y divide-white/5">
            @foreach($topKab as $k)
                <a href="{{ route('risk.map', ['provinsi' => $k['provinsi'], 'kab' => $k['kabupaten'], 'species' => $f['species'], 'bulan' => $f['bulan']]) }}" class="flex items-center gap-3 py-2.5 hover:bg-white/[.03] rounded-lg px-1 transition">
                    <span class="w-7 h-7 rounded-[9px] text-xs font-bold num flex items-center justify-center {{ $loop->iteration <= 3 ? 'bg-[#e5484d]/20 text-[#ff9c90]' : 'bg-white/5 muted' }}">{{ $loop->iteration }}</span>
                    <span class="flex-1 min-w-0"><span class="block text-sm font-medium truncate">{{ $k['kabupaten'] }}</span><span class="block text-xs muted truncate">{{ $k['provinsi'] }} · dekat {{ $k['kawasan'] }}</span></span>
                    <x-ui.risk-badge :zone="RiskScore::zoneOf($k['maks'])" :score="$k['maks']" />
                </a>
            @endforeach
        </div>
    </section>
</div>

{{-- ===== baris 3: per satwa & insiden terbaru ===== --}}
<div class="grid grid-cols-1 2xl:grid-cols-[1fr_1.15fr] gap-4 mt-4 stagger">
    <section class="glass p-5">
        <div class="flex items-start justify-between mb-3"><div><h2 class="section-title">Risiko per Jenis Satwa</h2><p class="text-xs muted mt-0.5">Skor rata-rata {{ $bulan }} · pola 12 bulan · akurasi model</p></div></div>
        <div class="space-y-2">
            @foreach($bySpecies as $sp)
                <a href="{{ route('home', ['species' => $sp['key'], 'provinsi' => $f['provinsi'], 'bulan' => $f['bulan']]) }}"
                   class="grid grid-cols-[36px_1fr_110px_70px] sm:grid-cols-[36px_1.2fr_120px_80px_70px] items-center gap-3 p-2.5 rounded-xl border transition {{ $f['species'] === $sp['key'] ? 'border-[#5fd38a]/50 bg-[#22a052]/10' : 'border-white/5 bg-white/[.02] hover:bg-white/[.05] hover:border-white/15' }}">
                    <span class="w-9 h-9 rounded-xl bg-[#22a052]/15 text-[#7ee2a0] flex items-center justify-center"><x-ui.icon name="paw" class="w-[18px] h-[18px]" /></span>
                    <span class="min-w-0"><span class="block text-sm font-semibold truncate">{{ $sp['label'] }}</span><span class="block text-xs muted num">{{ $sp['insiden'] }} data · {{ number_format($sp['km2'], 0, ',', '.') }} km² tinggi</span></span>
                    <x-ui.sparkline :values="$sp['series']" :highlight="$hi" color="#5fd38a" class="w-full h-8" />
                    <span class="hidden sm:block text-right"><span class="block text-[11px] muted">AUC</span><span class="text-sm font-semibold num">{{ $sp['auc'] ? number_format($sp['auc'], 2) : '–' }}</span></span>
                    <span class="text-right"><span class="block text-[11px] muted">Skor</span><span class="text-lg font-bold num leading-tight">{{ $sp['rata'] }}</span></span>
                </a>
            @endforeach
        </div>
        <p class="text-[11px] muted mt-3 flex gap-1.5"><x-ui.icon name="info" class="w-3.5 h-3.5 flex-none mt-px" />Skor = rata-rata risiko seluruh sel bulan terpilih. AUC dari spatial block cross-validation. Klik satwa untuk memfilter dashboard.</p>
    </section>

    <section class="glass overflow-hidden">
        <div class="flex items-start justify-between p-5 pb-3"><div><h2 class="section-title">Data Konflik Terbaru</h2><p class="text-xs muted mt-0.5">{{ number_format($stats['insiden'], 0, ',', '.') }} catatan · {{ $stats['operator'] }} input operator</p></div>
            <div class="flex gap-2"><a href="{{ route('incidents.create') }}" class="btn-ghost !py-1.5 !text-xs"><x-ui.icon name="plus" class="w-3.5 h-3.5" />Tambah</a><a href="{{ route('incidents.index', array_filter(['provinsi' => $f['provinsi'], 'species' => $f['species'] === 'semua' ? null : $f['species']])) }}" class="btn-ghost !py-1.5 !text-xs">Semua</a></div></div>
        <div class="overflow-x-auto">
            <table class="table-modern !text-[13.5px]">
                <thead><tr><th>Tanggal</th><th>Lokasi</th><th>Satwa · Jenis</th><th>Risiko</th></tr></thead>
                <tbody>
                @forelse($latest as $i)
                    <tr class="cursor-pointer" onclick="location.href='{{ route('incidents.show', $i) }}'">
                        <td class="whitespace-nowrap muted">{{ $i->tanggal->translatedFormat('d M Y') }}</td>
                        <td class="max-w-[260px]"><a href="{{ route('incidents.show', $i) }}" class="block font-medium truncate hover:text-[#7ee2a0]" title="{{ $i->lokasi }}">{{ $i->lokasi }}</a><div class="text-xs muted">{{ $i->provinsi }}</div></td>
                        <td class="whitespace-nowrap">{{ $i->species_label }}<div class="text-xs muted">{{ $i->jenis_konflik }}</div></td>
                        <td><x-ui.risk-badge :zone="$i->tingkat_risiko" /></td>
                    </tr>
                @empty <tr><td colspan="4"><x-ui.empty icon="database" title="Belum ada data konflik" /></td></tr> @endforelse
                </tbody>
            </table>
        </div>
    </section>
</div>

{{-- ===== baris 4: ringkasan sistem & aksi cepat ===== --}}
<section class="glass p-5 mt-4 grid grid-cols-2 md:grid-cols-4 xl:grid-cols-[repeat(4,1fr)_1.6fr] gap-4 items-center">
    @foreach([
        ['area', number_format($stats['sel'], 0, ',', '.'), 'sel grid ±11 km'],
        ['layers', $stats['kabupaten'], 'kabupaten/kota'],
        ['database', number_format($stats['insiden'], 0, ',', '.'), 'catatan interaksi'],
        ['brain', $run ? \Carbon\Carbon::parse($run['dibuat'])->timezone(config('app.timezone'))->translatedFormat('d M Y') : '–', 'model terakhir dilatih'],
    ] as [$ic, $v, $l])
        <div class="flex items-center gap-3"><span class="w-10 h-10 rounded-xl bg-white/5 flex items-center justify-center green"><x-ui.icon :name="$ic" class="w-5 h-5" /></span>
            <span><span class="block text-lg font-bold num leading-tight">{{ $v }}</span><span class="block text-xs muted">{{ $l }}</span></span></div>
    @endforeach
    <div class="col-span-2 md:col-span-4 xl:col-span-1 flex flex-wrap gap-2 xl:justify-end">
        <a href="{{ route('risk.map', ['species' => $f['species'], 'bulan' => $f['bulan'], 'provinsi' => $f['provinsi']]) }}" class="btn-ghost"><x-ui.icon name="map-pin" class="w-4 h-4" />Peta</a>
        <a href="{{ route('risk.analytics', ['species' => $f['species'], 'provinsi' => $f['provinsi']]) }}" class="btn-ghost"><x-ui.icon name="chart" class="w-4 h-4" />Analitik</a>
        <a href="{{ route('risk.reports', ['species' => $f['species'], 'bulan' => $f['bulan'], 'provinsi' => $f['provinsi']]) }}" class="btn-green"><x-ui.icon name="download" class="w-4 h-4" />Unduh Laporan</a>
    </div>
</section>
@endsection

@push('scripts')
<script>
(() => {
    const map = SPATIO.baseMap('dashboard-map');
    SPATIO.heat(@json($heat)).addTo(map);
    SPATIO.borders(map, {opacity: .28}).addTo(map);

    const zd = @json($zoneDist);
    new Chart(document.getElementById('zoneChart'), {type: 'doughnut',
        data: {labels: Object.keys(zd), datasets: [{data: Object.values(zd).map(v => v.km2), backgroundColor: Object.values(zd).map(v => v.color), borderWidth: 3, borderColor: '#0a2a20', borderRadius: 4, hoverOffset: 5}]},
        options: {cutout: '72%', responsive: true, maintainAspectRatio: false, plugins: {legend: {display: false}, tooltip: {callbacks: {label: c => ` ${c.label}: ${c.parsed.toLocaleString('id-ID')} km²`}}}}});

    const s = @json($series);
    const ctx = document.getElementById('trendChart').getContext('2d');
    const fill = c => { const g = ctx.createLinearGradient(0, 0, 0, 215); g.addColorStop(0, c + '33'); g.addColorStop(1, c + '00'); return g; };
    const ds = (label, data, color) => ({label, data, borderColor: color, backgroundColor: fill(color), fill: true, tension: .35, pointBackgroundColor: color});
    new Chart(ctx, {
        type: 'line',
        data: {labels: ['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'],
            datasets: [ds('Rendah', s.Rendah, '#3fbf5f'), ds('Sedang', s.Sedang, '#f3c51e'), ds('Tinggi', s.Tinggi, '#e5484d')]},
        options: {responsive: true, maintainAspectRatio: false, interaction: {mode: 'index', intersect: false},
            plugins: {legend: {position: 'top', align: 'end', labels: {usePointStyle: true, boxWidth: 6, boxHeight: 6, padding: 10, font: {size: 11}, color: '#c9dbd4'}},
                tooltip: {callbacks: {label: c => ` ${c.dataset.label}: ${c.parsed.y}%`}}},
            scales: {x: {grid: {display: false}}, y: {beginAtZero: true, border: {display: false}, ticks: {callback: v => v + '%', maxTicksLimit: 5}}}}
    });
})();
</script>
@endpush

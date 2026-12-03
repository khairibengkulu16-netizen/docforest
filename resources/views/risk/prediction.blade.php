@extends('layouts.app')

@section('content')
@php
    use App\Models\RiskScore;
    $d = $run?->data;
    $ens = 'Ensemble (RF + XGBoost)';
    // kategori kualitas AUC (umum dipakai di literatur SDM): >=0.8 baik, 0.7-0.8 cukup, <0.7 lemah
    $quality = fn($v) => $v >= .8 ? ['Baik', 'badge-low'] : ($v >= .7 ? ['Cukup', 'badge-mid'] : ['Lemah', 'badge-high']);
    $aucCls = fn($v) => $v >= .8 ? 'text-[#7ee2a0]' : ($v >= .7 ? 'text-[#f2d77a]' : 'text-[#ff9c90]');
    $spColors = ['gajah' => '#5fd38a', 'harimau' => '#f08a24', 'beruang' => '#9b87f5', 'tapir' => '#5b9cf5', 'orangutan' => '#e5484d'];
    $isAdmin = auth()->user()->role === 'admin';
    $rankJs = $ranking->map(fn($k) => ['kab' => $k->kabupaten])->values();
    $spJs = $d ? collect($d['spesies'])->map(fn($s, $k) => ['label' => RiskScore::SPECIES[$k] ?? $k, 'roc' => $s['roc'] ?? null,
        'rf' => $s['metrik']['Random Forest']['auc_roc'], 'xgb' => $s['metrik']['XGBoost']['auc_roc'], 'ens' => $s['metrik'][$ens]['auc_roc']]) : collect();
@endphp
<x-ui.page-header title="Prediksi Machine Learning" subtitle="Proyeksi risiko konflik per kabupaten untuk menentukan prioritas patroli dan mitigasi.">
    @if($run)<span class="chip"><span class="w-2 h-2 rounded-full bg-[#5fd38a] shadow-[0_0_8px_#5fd38a]"></span>Model #{{ $run->id }} · {{ $run->created_at->diffForHumans() }}</span>@endif
</x-ui.page-header>

<div class="glass p-4 mb-4 flex gap-3 items-start !border-[#5b9cf5]/25" x-data="{open: false}">
    <x-ui.icon name="info" class="w-5 h-5 text-[#8fb8f8] flex-none mt-0.5" />
    <div class="text-sm text-[#dbe7e3] flex-1">
        <b class="text-white">Cara membaca:</b> angka di halaman ini adalah <b class="text-white">proyeksi risiko musiman</b> untuk bulan yang dipilih: peluang kehadiran satwa (dari pola curah hujan bulanan rata-rata dan kondisi lingkungan) dikalikan keterpaparan permukiman. Ini bukan prakiraan kejadian pada tanggal tertentu.
        <button type="button" @click="open=!open" class="green hover:underline ml-1" x-text="open ? 'Sembunyikan' : 'Selengkapnya'"></button>
        <div x-show="open" x-transition x-cloak class="mt-2 text-[13px] muted space-y-1">
            <p>• Skor 0–100 = 100 × √(bahaya × keterpaparan). Zona: Rendah &lt;25, Sedang 25–49, Tinggi 50–74, Sangat Tinggi ≥75.</p>
            <p>• Akurasi diukur dengan <i>spatial block cross-validation</i>: model diuji pada wilayah (blok 1°) yang tidak dipakai saat melatih, sehingga angka tidak terlalu optimistis.</p>
            <p>• AUC 0,5 = setara tebakan acak; 0,7–0,8 cukup; ≥0,8 baik. Model satwa dengan data latih sedikit (mis. tapir) perlu dibaca lebih hati-hati.</p>
        </div>
    </div>
</div>

<form data-autosubmit class="glass p-3 grid grid-cols-2 lg:grid-cols-[1fr_1fr_1fr_auto] gap-3 mb-4 stagger">
    <x-ui.field label="Area Studi" icon="layers"><select name="provinsi"><option value="">Seluruh Sumatra</option>@foreach(RiskScore::PROVINSI as $p)<option @selected($f['provinsi']===$p)>{{ $p }}</option>@endforeach</select></x-ui.field>
    <x-ui.field label="Jenis Satwa" icon="paw"><select name="species">@foreach(RiskScore::SPECIES as $k=>$v)<option value="{{ $k }}" @selected($f['species']===$k)>{{ $v }}</option>@endforeach</select></x-ui.field>
    <x-ui.field label="Bulan Proyeksi" icon="calendar"><select name="bulan">@foreach(RiskScore::BULAN as $k=>$v)<option value="{{ $k }}" @selected($target===$k)>{{ $v }}{{ $k === $nowMonth % 12 + 1 ? ' (bulan depan)' : '' }}</option>@endforeach</select></x-ui.field>
    <button class="btn-green col-span-2 lg:col-span-1 !px-5"><x-ui.icon name="sparkle" class="w-4 h-4" />Tampilkan Prediksi</button>
</form>

{{-- peringkat & peta proyeksi --}}
<div class="grid grid-cols-1 xl:grid-cols-[1.15fr_.85fr] gap-4 mb-4 stagger">
    <section class="glass p-5">
        <div class="flex items-start justify-between gap-3 mb-4">
            <div><h2 class="section-title">Prioritas Wilayah · {{ RiskScore::BULAN[$target] }}</h2><p class="text-xs muted mt-0.5">{{ RiskScore::SPECIES[$f['species']] }} · 10 kabupaten/kota dengan skor sel tertinggi · perubahan dibanding {{ RiskScore::BULAN[$nowMonth] }}</p></div>
            <span class="badge badge-high"><x-ui.icon name="alert" stroke="2.2" />{{ $ranking->where('maks', '>=', 50)->count() }} prioritas</span>
        </div>
        <div class="space-y-2">
            @forelse($ranking as $k)
                @php $z = RiskScore::zoneOf($k->maks); $c = RiskScore::ZONES[$z][1]; $delta = isset($current[$k->kabupaten]) ? round($k->maks - $current[$k->kabupaten], 1) : null; @endphp
                <a href="{{ route('risk.map', ['provinsi' => $k->provinsi, 'kab' => $k->kabupaten, 'species' => $f['species'], 'bulan' => $target]) }}"
                   class="grid grid-cols-[30px_1fr_auto] sm:grid-cols-[34px_1fr_140px_64px_112px] items-center gap-2.5 sm:gap-3 p-3 rounded-xl bg-white/[.025] border border-white/5 hover:border-white/15 hover:bg-white/[.045] transition">
                    <span class="w-8 h-8 rounded-[10px] flex items-center justify-center text-sm font-bold num {{ $loop->iteration <= 3 ? 'bg-[#e5484d]/20 text-[#ff9c90]' : 'bg-white/5 muted' }}">{{ $loop->iteration }}</span>
                    <div class="min-w-0"><div class="text-[14.5px] font-semibold truncate">{{ $k->kabupaten }}</div><div class="text-xs muted truncate">{{ $k->provinsi }} · <span class="num">{{ number_format($k->km2_tinggi, 0, ',', '.') }}</span> km² risiko tinggi</div></div>
                    <div class="hidden sm:block"><div class="text-sm num"><b>{{ number_format($k->maks, 1) }}</b> <span class="text-xs muted">rata {{ number_format($k->rata, 1) }}</span></div>
                        <div class="progress mt-1.5"><span style="width:{{ $k->maks }}%;background:linear-gradient(90deg,{{ $c }}99,{{ $c }})"></span></div></div>
                    <span class="text-center hidden sm:block">@if($delta !== null)<x-ui.delta :value="$delta" suffix="" />@endif</span>
                    <span class="badge {{ RiskScore::badgeClass($z) }} sm:!hidden num" title="{{ $z }}">{{ round($k->maks) }}</span>
                    <x-ui.risk-badge :zone="$z" class="justify-center !hidden sm:!inline-flex" />
                </a>
            @empty <x-ui.empty icon="brain" title="Belum ada hasil prediksi" text="Latih model terlebih dahulu dari panel di bawah." /> @endforelse
        </div>
    </section>

    <section class="glass p-3 flex flex-col">
        <div class="flex items-start justify-between px-2 pt-1 mb-2.5"><div><h2 class="section-title">Peta Proyeksi · {{ RiskScore::BULAN[$target] }}</h2><p class="text-xs muted mt-0.5">Sel berisiko ≥ Sedang · angka = peringkat</p></div>
            <a href="{{ route('risk.map', ['species' => $f['species'], 'provinsi' => $f['provinsi'], 'bulan' => $target]) }}" class="text-xs green inline-flex items-center gap-1 mt-1">Peta penuh <x-ui.icon name="arrow-right" class="w-3.5 h-3.5" /></a></div>
        <div class="map-shell flex-1 min-h-[420px]"><div id="pred-map" class="map-fill"></div></div>
        <div class="grid grid-cols-4 gap-2 mt-3 px-1 pb-1">
            @foreach(RiskScore::ZONES as $z => [$min, $c])
                <div class="text-center rounded-lg py-1.5" style="background:{{ $c }}1f"><div class="text-[11px] muted">{{ $z }}</div><div class="text-sm font-bold num" style="color:{{ $c }}">{{ $zoneShare[$z] }}%</div></div>
            @endforeach
        </div>
    </section>
</div>

@if($d)
{{-- evaluasi --}}
<div class="grid grid-cols-1 xl:grid-cols-2 gap-4 mb-4 stagger">
    <section class="glass spot p-5">
        <h2 class="section-title">Kurva ROC per Jenis Satwa</h2>
        <p class="text-xs muted mt-0.5">Ensemble RF + XGBoost, out-of-fold spatial block CV · makin melengkung ke kiri-atas makin baik</p>
        <div class="h-[330px] mt-3">
            @if(collect($d['spesies'])->every(fn($s) => isset($s['roc'])))
                <canvas id="rocChart" role="img" aria-label="Kurva ROC per jenis satwa"></canvas>
            @else
                <x-ui.empty icon="chart" title="Kurva ROC belum tersedia" text="Model ini dilatih dengan versi pipeline lama. Latih ulang model untuk menghasilkan kurva ROC." />
            @endif
        </div>
    </section>
    <section class="glass spot p-5">
        <h2 class="section-title">Perbandingan AUC Model</h2>
        <p class="text-xs muted mt-0.5">Random Forest vs XGBoost vs Ensemble · garis putus = ambang “cukup” (0,7) dan “baik” (0,8)</p>
        <div class="h-[330px] mt-3"><canvas id="aucChart" role="img" aria-label="Perbandingan AUC per model dan satwa"></canvas></div>
    </section>
</div>

<section class="glass mb-4 overflow-hidden">
    <div class="p-5 pb-3 flex flex-wrap items-start justify-between gap-3">
        <div><h2 class="section-title">Evaluasi Model per Jenis Satwa</h2>
            <p class="text-xs muted mt-0.5">Metrik out-of-fold · ambang klasifikasi maxSSS (maksimum sensitivitas + spesifisitas)</p></div>
        <div class="flex gap-1.5 text-xs"><span class="badge badge-low">Baik ≥ 0,8</span><span class="badge badge-mid">Cukup 0,7–0,8</span><span class="badge badge-high">Lemah &lt; 0,7</span></div>
    </div>
    <div class="overflow-x-auto">
        <table class="table-modern">
            <thead><tr><th>Satwa</th><th class="!text-right">Data latih</th><th class="!text-right">AUC RF</th><th class="!text-right">AUC XGB</th><th class="!text-right">AUC Ensemble</th><th>Kualitas</th>
                <th class="!text-right">Sensitivitas</th><th class="!text-right">Spesifisitas</th><th class="!text-right">Balanced Acc.</th><th class="!text-right">AUC-PR</th></tr></thead>
            <tbody>
            @foreach($d['spesies'] as $sp => $s)
                @php
                    $m = $s['metrik']; $cm = $s['confusion'] ?? null; [$ql, $qc] = $quality($m[$ens]['auc_roc']);
                    $spec = $cm ? $cm['tn'] / max($cm['tn'] + $cm['fp'], 1) : null;
                @endphp
                <tr>
                    <td class="font-medium"><span class="inline-flex items-center gap-2"><span class="w-2.5 h-2.5 rounded-full" style="background:{{ $spColors[$sp] ?? '#888' }}"></span>{{ RiskScore::SPECIES[$sp] ?? $sp }}</span></td>
                    <td class="text-right"><span class="num">{{ $s['n_kehadiran'] }}</span> <span class="muted text-xs">titik</span>
                        @if($s['n_kehadiran'] < 30)<span class="block text-[11px] amber">data terbatas</span>@endif</td>
                    <td class="text-right num {{ $aucCls($m['Random Forest']['auc_roc']) }}">{{ number_format($m['Random Forest']['auc_roc'], 3) }}</td>
                    <td class="text-right num {{ $aucCls($m['XGBoost']['auc_roc']) }}">{{ number_format($m['XGBoost']['auc_roc'], 3) }}</td>
                    <td class="text-right num font-bold {{ $aucCls($m[$ens]['auc_roc']) }}">{{ number_format($m[$ens]['auc_roc'], 3) }}</td>
                    <td><span class="badge {{ $qc }}">{{ $ql }}</span></td>
                    <td class="text-right num">{{ number_format($m[$ens]['recall'] * 100, 1) }}%</td>
                    <td class="text-right num">{{ $spec !== null ? number_format($spec * 100, 1).'%' : '–' }}</td>
                    <td class="text-right num">{{ number_format($m[$ens]['balanced_accuracy'], 3) }}</td>
                    <td class="text-right num muted">{{ number_format($m[$ens]['auc_pr'], 3) }}</td>
                </tr>
            @endforeach
            <tr class="bg-white/[.03] font-semibold"><td>Rata-rata tertimbang</td><td class="text-right num">{{ collect($d['spesies'])->sum('n_kehadiran') }} <span class="muted text-xs font-normal">titik</span></td>
                <td></td><td></td><td class="text-right num {{ $aucCls($d['ringkasan']['auc_roc']) }}">{{ number_format($d['ringkasan']['auc_roc'], 3) }}</td>
                <td><span class="badge {{ $quality($d['ringkasan']['auc_roc'])[1] }}">{{ $quality($d['ringkasan']['auc_roc'])[0] }}</span></td>
                <td class="text-right num">{{ number_format($d['ringkasan']['recall'] * 100, 1) }}%</td><td></td>
                <td class="text-right num">{{ number_format($d['ringkasan']['balanced_accuracy'], 3) }}</td><td class="text-right num muted">{{ number_format($d['ringkasan']['auc_pr'], 3) }}</td></tr>
            </tbody>
        </table>
    </div>
    <p class="text-xs muted px-5 py-3.5 border-t border-white/5 flex gap-1.5"><x-ui.icon name="info" class="w-3.5 h-3.5 flex-none mt-px" />
        AUC-PR rendah wajar pada data presence–background (perbandingan 1:10). Sensitivitas tinggi berarti sebagian besar lokasi kehadiran satwa tertangkap model; spesifisitas menunjukkan seberapa banyak area tanpa kehadiran yang benar diberi skor rendah.</p>
</section>
@endif

{{-- konfigurasi, pelatihan, riwayat --}}
<div class="grid grid-cols-1 xl:grid-cols-3 gap-4 stagger">
    <section class="glass p-5">
        <h2 class="section-title">Konfigurasi Model</h2>
        @if($d)
        <dl class="mt-3 text-sm divide-y divide-white/5">
            @foreach([
                ['brain', 'Model', 'Random Forest + XGBoost (rata-rata)'],
                ['target', 'Pendekatan', 'Presence–background per spesies'],
                ['sparkle', 'Skor risiko', $d['formula_risiko']],
                ['mountain', 'Fitur bahaya', 'Elevasi, kemiringan, jarak & status kawasan konservasi, curah hujan, anomali, musim'],
                ['home', 'Keterpaparan', 'Kepadatan & jarak permukiman (OSM)'],
                ['area', 'Resolusi', 'Grid '.$d['grid_derajat'].'° (±11 km) · '.number_format($d['jumlah_sel'], 0, ',', '.').' sel × 12 bulan'],
                ['check', 'Validasi', $d['validasi']],
            ] as [$ic, $k, $v])
                <div class="flex items-start gap-3 py-2.5"><x-ui.icon :name="$ic" class="w-4 h-4 green mt-0.5 flex-none" /><dt class="muted w-24 flex-none">{{ $k }}</dt><dd class="font-medium">{{ $v }}</dd></div>
            @endforeach
        </dl>
        @else <x-ui.empty icon="brain" title="Belum ada model" /> @endif
    </section>

    <section class="glass p-5 relative overflow-hidden"
             x-data="trainPanel(@js($trainStatus), @js($isAdmin ? route('risk.prediction.status') : null))">
        <div class="absolute -right-10 -top-10 w-40 h-40 rounded-full bg-[#22a052]/15 blur-2xl"></div>
        <h2 class="section-title relative">Latih Ulang Model</h2>
        <p class="muted text-sm mt-2 relative">Melatih ulang dengan data GBIF ditambah <b class="text-white">{{ $operatorCount }}</b> insiden input operator, lalu memperbarui seluruh peta risiko. Berjalan di latar belakang (±1 menit).</p>

        <div x-show="s.state === 'running'" x-cloak class="relative mt-4 rounded-xl bg-white/[.03] border border-white/10 p-3.5">
            <div class="flex items-center gap-2 text-sm font-semibold"><svg class="w-4 h-4 animate-spin green" viewBox="0 0 24 24" fill="none"><circle cx="12" cy="12" r="9" stroke="currentColor" stroke-opacity=".3" stroke-width="3"/><path d="M21 12a9 9 0 0 0-9-9" stroke="currentColor" stroke-width="3" stroke-linecap="round"/></svg>
                Melatih model… <span class="muted font-normal num ml-auto" x-text="clock()"></span></div>
            <div class="progress mt-2.5"><span class="!animate-none" :style="`width:${Math.min(95, (s.elapsed || 0) / 60 * 100)}%;background:linear-gradient(90deg,#1f8f4b,#5fd38a)`"></span></div>
            <p class="text-xs muted mt-2 truncate" x-text="s.message"></p>
        </div>
        <div x-show="s.state === 'done' && justFinished" x-cloak class="relative mt-4 rounded-xl bg-[#22a052]/15 border border-[#5fd38a]/30 p-3.5 text-sm flex gap-2"><x-ui.icon name="check" class="w-5 h-5 green flex-none" /><span>Selesai dalam <span x-text="clock()"></span>. Memuat ulang hasil…</span></div>
        <div x-show="s.state === 'failed'" x-cloak class="relative mt-4 rounded-xl bg-[#e5484d]/10 border border-[#e5484d]/30 p-3.5 text-sm"><b class="red">Pelatihan gagal.</b> <span class="muted" x-text="s.message"></span></div>

        @if($isAdmin)
            <form method="POST" action="{{ route('risk.prediction.run') }}" class="relative" x-show="s.state !== 'running'">@csrf
                <button class="btn-green w-full mt-4"><x-ui.icon name="play" class="w-4 h-4" />Jalankan Pelatihan</button>
            </form>
        @else
            <p class="text-xs amber mt-3 flex items-center gap-1.5 relative"><x-ui.icon name="lock" class="w-4 h-4" />Hanya admin yang dapat melatih ulang model.</p>
        @endif
    </section>

    <section class="glass p-5">
        <h2 class="section-title">Riwayat Model</h2>
        <p class="text-xs muted mt-0.5">5 pelatihan terakhir</p>
        <div class="mt-3 divide-y divide-white/5">
            @forelse($runs as $r)
                @php $auc = $r->data['ringkasan']['auc_roc'] ?? null; @endphp
                <div class="flex items-center gap-3 py-2.5">
                    <span class="w-8 h-8 rounded-[10px] flex items-center justify-center text-xs font-bold num {{ $loop->first ? 'bg-[#22a052]/25 text-[#7ee2a0]' : 'bg-white/5 muted' }}">#{{ $r->id }}</span>
                    <span class="flex-1 min-w-0"><span class="block text-sm">{{ $r->created_at->translatedFormat('d M Y, H:i') }}</span>
                        <span class="block text-xs muted">{{ collect($r->data['spesies'] ?? [])->sum('n_kehadiran') }} titik latih · {{ $r->data['jumlah_insiden_operator'] ?? 0 }} input operator</span></span>
                    @if($auc)<span class="text-sm font-semibold num {{ $aucCls($auc) }}">{{ number_format($auc, 3) }}</span>@endif
                    @if($loop->first)<span class="chip !py-0.5 !text-[11px]">aktif</span>@endif
                </div>
            @empty <x-ui.empty icon="brain" title="Belum ada riwayat" /> @endforelse
        </div>
        @if($d)<p class="text-[11px] muted mt-3">Sumber data: {{ implode(' · ', $d['sumber_data']) }}.</p>@endif
    </section>
</div>
@endsection

@push('scripts')
<script>
function trainPanel(initial, statusUrl) {
    return {
        s: initial || {state: 'idle'}, justFinished: false, timer: null,
        init() { if (this.s.state === 'running' && statusUrl) this.poll(); },
        clock() { const e = this.s.elapsed || 0; return `${Math.floor(e / 60)}:${String(e % 60).padStart(2, '0')}`; },
        poll() {
            this.timer = setInterval(async () => {
                try {
                    const r = await fetch(statusUrl, {headers: {Accept: 'application/json'}});
                    if (!r.ok) return;
                    const prev = this.s.state; this.s = await r.json();
                    if (prev === 'running' && this.s.state !== 'running') {
                        clearInterval(this.timer);
                        if (this.s.state === 'done') { this.justFinished = true; setTimeout(() => location.reload(), 1200); }
                    }
                } catch (e) {}
            }, 1500);
        },
    };
}
(() => {
    // peta proyeksi bulan target
    const cells = @json($cells), ranking = @json($rankJs);
    const map = SPATIO.baseMap('pred-map');
    const r = L.canvas({padding: .5});
    cells.forEach(c => L.rectangle([[c[0] - .05, c[1] - .05], [c[0] + .05, c[1] + .05]], {renderer: r, stroke: false, fillColor: SPATIO.zoneColor(c[2]), fillOpacity: .6})
        .bindTooltip(`${c[4]} · ${Math.round(c[3])} (${c[2]})`).addTo(map));
    SPATIO.borders(map, {opacity: .3}).addTo(map);
    // label peringkat di sel tertinggi tiap kabupaten
    ranking.forEach((k, i) => {
        const best = cells.filter(c => c[4] === k.kab).sort((a, b) => b[3] - a[3])[0];
        if (best) L.marker([best[0], best[1]], {icon: L.divIcon({className: '', iconSize: [24, 24], iconAnchor: [12, 12],
            html: `<span style="display:flex;width:24px;height:24px;border-radius:8px;align-items:center;justify-content:center;font:700 11px Poppins;color:#fff;background:${i < 3 ? '#e5484d' : '#0b2c21'};border:1.5px solid #fff;box-shadow:0 4px 10px rgba(0,0,0,.5)">${i + 1}</span>`})})
            .bindTooltip(`#${i + 1} ${k.kab}`).addTo(map);
    });
    if (cells.length) map.fitBounds(cells.map(c => [c[0], c[1]]), {padding: [16, 16]});

    @if($d)
    const sp = @json($spJs);
    const colors = @json($spColors);
    const rc = document.getElementById('rocChart');
    if (rc) new Chart(rc, {
        type: 'line',
        data: {datasets: [
            ...Object.entries(sp).map(([k, v]) => ({label: `${v.label} (AUC ${v.ens.toFixed(2)})`, data: v.roc.map(([x, y]) => ({x, y})), borderColor: colors[k], backgroundColor: colors[k], pointRadius: 0, tension: .15, borderWidth: 2})),
            {label: 'Acak (AUC 0,50)', data: [{x: 0, y: 0}, {x: 1, y: 1}], borderColor: 'rgba(255,255,255,.3)', borderDash: [5, 5], pointRadius: 0, borderWidth: 1.5},
        ]},
        options: {responsive: true, maintainAspectRatio: false, parsing: false,
            plugins: {legend: {position: 'bottom', labels: {usePointStyle: true, boxWidth: 7, boxHeight: 7, padding: 12, color: '#c9dbd4', font: {size: 11}}},
                tooltip: {callbacks: {label: c => ` ${c.dataset.label.split(' (')[0]}: FPR ${c.parsed.x.toFixed(2)}, TPR ${c.parsed.y.toFixed(2)}`}}},
            scales: {x: {type: 'linear', min: 0, max: 1, title: {display: true, text: 'False positive rate (1 − spesifisitas)'}, grid: {color: 'rgba(158,214,190,.08)'}},
                y: {min: 0, max: 1, title: {display: true, text: 'True positive rate (sensitivitas)'}, grid: {color: 'rgba(158,214,190,.08)'}}}}
    });
    const thr = {id: 'thr', afterDatasetsDraw(c) {
        const {ctx, chartArea: a, scales: {y}} = c;
        [[.7, '#f2c94c'], [.8, '#5fd38a']].forEach(([v, col]) => { const py = y.getPixelForValue(v); ctx.save(); ctx.setLineDash([4, 4]); ctx.strokeStyle = col; ctx.globalAlpha = .7;
            ctx.beginPath(); ctx.moveTo(a.left, py); ctx.lineTo(a.right, py); ctx.stroke(); ctx.restore(); });
    }};
    new Chart(document.getElementById('aucChart'), {
        type: 'bar', plugins: [thr],
        data: {labels: Object.values(sp).map(v => v.label.replace(' Sumatera', '')), datasets: [
            {label: 'Random Forest', data: Object.values(sp).map(v => v.rf), backgroundColor: 'rgba(91,156,245,.75)', borderRadius: 4},
            {label: 'XGBoost', data: Object.values(sp).map(v => v.xgb), backgroundColor: 'rgba(155,135,245,.75)', borderRadius: 4},
            {label: 'Ensemble', data: Object.values(sp).map(v => v.ens), backgroundColor: '#5fd38a', borderRadius: 4},
        ]},
        options: {responsive: true, maintainAspectRatio: false, interaction: {mode: 'index', intersect: false},
            plugins: {legend: {position: 'bottom', labels: {usePointStyle: true, boxWidth: 7, boxHeight: 7, padding: 14, color: '#c9dbd4'}}, tooltip: {callbacks: {label: c => ` ${c.dataset.label}: ${c.parsed.y.toFixed(3)}`}}},
            scales: {x: {grid: {display: false}}, y: {min: .5, max: 1, border: {display: false}, ticks: {stepSize: .1}}}}
    });
    @endif
})();
</script>
@endpush

@extends('layouts.app')

@section('content')
@php
    use App\Models\RiskScore;
    $peak = $seasonal->sortDesc()->keys()->first();
    $low = $seasonal->sort()->keys()->first();
    $topFactor = $factors->keys()->first();
    $distColors = ['Perkebunan' => '#e5484d', 'Permukiman' => '#f2c94c', 'Hutan' => '#5b9cf5', 'Ternak' => '#9b87f5', 'Lainnya' => '#3fbf5f'];
    $factorIcons = ['Jarak ke Hutan Konservasi' => 'tree', 'Kedekatan Permukiman' => 'home', 'Kepadatan Permukiman' => 'home', 'Curah Hujan (Musim)' => 'rain', 'Anomali Curah Hujan' => 'rain', 'Musim (Bulan)' => 'calendar', 'Elevasi' => 'mountain', 'Kemiringan Lereng' => 'mountain', 'Di Dalam Kawasan Konservasi' => 'tree'];
    $factorNotes = ['Jarak ke Hutan Konservasi' => 'Makin dekat ke kawasan konservasi, makin sering satwa terlihat.', 'Kedekatan Permukiman' => 'Jarak sel ke desa/kota terdekat (keterpaparan).',
        'Curah Hujan (Musim)' => 'Curah hujan bulanan memengaruhi pergerakan satwa.', 'Anomali Curah Hujan' => 'Bulan lebih basah/kering dari rata-rata tahunan.',
        'Musim (Bulan)' => 'Pola siklus bulanan.', 'Kepadatan Permukiman' => 'Jumlah permukiman dalam radius 10 km.', 'Elevasi' => 'Ketinggian dari permukaan laut.', 'Kemiringan Lereng' => 'Kecuraman medan.'];
    $mMin = $matrix->flatten()->min() ?? 0; $mMax = max($mMin + 1, $matrix->flatten()->max() ?? 1);
    $heat = function ($v) use ($mMin, $mMax) { // warna sel matriks relatif min-max: hijau -> kuning -> merah
        $t = max(0, min(1, ($v - $mMin) / ($mMax - $mMin)));
        $stops = [[63,191,95], [243,197,30], [229,72,77]];
        [$a, $b, $u] = $t < .5 ? [$stops[0], $stops[1], $t / .5] : [$stops[1], $stops[2], ($t - .5) / .5];
        return sprintf('rgba(%d,%d,%d,%.2f)', $a[0] + ($b[0]-$a[0])*$u, $a[1] + ($b[1]-$a[1])*$u, $a[2] + ($b[2]-$a[2])*$u, .25 + $t * .6);
    };
    $maxProv = max(1, $byProv->max() ?? 1);
@endphp
<x-ui.page-header title="Analitik Data Konflik" subtitle="Analisis mendalam untuk memahami pola, tren, dan faktor risiko konflik manusia–satwa liar." />

<form data-autosubmit class="glass p-3 grid grid-cols-2 lg:grid-cols-[1.2fr_1.2fr_.8fr_1.3fr_auto] gap-3 mb-4 stagger">
    <x-ui.field label="Area Studi" icon="layers"><select name="provinsi"><option value="">Seluruh Sumatra</option>@foreach(RiskScore::PROVINSI as $p)<option @selected($f['provinsi']===$p)>{{ $p }}</option>@endforeach</select></x-ui.field>
    <x-ui.field label="Jenis Satwa" icon="paw"><select name="species">@foreach(RiskScore::SPECIES as $k=>$v)<option value="{{ $k }}" @selected($f['species']===$k)>{{ $v }}</option>@endforeach</select></x-ui.field>
    <x-ui.field label="Tahun" icon="calendar"><select name="tahun"><option value="">Semua</option>@foreach($years as $y)<option @selected($f['tahun']===$y)>{{ $y }}</option>@endforeach</select></x-ui.field>
    <x-ui.field label="Periode" icon="rain"><div class="flex items-center gap-2">
        <select name="dari_bulan" aria-label="Dari bulan">@foreach(RiskScore::BULAN as $k=>$v)<option value="{{ $k }}" @selected($f['dari_bulan']===$k)>{{ mb_substr($v,0,3) }}</option>@endforeach</select><span class="muted">–</span>
        <select name="sampai_bulan" aria-label="Sampai bulan">@foreach(RiskScore::BULAN as $k=>$v)<option value="{{ $k }}" @selected($f['sampai_bulan']===$k)>{{ mb_substr($v,0,3) }}</option>@endforeach</select></div></x-ui.field>
    <button class="btn-green col-span-2 lg:col-span-1 !px-5"><x-ui.icon name="filter" class="w-4 h-4" />Terapkan Filter</button>
</form>

{{-- KPI --}}
<div class="grid grid-cols-2 md:grid-cols-3 xl:grid-cols-6 gap-3 mb-4 stagger">
    @foreach([
        ['database', 'Total insiden', number_format($kpi['total'], 0, ',', '.'), 'sesuai filter', '#5fd38a'],
        ['area', 'Kabupaten terdampak', $kpi['kabupaten'], 'kabupaten/kota', '#5b9cf5'],
        ['warning', 'Insiden zona tinggi', $kpi['pct_tinggi'].'%', 'Tinggi + Sangat Tinggi', '#e5484d'],
        ['target', 'Skor risiko rata-rata', $kpi['skor'] ?: '–', 'di lokasi insiden', '#f08a24'],
        ['paw', 'Satwa terbanyak', $kpi['satwa'] ? RiskScore::SPECIES[$kpi['satwa']] : '–', ($bySpecies[$kpi['satwa']] ?? 0).' insiden', '#9b87f5'],
        ['map-pin', 'Jenis konflik utama', $kpi['jenis'] ?? '–', ($dist[$kpi['jenis']] ?? 0).' insiden', '#f2c94c'],
    ] as [$ic, $label, $val, $sub, $c])
        <div class="stat spot !p-4">
            <div class="flex items-center gap-2 text-[12.5px] text-[#dbe7e3]"><span class="w-7 h-7 rounded-lg flex items-center justify-center" style="background:{{ $c }}22;color:{{ $c }}"><x-ui.icon :name="$ic" class="w-4 h-4" /></span>{{ $label }}</div>
            <div class="{{ preg_match('/^[\d.,%–]+$/u', (string) $val) ? 'text-[22px] num' : 'text-[16px]' }} font-bold mt-2.5 leading-tight" title="{{ $val }}">{{ $val }}</div>
            <div class="text-xs muted mt-0.5">{{ $sub }}</div>
        </div>
    @endforeach
</div>

{{-- tren & distribusi --}}
<div class="grid grid-cols-1 xl:grid-cols-[1.6fr_1fr] gap-4 mb-4 stagger">
    <section class="glass spot p-5">
        <div class="flex items-start justify-between"><div><h2 class="section-title">Tren Insiden Konflik</h2>
            <p class="text-xs muted mt-0.5">{{ $f['tahun'] ? 'Per bulan, tahun '.$f['tahun'] : 'Per tahun' }} · ditumpuk menurut jenis konflik</p></div>
            <span class="chip num">{{ number_format($total, 0, ',', '.') }} insiden</span></div>
        <div class="h-[270px] mt-3">@if($total)<canvas id="trendChart" role="img" aria-label="Grafik tren insiden konflik"></canvas>@else<x-ui.empty icon="chart" title="Tidak ada insiden" text="Coba ubah filter area, satwa, atau tahun." />@endif</div>
    </section>
    <section class="glass spot p-5">
        <h2 class="section-title">Distribusi Konflik</h2>
        <p class="text-xs muted mt-0.5">Menurut jenis lokasi konflik</p>
        <div class="grid grid-cols-[150px_1fr] items-center gap-4 mt-4">
            <div class="relative h-[150px]"><canvas id="distChart" role="img" aria-label="Diagram distribusi jenis konflik"></canvas>
                <div class="absolute inset-0 flex flex-col items-center justify-center pointer-events-none"><span class="text-xs muted">Total</span><span class="text-[24px] font-bold leading-tight num">{{ number_format($total, 0, ',', '.') }}</span><span class="text-xs muted">insiden</span></div></div>
            <div class="space-y-3 text-sm">
                @foreach($dist as $j => $n)
                    <div><div class="flex items-center gap-2"><span class="w-3 h-3 rounded-full" style="background:{{ $distColors[$j] ?? '#888' }}"></span><span class="flex-1">{{ $j }}</span><span class="font-semibold num">{{ $total ? round($n / $total * 100) : 0 }}%</span></div>
                        <div class="text-[11px] muted pl-5 num">{{ $n }} insiden</div></div>
                @endforeach
            </div>
        </div>
        <div class="mt-5 pt-4 border-t border-white/10 flex flex-wrap gap-1.5">
            @foreach($bySpecies->sortDesc() as $sp => $n)<a href="{{ request()->fullUrlWithQuery(['species' => $sp]) }}" class="chip hover:border-[#5fd38a]/40 transition"><x-ui.icon name="paw" class="w-3 h-3" />{{ RiskScore::SPECIES[$sp] ?? $sp }} <b class="text-white num">{{ $n }}</b></a>@endforeach
        </div>
    </section>
</div>

{{-- pola musiman & faktor --}}
<div class="grid grid-cols-1 xl:grid-cols-[1.6fr_1fr] gap-4 mb-4 stagger">
    <section class="glass spot p-5">
        <div class="flex items-start justify-between gap-3"><div><h2 class="section-title">Pola Musiman</h2>
            <p class="text-xs muted mt-0.5">Jumlah insiden per bulan (semua tahun) dibandingkan skor risiko model · {{ RiskScore::SPECIES[$f['species']] }}</p></div>
            @if($peak)<span class="chip"><x-ui.icon name="arrow-up" class="w-3 h-3 red" />Puncak {{ RiskScore::BULAN[$peak] }}</span>@endif</div>
        <div class="h-[260px] mt-3"><canvas id="seasonChart" role="img" aria-label="Grafik pola musiman insiden dan skor risiko"></canvas></div>
    </section>
    <section class="glass spot p-5">
        <h2 class="section-title">Faktor Risiko Dominan</h2>
        <p class="text-xs muted mt-0.5">Kontribusi relatif terhadap skor risiko (permutation importance)</p>
        <div class="space-y-3.5 mt-4">
            @forelse($factors as $name => $pct)
                <div title="{{ $factorNotes[$name] ?? '' }}">
                    <div class="flex items-center gap-2 text-sm mb-1.5"><x-ui.icon :name="$factorIcons[$name] ?? 'info'" class="w-4 h-4 green" /><span class="flex-1">{{ $name }}</span><span class="font-semibold num">{{ $pct }}%</span></div>
                    <div class="progress"><span style="width:{{ min(100, $pct / max($factors->max(),1) * 100) }}%;background:linear-gradient(90deg,#1f8f4b,#5fd38a)"></span></div>
                    @if(isset($factorNotes[$name]) && $loop->index < 2)<p class="text-[11px] muted mt-1">{{ $factorNotes[$name] }}</p>@endif
                </div>
            @empty <x-ui.empty icon="brain" title="Belum ada hasil model" /> @endforelse
        </div>
    </section>
</div>

{{-- matriks satwa x bulan --}}
<section class="glass p-5 mb-4">
    <div class="flex flex-wrap items-start justify-between gap-3 mb-4"><div><h2 class="section-title">Matriks Risiko Satwa × Bulan</h2>
        <p class="text-xs muted mt-0.5">Skor risiko rata-rata per jenis satwa setiap bulan · {{ $f['provinsi'] ?? 'Seluruh Sumatra' }} · makin merah makin berisiko</p></div>
        <div class="flex items-center gap-2 text-xs muted">Rendah<span class="w-28 h-2 rounded-full" style="background:linear-gradient(90deg,rgba(63,191,95,.4),rgba(243,197,30,.6),rgba(229,72,77,.85))"></span>Tinggi</div></div>
    <div class="overflow-x-auto">
        <table class="w-full text-[13px] border-separate" style="border-spacing:4px">
            <thead><tr><th class="text-left font-medium muted pr-3">Satwa</th>@foreach(RiskScore::BULAN as $m => $b)<th class="font-medium muted {{ $m === $f['bulan'] ? '!text-white' : '' }}">{{ mb_substr($b, 0, 3) }}</th>@endforeach</tr></thead>
            <tbody>
            @foreach(RiskScore::SPECIES as $sp => $label)
                @continue(!$matrix->has($sp))
                <tr class="{{ $sp === 'semua' ? 'font-semibold' : '' }}">
                    <td class="pr-3 whitespace-nowrap {{ $f['species'] === $sp ? 'green' : '' }}"><a href="{{ request()->fullUrlWithQuery(['species' => $sp]) }}" class="hover:underline">{{ $label }}</a></td>
                    @foreach(range(1, 12) as $m)
                        @php $v = $matrix[$sp][$m] ?? 0; @endphp
                        <td class="text-center rounded-md py-2 num {{ $m === $f['bulan'] ? 'ring-1 ring-white/40' : '' }}" style="background:{{ $heat($v) }}" title="{{ $label }} · {{ RiskScore::BULAN[$m] }}: {{ $v }}">{{ number_format($v, 1) }}</td>
                    @endforeach
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
</section>

{{-- sebaran wilayah & validasi --}}
<div class="grid grid-cols-1 xl:grid-cols-[1fr_1fr_1.1fr] gap-4 mb-4 stagger">
    <section class="glass spot p-5">
        <h2 class="section-title">Insiden per Provinsi</h2>
        <p class="text-xs muted mt-0.5">Jumlah catatan sesuai filter</p>
        <div class="space-y-3 mt-4">
            @forelse($byProv as $p => $n)
                <a href="{{ request()->fullUrlWithQuery(['provinsi' => $p]) }}" class="block group">
                    <div class="flex justify-between text-sm mb-1"><span class="group-hover:text-[#7ee2a0] transition">{{ $p }}</span><b class="num">{{ $n }}</b></div>
                    <div class="progress"><span style="width:{{ $n / $maxProv * 100 }}%;background:linear-gradient(90deg,#1f8f4b,#5fd38a)"></span></div>
                </a>
            @empty <x-ui.empty icon="layers" title="Tidak ada data" /> @endforelse
        </div>
    </section>
    <section class="glass spot p-5">
        <h2 class="section-title">Kabupaten Terbanyak</h2>
        <p class="text-xs muted mt-0.5">8 kabupaten/kota dengan insiden terbanyak</p>
        <div class="mt-3 divide-y divide-white/5">
            @forelse($byKab as $k)
                <a href="{{ route('risk.map', ['provinsi' => $k->provinsi, 'kab' => $k->kabupaten, 'species' => $f['species']]) }}" class="flex items-center gap-3 py-2 hover:bg-white/[.03] rounded-lg px-1 transition">
                    <span class="w-6 h-6 rounded-md text-[11px] font-bold num flex items-center justify-center bg-white/5 muted">{{ $loop->iteration }}</span>
                    <span class="flex-1 min-w-0"><span class="block text-sm truncate">{{ $k->kabupaten }}</span><span class="block text-[11px] muted">{{ $k->provinsi }}</span></span>
                    <span class="chip num">{{ $k->n }}</span>
                </a>
            @empty <x-ui.empty icon="area" title="Tidak ada data" /> @endforelse
        </div>
    </section>
    <section class="glass spot p-5">
        <h2 class="section-title">Kesesuaian Zona Risiko</h2>
        <p class="text-xs muted mt-0.5">Proporsi insiden di tiap zona dibandingkan proporsi luas wilayahnya</p>
        @if($total)
            <div class="rounded-xl bg-[#22a052]/10 border border-[#5fd38a]/25 p-3.5 mt-4">
                <p class="text-sm leading-relaxed"><b class="text-white num">{{ $highInc }}%</b> insiden berada di zona Tinggi/Sangat Tinggi yang hanya mencakup <b class="text-white num">{{ $highArea }}%</b> wilayah
                    @if($lift)— <b class="green">{{ $lift }}×</b> lebih padat dari sebaran acak.@endif</p>
            </div>
            <div class="h-[170px] mt-3"><canvas id="validChart" role="img" aria-label="Perbandingan proporsi insiden dan luas wilayah per zona"></canvas></div>
            <p class="text-[11px] muted mt-2 flex gap-1.5"><x-ui.icon name="info" class="w-3.5 h-3.5 flex-none mt-px" />Insiden GBIF juga dipakai sebagai data latih, jadi angka ini menunjukkan konsistensi, bukan validasi independen. Gunakan data BKSDA/operator untuk validasi.</p>
        @else <x-ui.empty icon="target" title="Tidak ada insiden" /> @endif
    </section>
</div>

{{-- insight --}}
<section class="glass p-5 grid grid-cols-1 md:grid-cols-[auto_1fr_auto] items-start gap-5">
    <span class="stat-icon !w-14 !h-14 !rounded-2xl bg-gradient-to-br from-[#27ad5a] to-[#14743a] shadow-[0_10px_30px_-10px_rgba(34,160,82,.9)]"><x-ui.icon name="sparkle" class="!w-7 !h-7" /></span>
    <div>
        <h2 class="section-title">Insight Spasial-Temporal</h2>
        @if($seasonal->isNotEmpty())
            <ul class="text-sm text-[#dbe7e3] mt-2 space-y-1.5 leading-relaxed max-w-[90ch]">
                <li class="flex gap-2"><x-ui.icon name="calendar" class="w-4 h-4 green flex-none mt-0.5" /><span>Risiko {{ strtolower(RiskScore::SPECIES[$f['species']]) }} {{ $f['provinsi'] ? 'di '.$f['provinsi'] : 'di Sumatra' }} paling tinggi pada <b class="text-white">{{ RiskScore::BULAN[$peak] }}</b> (skor {{ round($seasonal[$peak], 1) }}) dan terendah pada <b class="text-white">{{ RiskScore::BULAN[$low] }}</b> ({{ round($seasonal[$low], 1) }}).</span></li>
                <li class="flex gap-2"><x-ui.icon name="map-pin" class="w-4 h-4 green flex-none mt-0.5" /><span>Wilayah berisiko tertinggi pada periode terpilih: {{ $topKab->map(fn($k) => $k->kabupaten.' ('.$k->provinsi.')')->join(', ', ' dan ') }}.</span></li>
                <li class="flex gap-2"><x-ui.icon name="brain" class="w-4 h-4 green flex-none mt-0.5" /><span>Faktor paling berpengaruh: <b class="text-white">{{ $topFactor }}</b>{{ $factors->keys()->get(1) ? ', disusul '.$factors->keys()->get(1) : '' }}.</span></li>
                @if($kpi['jenis'])<li class="flex gap-2"><x-ui.icon name="paw" class="w-4 h-4 green flex-none mt-0.5" /><span>Konflik paling banyak terjadi di area <b class="text-white">{{ strtolower($kpi['jenis']) }}</b>{{ $kpi['satwa'] ? ', didominasi '.RiskScore::SPECIES[$kpi['satwa']] : '' }}.</span></li>@endif
            </ul>
        @else
            <p class="text-sm muted mt-2">Belum ada data model untuk filter ini.</p>
        @endif
    </div>
    <a href="{{ route('risk.map', ['species' => $f['species'], 'provinsi' => $f['provinsi'], 'bulan' => $peak ?? now()->month]) }}" class="btn-green self-center">Lihat di Peta <x-ui.icon name="arrow-right" class="w-4 h-4" /></a>
</section>
@endsection

@push('scripts')
<script>
(() => {
    const colors = @json($distColors);
    const trend = @json($trend);
    const tc = document.getElementById('trendChart');
    if (tc) new Chart(tc, {
        type: 'bar',
        data: {labels: @json($labels), datasets: Object.entries(trend).map(([k, v]) => ({label: k, data: v, backgroundColor: colors[k] || '#888', borderRadius: 3, maxBarThickness: 26}))},
        options: {responsive: true, maintainAspectRatio: false, interaction: {mode: 'index', intersect: false},
            plugins: {legend: {align: 'end', labels: {usePointStyle: true, boxWidth: 7, boxHeight: 7, color: '#c9dbd4'}}},
            scales: {x: {stacked: true, grid: {display: false}}, y: {stacked: true, beginAtZero: true, border: {display: false}, ticks: {precision: 0, maxTicksLimit: 5}}}}
    });
    const dist = @json($dist);
    new Chart(document.getElementById('distChart'), {
        type: 'doughnut',
        data: {labels: Object.keys(dist), datasets: [{data: Object.values(dist), backgroundColor: Object.keys(dist).map(k => colors[k] || '#888'), borderWidth: 3, borderColor: '#0a2a20', borderRadius: 4, hoverOffset: 6}]},
        options: {cutout: '70%', responsive: true, maintainAspectRatio: false, plugins: {legend: {display: false}}}
    });
    const season = @json($seasonal), inc = @json($seasonInc);
    const sc = document.getElementById('seasonChart');
    if (sc) {
        const g = sc.getContext('2d').createLinearGradient(0, 0, 0, 260); g.addColorStop(0, 'rgba(229,72,77,.25)'); g.addColorStop(1, 'rgba(229,72,77,0)');
        new Chart(sc, {
            data: {labels: ['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'], datasets: [
                {type: 'bar', label: 'Jumlah insiden', data: inc, backgroundColor: 'rgba(95,211,138,.45)', borderRadius: 5, yAxisID: 'y', order: 2},
                {type: 'line', label: 'Skor risiko model', data: Array.from({length: 12}, (_, i) => +(+(season[i + 1] ?? 0)).toFixed(1)), borderColor: '#e5484d', backgroundColor: g, fill: true, tension: .35, yAxisID: 'y1', order: 1},
            ]},
            options: {responsive: true, maintainAspectRatio: false, interaction: {mode: 'index', intersect: false},
                plugins: {legend: {align: 'end', labels: {usePointStyle: true, boxWidth: 7, boxHeight: 7, color: '#c9dbd4'}}},
                scales: {x: {grid: {display: false}}, y: {beginAtZero: true, border: {display: false}, ticks: {precision: 0, maxTicksLimit: 5}, title: {display: true, text: 'Insiden'}},
                    y1: {position: 'right', beginAtZero: true, grid: {display: false}, border: {display: false}, title: {display: true, text: 'Skor risiko'}}}}
        });
    }
    const v = @json($validation);
    const vc = document.getElementById('validChart');
    if (vc) new Chart(vc, {
        type: 'bar',
        data: {labels: Object.keys(v), datasets: [
            {label: '% luas wilayah', data: Object.values(v).map(x => x.area), backgroundColor: 'rgba(158,214,190,.25)', borderRadius: 4},
            {label: '% insiden', data: Object.values(v).map(x => x.insiden), backgroundColor: Object.values(v).map(x => x.color), borderRadius: 4},
        ]},
        options: {responsive: true, maintainAspectRatio: false, plugins: {legend: {align: 'end', labels: {usePointStyle: true, boxWidth: 7, boxHeight: 7, color: '#c9dbd4'}},
            tooltip: {callbacks: {label: c => ` ${c.dataset.label}: ${c.parsed.y}%`}}},
            scales: {x: {grid: {display: false}}, y: {beginAtZero: true, border: {display: false}, ticks: {callback: x => x + '%', maxTicksLimit: 4}}}}
    });
})();
</script>
@endpush

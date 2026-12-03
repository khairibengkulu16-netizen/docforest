@extends('layouts.app')

@section('content')
@php
    use App\Models\{RiskScore, ConflictIncident};
    use App\Http\Controllers\ReportController;
    $tabs = ['rekap' => ['Rekap Risiko', 'chart'], 'zonasi' => ['Peta Zonasi', 'area'], 'konflik' => ['Data Konflik', 'database'], 'kustom' => ['Laporan Kustom', 'report']];
    $fmtMeta = ['pdf' => ['from-[#ef5b4f] to-[#c42f2b]', 'PDF', 'Dokumen siap cetak'], 'xlsx' => ['from-[#27ad5a] to-[#14743a]', 'XLS', 'Tabel lengkap'],
                'geojson' => ['from-[#6aa8f8] to-[#3a78d8]', '{ }', 'Untuk web & QGIS'], 'shp' => ['from-[#a996f8] to-[#7158e2]', 'SHP', 'Untuk ArcGIS/QGIS']];
    $typeIcons = ['rekap' => 'chart', 'hotspot' => 'flame', 'wilayah' => 'layers', 'spesies' => 'paw', 'periode' => 'calendar', 'zonasi' => 'area', 'konflik' => 'database'];
    $keep = array_filter(['species' => $p['species'], 'bulan' => $p['bulan'], 'provinsi' => $p['provinsi'], 'dari' => $p['dari'] ?? null, 'sampai' => $p['sampai'] ?? null, 'jenis' => $p['jenis'] ?? null]);
    $riskFilters = in_array($tab, ['rekap', 'zonasi', 'kustom'], true);
    $incFilters = in_array($tab, ['konflik', 'kustom'], true);
    $ranges = ['Sangat Tinggi' => '75 – 100', 'Tinggi' => '50 – 74', 'Sedang' => '25 – 49', 'Rendah' => '0 – 24'];
@endphp
<x-ui.page-header :title="$tab === 'kustom' ? 'Laporan Kustom' : 'Laporan & Ekspor Data'"
    :subtitle="$tab === 'kustom' ? 'Buat laporan sesuai kebutuhan dengan memilih periode, area, dan jenis data yang diinginkan.' : 'Unduh laporan dan data dalam berbagai format untuk kebutuhan analisis dan dokumentasi.'" />

<div x-data="{jenis: '{{ $tab === 'zonasi' ? 'zonasi' : ($tab === 'konflik' ? 'konflik' : ($laporan ?? 'rekap')) }}', format: 'pdf', busy: false, spatial: @js(collect(ReportController::TYPES)->map(fn($t) => $t[1])), titles: @js(collect(ReportController::TYPES)->map(fn($t) => $t[0]))}">
<nav class="glass px-2 mb-4 flex overflow-x-auto" aria-label="Jenis laporan">
    @foreach($tabs as $k => [$label, $icon])
        <a href="{{ route('risk.reports', ['tab' => $k] + $keep) }}" class="tab inline-flex items-center gap-2 {{ $tab === $k ? 'active' : '' }}" @if($tab === $k) aria-current="page" @endif><x-ui.icon :name="$icon" class="w-4 h-4" />{{ $label }}</a>
    @endforeach
</nav>

<form data-autosubmit class="glass p-3 grid grid-cols-2 lg:grid-cols-5 gap-3 mb-4">
    @if($riskFilters)
        <x-ui.field label="Jenis Satwa" icon="paw"><select name="species">@foreach(RiskScore::SPECIES as $k=>$v)<option value="{{ $k }}" @selected($p['species']===$k)>{{ $v }}</option>@endforeach</select></x-ui.field>
        <x-ui.field label="Bulan (peta risiko)" icon="calendar"><select name="bulan">@foreach(RiskScore::BULAN as $k=>$v)<option value="{{ $k }}" @selected($p['bulan']===$k)>{{ $v }}</option>@endforeach</select></x-ui.field>
    @else
        <input type="hidden" name="bulan" value="{{ $p['bulan'] }}">
        <x-ui.field label="Jenis Satwa" icon="paw"><select name="species">@foreach(RiskScore::SPECIES as $k=>$v)<option value="{{ $k }}" @selected($p['species']===$k)>{{ $k==='semua' ? 'Semua' : $v }}</option>@endforeach</select></x-ui.field>
    @endif
    <x-ui.field label="Area" icon="layers"><select name="provinsi"><option value="">Semua Area</option>@foreach(RiskScore::PROVINSI as $pv)<option @selected($p['provinsi']===$pv)>{{ $pv }}</option>@endforeach</select></x-ui.field>
    @if($incFilters)
        <x-ui.field label="Rentang Tanggal Insiden" icon="calendar" class="col-span-2 lg:col-span-1"><div class="flex items-center gap-1"><input type="date" name="dari" value="{{ $p['dari'] ?? '' }}" aria-label="Dari tanggal"><span class="muted">–</span><input type="date" name="sampai" value="{{ $p['sampai'] ?? '' }}" aria-label="Sampai tanggal"></div></x-ui.field>
    @endif
    @if($tab === 'konflik')
        <x-ui.field label="Jenis Konflik" icon="map-pin"><select name="jenis"><option value="">Semua</option>@foreach(ConflictIncident::JENIS as $j)<option @selected(($p['jenis'] ?? null)===$j)>{{ $j }}</option>@endforeach</select></x-ui.field>
    @endif
    <button class="btn-green col-span-2 lg:col-span-1 lg:col-start-5"><x-ui.icon name="filter" class="w-4 h-4" />Terapkan Filter</button>
</form>

<div class="grid grid-cols-1 xl:grid-cols-[1fr_310px] gap-4 stagger">
    <div>
        @if($tab === 'rekap')
            <div class="grid grid-cols-1 lg:grid-cols-[1fr_1.1fr] gap-4">
                <section class="glass p-4">
                    <h2 class="section-title mb-3 px-1">Jenis Laporan</h2>
                    <div class="space-y-1.5">
                    @foreach(array_diff_key(ReportController::TYPES, ['zonasi' => 1, 'konflik' => 1]) as $k => [$label])
                        <label class="flex items-center gap-3 px-3 py-3 rounded-xl cursor-pointer border transition" :class="jenis==='{{ $k }}' ? 'bg-[#1d6a3e]/70 border-[#5fd38a]/40' : 'border-transparent hover:bg-white/[.04]'">
                            <input type="radio" value="{{ $k }}" x-model="jenis" class="sr-only">
                            <span class="w-9 h-9 rounded-xl flex items-center justify-center" :class="jenis==='{{ $k }}' ? 'bg-[#22a052] text-white' : 'bg-white/5 muted'"><x-ui.icon :name="$typeIcons[$k]" class="w-[18px] h-[18px]" /></span>
                            <span class="flex-1 text-[14.5px] font-medium">{{ $label }}</span>
                            <x-ui.icon name="check" class="w-5 h-5 green" x-show="jenis==='{{ $k }}'" />
                        </label>
                    @endforeach
                    </div>
                </section>
                <section class="glass p-4">
                    <h2 class="section-title mb-3 px-1">Preview Laporan</h2>
                    <div class="relative rounded-2xl overflow-hidden min-h-[290px] border border-white/10 flex flex-col p-6 bg-[url('{{ asset('img/hutan-kerinci.jpg') }}')] bg-cover bg-center">
                        <div class="absolute inset-0 bg-gradient-to-b from-[#0b3a28]/60 via-transparent to-[#04150f]/80"></div>
                        <div class="relative flex items-center gap-2 text-2xl font-extrabold tracking-tight"><svg viewBox="0 0 48 56" class="w-8 h-9" fill="currentColor" aria-hidden="true"><path d="M24 2 11 18h6L8 29h8L6 41h14v6h8v-6h14L32 29h8l-9-11h6L24 2Z"/></svg>SPATIO</div>
                        <div class="relative mt-auto">
                            <div class="text-2xl font-bold leading-tight" x-text="titles[jenis]"></div>
                            <div class="text-sm mt-1.5 text-[#dbe7e3]">{{ RiskScore::SPECIES[$p['species']] }} · {{ RiskScore::BULAN[$p['bulan']] }} · {{ $p['provinsi'] ?? 'Seluruh Sumatra' }}</div>
                            <div class="text-xs mt-4 text-[#cfe0da]">Dibuat {{ now()->translatedFormat('d F Y') }}</div>
                        </div>
                    </div>
                </section>
            </div>
        @elseif($tab === 'zonasi')
            <section class="glass p-3">
                <h2 class="section-title px-1 mb-2.5">Peta Zonasi Risiko Konflik · {{ RiskScore::BULAN[$p['bulan']] }}</h2>
                <div class="map-shell h-[540px]"><div id="zone-map" class="map-fill"></div>
                    <div class="legend-box absolute left-3 bottom-3 z-[500] space-y-1.5">
                        @foreach(RiskScore::ZONES as $z => [$min, $c])<div class="flex items-center gap-2"><span class="w-3.5 h-3.5 rounded-[5px]" style="background:{{ $c }}"></span>Zona Risiko {{ $z }}</div>@endforeach
                    </div>
                </div>
            </section>
        @else
            <section class="glass overflow-hidden">
                <div class="overflow-x-auto"><table class="table-modern">
                    <thead><tr><th>No</th><th>Tanggal</th><th>Lokasi</th><th>Jenis Konflik</th><th>Tingkat Risiko</th><th>Koordinat</th><th class="!text-center">Aksi</th></tr></thead>
                    <tbody>
                    @forelse($incidents as $i)
                        <tr><td class="muted num">{{ $incidents->firstItem() + $loop->index }}</td><td class="whitespace-nowrap">{{ $i->tanggal->translatedFormat('d M Y') }}</td>
                            <td><span class="font-medium">{{ $i->lokasi }}</span><div class="text-xs muted">{{ $i->species_label }}</div></td><td>{{ $i->jenis_konflik }}</td>
                            <td><x-ui.risk-badge :zone="$i->tingkat_risiko" /></td>
                            <td class="whitespace-nowrap muted num">{{ number_format($i->lat, 4) }}, {{ number_format($i->lng, 4) }}</td>
                            <td class="text-center"><a href="{{ route('incidents.show', $i) }}" class="icon-btn" aria-label="Lihat {{ $i->lokasi }}"><x-ui.icon name="eye" class="w-[18px] h-[18px]" /></a></td></tr>
                    @empty <tr><td colspan="7"><x-ui.empty icon="database" title="Tidak ada data" text="Ubah filter untuk melihat data konflik." /></td></tr> @endforelse
                    </tbody></table></div>
                @include('risk.partials.pagination', ['paginator' => $incidents])
            </section>
            @if($tab === 'kustom')
                <section class="glass p-4 mt-4">
                    <h2 class="section-title mb-3 px-1">Jenis Data</h2>
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-2 text-sm">
                        @foreach(ReportController::TYPES as $k => [$label])
                            <label class="flex items-center gap-2.5 px-3 py-2.5 rounded-xl border cursor-pointer transition" :class="jenis==='{{ $k }}' ? 'bg-[#1d6a3e]/70 border-[#5fd38a]/40' : 'border-white/10 hover:bg-white/[.04]'">
                                <input type="radio" value="{{ $k }}" x-model="jenis" class="sr-only"><x-ui.icon :name="$typeIcons[$k]" class="w-4 h-4 green" />{{ $label }}</label>
                        @endforeach
                    </div>
                </section>
            @endif
        @endif
    </div>

    <aside class="glass p-4 self-start xl:sticky xl:top-[96px]">
        @if($tab === 'zonasi')
            <h2 class="section-title mb-3">Ringkasan Zonasi</h2>
            <div class="grid grid-cols-2 gap-2 mb-4">
                @foreach($zones as $z => $v)
                    <div class="rounded-xl p-3 text-white relative overflow-hidden" style="background:linear-gradient(160deg,{{ $v['color'] }}e6,{{ $v['color'] }}99)">
                        <x-ui.icon :name="in_array($z,['Sangat Tinggi','Tinggi']) ? 'alert' : ($z==='Sedang' ? 'warning' : 'check')" class="absolute right-2 top-2 w-5 h-5 opacity-60" />
                        <div class="text-xs font-medium">{{ $z }}</div><div class="text-[22px] font-bold num leading-tight mt-1">{{ $v['pct'] }}%</div><div class="text-[11px] opacity-90 num">{{ number_format($v['km2'], 0, ',', '.') }} km²</div></div>
                @endforeach
            </div>
            <div class="text-sm space-y-2 mb-5 rounded-xl bg-white/[.02] border border-white/5 p-3">
                <div class="text-xs muted mb-1">Legenda zonasi</div>
                @foreach($ranges as $z => $r)<div class="flex items-center gap-2"><span class="w-3.5 h-3.5 rounded-[5px]" style="background:{{ RiskScore::ZONES[$z][1] }}"></span><span class="flex-1">Zona {{ $z }}</span><span class="muted text-xs num">{{ $r }}</span></div>@endforeach
            </div>
        @endif
        <h2 class="section-title">{{ $tab === 'zonasi' ? 'Unduh Peta Zonasi' : 'Ekspor Laporan' }}</h2>
        <p class="text-xs muted mb-3 mt-0.5">Pilih format file yang diinginkan</p>
        <form action="{{ route('reports.export') }}" class="space-y-2" @submit="busy=true; setTimeout(()=>busy=false, 4000)">
            @foreach($keep as $k => $v)<input type="hidden" name="{{ $k }}" value="{{ $v }}">@endforeach
            <input type="hidden" name="laporan" :value="jenis">
            @foreach(ReportController::FORMATS as $k => $label)
                @php $geo = in_array($k, ['geojson','shp']); @endphp
                <label class="flex items-center gap-3 px-3 py-2.5 rounded-xl border cursor-pointer transition"
                       :class="[format==='{{ $k }}' ? 'bg-[#1d6a3e]/70 border-[#5fd38a]/50' : 'border-white/10 hover:bg-white/[.04]', {{ $geo ? 'true' : 'false' }} && !spatial[jenis] && 'opacity-35 pointer-events-none']">
                    <input type="radio" name="format" value="{{ $k }}" x-model="format" class="sr-only">
                    <span class="w-9 h-9 rounded-xl flex items-center justify-center text-[10px] font-extrabold bg-gradient-to-br {{ $fmtMeta[$k][0] }}">{{ $fmtMeta[$k][1] }}</span>
                    <span class="flex-1"><span class="block text-[14.5px] font-medium">{{ $label }}@if($k==='pdf') <span class="text-[11px] green font-semibold">· Rekomendasi</span>@endif</span><span class="block text-xs muted">{{ $fmtMeta[$k][2] }}</span></span>
                    <span class="w-4 h-4 rounded-full border-2 flex items-center justify-center" :class="format==='{{ $k }}' ? 'border-[#5fd38a]' : 'border-white/25'"><span class="w-2 h-2 rounded-full bg-[#5fd38a]" x-show="format==='{{ $k }}'"></span></span>
                </label>
            @endforeach
            <p x-show="!spatial[jenis]" class="text-xs muted flex gap-1.5"><x-ui.icon name="info" class="w-4 h-4 flex-none" />Laporan ini tidak berisi data spasial; GeoJSON/Shapefile tidak tersedia.</p>
            <button class="btn-green w-full !mt-4 !py-3" :disabled="busy" @click="if(!spatial[jenis] && ['geojson','shp'].includes(format)) format='pdf'">
                <x-ui.icon name="download" class="w-4 h-4" /><span x-text="busy ? 'Menyiapkan file…' : 'Unduh Laporan'"></span></button>
        </form>
    </aside>
</div>
</div>
@endsection

@if($tab === 'zonasi')
@push('scripts')
<script>
(() => {
    const map = SPATIO.baseMap('zone-map');
    const r = L.canvas({padding: .5});
    const cells = @json($cells);
    cells.forEach(c => L.rectangle([[c[0] - .05, c[1] - .05], [c[0] + .05, c[1] + .05]], {renderer: r, stroke: false, fillColor: SPATIO.zoneColor(c[2]), fillOpacity: .62})
        .bindTooltip(`${c[4]} · skor ${c[3]} (${c[2]})`).addTo(map));
    SPATIO.borders(map, {opacity: .45}).addTo(map);
    if (cells.length && cells.length < 3000) map.fitBounds(cells.map(c => [c[0], c[1]]));
})();
</script>
@endpush
@endif

@extends('layouts.app')

@section('content')
@php use App\Models\RiskScore; @endphp
<x-ui.page-header title="Peta Risiko Konflik" subtitle="Visualisasi sebaran risiko konflik manusia–satwa liar berdasarkan data spasial dan temporal.">
    <span class="chip"><x-ui.icon name="paw" class="w-3.5 h-3.5" />{{ RiskScore::SPECIES[$f['species']] }}</span>
    <span class="chip"><x-ui.icon name="calendar" class="w-3.5 h-3.5" />{{ RiskScore::BULAN[$f['bulan']] }}</span>
</x-ui.page-header>

<form data-autosubmit class="grid grid-cols-2 lg:grid-cols-[1.2fr_1.2fr_.8fr_1fr_auto] gap-3 mb-4 stagger">
    @if(request('kab'))<input type="hidden" name="kab" value="{{ request('kab') }}">@endif
    <x-ui.field label="Area Studi" icon="layers"><select name="provinsi"><option value="">Seluruh Sumatra</option>@foreach(RiskScore::PROVINSI as $p)<option @selected($f['provinsi']===$p)>{{ $p }}</option>@endforeach</select></x-ui.field>
    <x-ui.field label="Jenis Satwa" icon="paw"><select name="species">@foreach(RiskScore::SPECIES as $k=>$v)<option value="{{ $k }}" @selected($f['species']===$k)>{{ $v }}</option>@endforeach</select></x-ui.field>
    <x-ui.field label="Tahun (titik konflik)" icon="calendar"><select name="tahun"><option value="">Semua tahun</option>@foreach($years as $y)<option @selected($f['tahun']===$y)>{{ $y }}</option>@endforeach</select></x-ui.field>
    <x-ui.field label="Bulan" icon="rain"><select name="bulan">@foreach(RiskScore::BULAN as $k=>$v)<option value="{{ $k }}" @selected($f['bulan']===$k)>{{ $v }}</option>@endforeach</select></x-ui.field>
    <button class="btn-green col-span-2 lg:col-span-1 !px-5"><x-ui.icon name="filter" class="w-4 h-4" />Terapkan Filter</button>
</form>

<div x-data="riskMap()" class="grid grid-cols-1 xl:grid-cols-[1fr_250px_300px] gap-4 stagger">
    <section class="glass p-2">
        <div class="map-shell h-[62dvh] min-h-[360px] sm:h-[max(560px,calc(100dvh-290px))]">
            <div id="risk-map" class="map-fill"></div>
            <div class="legend-box absolute left-3 bottom-3 z-[500] flex flex-wrap gap-x-4 gap-y-1">
                @foreach(['Tinggi' => '#e5322d', 'Sedang' => '#f3c51e', 'Rendah' => '#3fbf5f'] as $z => $c)
                    <span class="flex items-center gap-1.5"><span class="w-3.5 h-3.5 rounded-[5px]" style="background:{{ $c }}"></span>Risiko {{ $z }}</span>
                @endforeach
            </div>
        </div>
    </section>

    <div class="space-y-4">
        <section class="glass p-4">
            <h2 class="section-title !text-[15px] mb-3">Legenda Risiko</h2>
            <div class="space-y-3 text-sm">
                @foreach(RiskScore::ZONES as $z => [$min, $c])
                    <div>
                        <div class="flex items-center gap-2 mb-1"><span class="w-3 h-3 rounded-full" style="background:{{ $c }};box-shadow:0 0 10px {{ $c }}66"></span><span class="flex-1">{{ $z }}</span><span class="muted text-xs num">{{ $zoneShare[$z] }}%</span></div>
                        <div class="progress !h-1"><span style="width:{{ $zoneShare[$z] }}%;background:{{ $c }}"></span></div>
                    </div>
                @endforeach
            </div>
        </section>
        <section class="glass p-4">
            <h2 class="section-title !text-[15px] mb-3">Filter Tampilan</h2>
            <div class="space-y-2.5 text-sm">
                @foreach(['heat' => ['Area Hotspot', 'flame'], 'borders' => ['Batas Wilayah', 'area'], 'points' => ['Titik Konflik ('.count($incidents).')', 'map-pin']] as $k => [$label, $icon])
                    <label class="flex items-center gap-2.5 cursor-pointer select-none">
                        <input type="checkbox" x-model="show.{{ $k }}" @change="toggle('{{ $k }}')" class="peer sr-only">
                        <span class="w-9 h-5 rounded-full bg-white/10 relative transition peer-checked:bg-[#22a052] peer-focus-visible:ring-2 ring-[#5fd38a] after:content-[''] after:absolute after:top-0.5 after:left-0.5 after:w-4 after:h-4 after:rounded-full after:bg-white after:transition peer-checked:after:translate-x-4"></span>
                        <x-ui.icon :name="$icon" class="w-4 h-4 muted" />{{ $label }}
                    </label>
                @endforeach
            </div>
        </section>
        <section class="glass p-4">
            <h2 class="section-title !text-[15px] mb-2">Hotspot Prioritas</h2>
            @foreach($hotspots as $h)
                <button type="button" @click="focusCell({{ $h->lat }}, {{ $h->lng }})" class="w-full text-left flex items-center gap-3 py-2.5 border-b border-white/5 last:border-0 text-sm hover:bg-white/[.03] rounded-lg px-1 transition">
                    <span class="w-6 h-6 rounded-lg bg-white/5 text-xs flex items-center justify-center muted num">{{ $loop->iteration }}</span>
                    <span class="flex-1 min-w-0"><span class="block truncate">{{ $h->kabupaten }}</span><span class="block text-xs muted">{{ $h->provinsi }}</span></span>
                    <span class="badge {{ RiskScore::badgeClass($h->zone) }}">{{ round($h->risk_score) }}</span>
                </button>
            @endforeach
        </section>
    </div>

    <section class="glass p-4 self-start xl:sticky xl:top-[96px]">
        <h2 class="section-title !text-[15px] mb-3">Detail Lokasi</h2>
        <template x-if="!sel">
            <x-ui.empty icon="map-pin" title="Pilih lokasi" text="Klik titik konflik, hotspot, atau area mana pun pada peta untuk melihat detailnya." class="!py-10" />
        </template>
        <template x-if="sel">
            <div class="text-sm space-y-3">
                <figure>
                    <div class="relative h-40 rounded-xl overflow-hidden border border-white/10 bg-cover bg-center transition-[background-image]" :style="`background-image:url('${photo().url}')`" role="img" :aria-label="photo().label">
                        <div class="absolute inset-0 bg-gradient-to-t from-[#04150f] via-[#04150f]/30 to-transparent"></div>
                        <span class="absolute left-3 top-3 chip !bg-black/45 !border-white/15 !text-white backdrop-blur" x-show="photo().label"><x-ui.icon name="paw" class="w-3 h-3" /><span x-text="photo().label"></span></span>
                        <div class="absolute left-3 right-3 bottom-3"><div class="text-xs text-[#dbe7e3]" x-text="sel.kind"></div><div class="font-semibold text-lg leading-tight" x-text="sel.title"></div></div>
                    </div>
                    <figcaption class="photo-credit mt-1 truncate" x-show="photo().penulis">Foto: <a :href="photo().sumber" target="_blank" rel="noopener" x-text="photo().penulis"></a> · <span x-text="photo().lisensi"></span></figcaption>
                </figure>
                <template x-for="row in sel.rows"><div class="flex justify-between gap-3 border-b border-white/5 pb-2"><span class="muted" x-text="row[0]"></span><span class="text-right font-medium" x-text="row[1]"></span></div></template>
                <div class="flex justify-between items-center"><span class="muted">Tingkat Risiko</span><span class="badge" :class="badge(sel.zone)" x-text="sel.zone"></span></div>
                <a x-show="sel.url" :href="sel.url" class="btn-green w-full !mt-4">Lihat Detail <x-ui.icon name="arrow-right" class="w-4 h-4" /></a>
            </div>
        </template>
    </section>
</div>
@endsection

@push('scripts')
<script>
function riskMap() {
    const cells = @json($cells);
    const incidents = @json($incidents);
    const hotspots = @json($hotspotPins);
    const photos = @json($photos), filterSp = @js($f['species']);
    const forest = {url: @js(asset('img/hutan-kerinci.jpg')), label: '', penulis: 'Rico Yuliyanto', lisensi: 'CC BY-SA 4.0', sumber: 'https://commons.wikimedia.org/wiki/File:Panorama_Bukit_Tapan_Taman_Nasional_Kerinci_Seblat.jpg'};
    const rank = z => ({'Sangat Tinggi': 3, 'Tinggi': 2, 'Sedang': 1})[z] || 0;
    let map, layers = {}, marker = null;
    return {
        sel: null,
        show: {heat: true, borders: true, points: true},
        badge: z => (z === 'Tinggi' || z === 'Sangat Tinggi') ? 'badge-high' : (z === 'Sedang' ? 'badge-mid' : 'badge-low'),
        // foto satwa sesuai titik terpilih / filter; bila "Semua Satwa" pakai foto hutan
        photo() { return photos[this.sel?.sp] || photos[filterSp] || forest; },
        init() {
            map = SPATIO.baseMap('risk-map', {layersControl: true});
            // zoom jauh: heatmap; zoom dekat (>=8): sel grid berwarna zona (heatmap pecah jadi titik di zoom tinggi)
            const heat = SPATIO.heat(cells.map(c => [c[0], c[1], c[2] / 100]));
            const r = L.canvas({padding: .5});
            const grid = L.layerGroup(cells.filter(c => c[2] >= 25).map(c => L.rectangle([[c[0] - .05, c[1] - .05], [c[0] + .05, c[1] + .05]],
                {renderer: r, stroke: false, fillColor: SPATIO.zoneColor(c[3]), fillOpacity: .5, interactive: false})));
            layers.heat = L.layerGroup().addTo(map);
            const swap = () => { layers.heat.clearLayers(); layers.heat.addLayer(map.getZoom() >= 8 ? grid : heat); };
            map.on('zoomend', swap); swap();
            const focusKab = @js(request('kab')), fokus = @js(request('fokus'));
            layers.borders = SPATIO.borders(map, {}, layer => {
                if (!focusKab) return;
                layer.eachLayer(l => {
                    if (l.feature.properties.nama !== focusKab) return;
                    l.setStyle({color: '#5fd38a', weight: 3, opacity: 1, fill: true, fillColor: '#5fd38a', fillOpacity: .08}).bringToFront();
                    map.fitBounds(l.getBounds(), {padding: [30, 30]});
                    const c = l.getBounds().getCenter(); this.pickCell(c);
                });
            }).addTo(map);
            layers.points = L.layerGroup(incidents.map(i => L.circleMarker([i.lat, i.lng], {
                radius: 6, color: '#fff', weight: 1.5, fillColor: SPATIO.zoneColor(i.risiko), fillOpacity: .95,
            }).bindTooltip(i.lokasi).on('click', e => { L.DomEvent.stopPropagation(e); this.pickIncident(i); }))).addTo(map);
            // pin hotspot prioritas (seperti mockup)
            const pin = c => L.divIcon({className: '', iconSize: [30, 38], iconAnchor: [15, 36], tooltipAnchor: [0, -30],
                html: `<svg class="hotspot-pin" width="30" height="38" viewBox="0 0 30 38"><path d="M15 37s13-11.6 13-22A13 13 0 0 0 2 15c0 10.4 13 22 13 22Z" fill="${c}" stroke="#fff" stroke-width="2"/><circle cx="15" cy="15" r="5" fill="#fff"/></svg>`});
            layers.pins = L.layerGroup(hotspots.map((h, n) => L.marker([h.lat, h.lng], {icon: pin(SPATIO.zoneColor(h.zone)), zIndexOffset: 1000})
                .bindTooltip(`#${n + 1} ${h.kab} · skor ${Math.round(h.skor)}`, {direction: 'top'})
                .on('click', e => { L.DomEvent.stopPropagation(e); this.pickHotspot(h, n); }))).addTo(map);
            map.on('click', e => this.pickCell(e.latlng));
            if (fokus) { const [la, ln] = fokus.split(',').map(Number); if (!isNaN(la) && !isNaN(ln)) { map.setView([la, ln], 9); this.pickCell({lat: la, lng: ln}); } }
            else if (!focusKab && cells.length && cells.length < 3000) map.fitBounds(cells.map(c => [c[0], c[1]]), {padding: [20, 20]});
            // pilihan awal (seperti mockup): titik konflik berisiko tertinggi, atau hotspot #1
            if (!focusKab && !fokus) {
                const top = [...incidents].sort((a, b) => rank(b.risiko) - rank(a.risiko) || (b.skor ?? 0) - (a.skor ?? 0))[0];
                top ? this.pickIncident(top) : hotspots[0] && this.pickHotspot(hotspots[0], 0);
            }
        },
        pickHotspot(h, n) {
            this.mark([h.lat, h.lng]);
            const c = cells.find(c => Math.abs(c[0] - h.lat) < 1e-6 && Math.abs(c[1] - h.lng) < 1e-6);
            this.sel = {kind: `Titik hotspot #${n + 1}`, title: h.kab + ' – ' + h.prov, zone: h.zone, url: @js(route('risk.prediction')), sp: null,
                rows: [['Skor Risiko', Math.round(h.skor) + ' / 100'], ['Koordinat', h.lat.toFixed(4) + ', ' + h.lng.toFixed(4)],
                    ...(c ? [['Kawasan Terdekat', c[6] + ' · ' + c[7] + ' km'], ['Permukiman Terdekat', (c[8] || '-') + ' · ' + c[9] + ' km']] : [])]};
        },
        toggle(k) {
            const ls = k === 'heat' ? [layers.heat, layers.pins] : [layers[k]];
            ls.forEach(l => this.show[k] ? l.addTo(map) : map.removeLayer(l));
        },
        mark(ll) { marker ? marker.setLatLng(ll) : marker = L.circleMarker(ll, {radius: 9, color: '#5fd38a', weight: 3, fill: false}).addTo(map); },
        focusCell(lat, lng) { map.flyTo([lat, lng], 9, {duration: .8}); this.pickCell({lat, lng}); },
        pickIncident(i) {
            this.mark([i.lat, i.lng]);
            this.sel = {kind: 'Titik konflik · ' + i.tanggal, title: i.lokasi, zone: i.risiko, url: i.url, sp: i.sp,
                rows: [['Satwa', i.satwa], ['Koordinat', i.lat.toFixed(4) + ', ' + i.lng.toFixed(4)], ['Jenis Konflik', i.jenis], ['Provinsi', i.provinsi]]};
        },
        pickCell(ll) {
            let best = null, bd = 1e9;
            for (const c of cells) { const d = (c[0] - ll.lat) ** 2 + (c[1] - ll.lng) ** 2; if (d < bd) { bd = d; best = c; } }
            if (!best || bd > 0.01) { this.sel = null; return; }
            this.mark([best[0], best[1]]);
            this.sel = {kind: 'Sel grid ±11 km', title: best[4] + ', ' + best[5], zone: best[3], url: null, sp: null,
                rows: [['Skor Risiko', best[2] + ' / 100'], ['Koordinat', (+ll.lat).toFixed(4) + ', ' + (+ll.lng).toFixed(4)],
                    ['Kawasan Terdekat', best[6] + ' · ' + best[7] + ' km'], ['Permukiman Terdekat', (best[8] || '-') + ' · ' + best[9] + ' km'], ['Elevasi', best[10] + ' m']]};
        },
    };
}
</script>
@endpush

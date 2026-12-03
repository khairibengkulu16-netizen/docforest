@extends('layouts.app')

@section('content')
@php use App\Models\{RiskScore, ConflictIncident}; $edit = $i->exists; @endphp
<a href="{{ route('incidents.index') }}" class="inline-flex items-center gap-1 text-sm green hover:gap-2 transition-all mb-2"><x-ui.icon name="chevron-left" class="w-4 h-4" />Data Konflik</a>
<x-ui.page-header :title="($edit ? 'Ubah' : 'Tambah').' Data Konflik'" subtitle="Klik peta untuk mengisi koordinat. Tingkat risiko dihitung otomatis dari peta risiko model." />

<form method="POST" action="{{ $edit ? route('incidents.update', $i) : route('incidents.store') }}" class="grid grid-cols-1 xl:grid-cols-[1fr_1fr] gap-4 stagger" id="incident-form"
      x-data="{lat: '{{ old('lat', $i->lat) }}', lng: '{{ old('lng', $i->lng) }}'}">
    @csrf @if($edit) @method('PUT') @endif
    <section class="glass p-6 space-y-5">
        <div>
            <h2 class="section-title flex items-center gap-2"><x-ui.icon name="paw" class="w-5 h-5 green" />Kejadian</h2>
            <div class="grid grid-cols-2 gap-4 mt-3">
                <label class="form-label">Tanggal<input type="date" name="tanggal" value="{{ old('tanggal', $i->tanggal?->toDateString()) }}" max="{{ now()->toDateString() }}" class="input-dark mt-1.5" required></label>
                <label class="form-label">Jenis Satwa<select name="species" class="input-dark mt-1.5" required>@foreach(array_slice(RiskScore::SPECIES,1) as $k=>$v)<option value="{{ $k }}" @selected(old('species', $i->species)===$k)>{{ $v }}</option>@endforeach</select></label>
            </div>
            <label class="form-label mt-4">Jenis Konflik</label>
            <div class="grid grid-cols-3 sm:grid-cols-5 gap-2 mt-1.5">
                @foreach(ConflictIncident::JENIS as $j)
                    <label class="cursor-pointer"><input type="radio" name="jenis_konflik" value="{{ $j }}" class="peer sr-only" @checked(old('jenis_konflik', $i->jenis_konflik ?? 'Perkebunan')===$j) required>
                        <span class="block text-center text-sm py-2 rounded-xl border border-white/10 bg-white/[.02] transition peer-checked:bg-[#22a052]/25 peer-checked:border-[#5fd38a]/60 peer-checked:text-white peer-focus-visible:ring-2 ring-[#5fd38a] hover:bg-white/5">{{ $j }}</span></label>
                @endforeach
            </div>
        </div>
        <div class="border-t border-white/5 pt-5">
            <h2 class="section-title flex items-center gap-2"><x-ui.icon name="map-pin" class="w-5 h-5 green" />Lokasi</h2>
            <label class="form-label mt-3">Lokasi (desa/kecamatan)<input name="lokasi" value="{{ old('lokasi', $i->lokasi) }}" class="input-dark mt-1.5" maxlength="255" required placeholder="mis. Labuhan Ratu, Lampung Timur"></label>
            <div class="grid grid-cols-2 gap-4 mt-4">
                <label class="form-label">Provinsi<select name="provinsi" class="input-dark mt-1.5" required>@foreach(RiskScore::PROVINSI as $p)<option @selected(old('provinsi', $i->provinsi)===$p)>{{ $p }}</option>@endforeach</select></label>
                <label class="form-label">Kabupaten/Kota <span class="muted font-normal">· otomatis bila kosong</span><input name="kabupaten" value="{{ old('kabupaten', $i->kabupaten) }}" class="input-dark mt-1.5" maxlength="100"></label>
            </div>
            <div class="grid grid-cols-2 gap-4 mt-4">
                <label class="form-label">Lintang<input name="lat" x-model="lat" type="number" step="0.000001" min="-6.2" max="6.2" class="input-dark mt-1.5 num" required placeholder="-5.1750"></label>
                <label class="form-label">Bujur<input name="lng" x-model="lng" type="number" step="0.000001" min="95" max="106.2" class="input-dark mt-1.5 num" required placeholder="105.6688"></label>
            </div>
        </div>
        <div class="border-t border-white/5 pt-5">
            <label class="form-label">Keterangan<textarea name="keterangan" rows="3" maxlength="2000" class="input-dark mt-1.5" placeholder="Kronologi, kerugian, sumber laporan (BKSDA, berita, dll.)">{{ old('keterangan', $i->keterangan) }}</textarea></label>
        </div>
        <div class="flex gap-3 pt-1"><button class="btn-green"><x-ui.icon name="check" class="w-4 h-4" />{{ $edit ? 'Simpan Perubahan' : 'Simpan Data' }}</button><a href="{{ route('incidents.index') }}" class="btn-ghost">Batal</a></div>
    </section>
    <section class="glass p-2 xl:sticky xl:top-[96px] self-start">
        <div class="map-shell h-[min(640px,calc(100dvh-200px))] min-h-[420px]">
            <div id="pick-map" class="map-fill cursor-crosshair"></div>
            <div class="legend-box absolute left-3 top-3 z-[500] flex items-center gap-2"><x-ui.icon name="map-pin" class="w-4 h-4 green" /><span x-text="lat && lng ? (+lat).toFixed(4) + ', ' + (+lng).toFixed(4) : 'Klik peta untuk memilih titik'"></span></div>
        </div>
    </section>
</form>
@endsection

@push('scripts')
<script>
document.addEventListener('alpine:initialized', () => {
    const data = Alpine.$data(document.getElementById('incident-form'));
    const map = SPATIO.baseMap('pick-map', data.lat && data.lng ? {center: [+data.lat, +data.lng], zoom: 9} : {});
    SPATIO.borders(map).addTo(map);
    let marker = null;
    const place = (lat, lng) => { marker ? marker.setLatLng([lat, lng]) : marker = L.circleMarker([lat, lng], {radius: 9, color: '#fff', weight: 2.5, fillColor: '#5fd38a', fillOpacity: 1}).addTo(map); };
    if (data.lat && data.lng) place(+data.lat, +data.lng);
    map.on('click', e => { data.lat = e.latlng.lat.toFixed(6); data.lng = e.latlng.lng.toFixed(6); place(e.latlng.lat, e.latlng.lng); });
});
</script>
@endpush

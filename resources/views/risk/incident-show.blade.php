@extends('layouts.app')

@section('content')
@php use App\Models\RiskScore; $back = url()->previous() === url()->current() ? route('incidents.index') : url()->previous(); @endphp
<a href="{{ $back }}" class="inline-flex items-center gap-1 text-sm green hover:gap-2 transition-all mb-2"><x-ui.icon name="chevron-left" class="w-4 h-4" />Kembali</a>
<x-ui.page-header :title="$i->lokasi" :subtitle="$i->species_label.' · '.$i->tanggal->translatedFormat('d F Y')">
    <x-ui.risk-badge :zone="$i->tingkat_risiko" :score="$i->skor_risiko" class="!text-sm !py-1.5" />
    @if($i->canBeEditedBy(auth()->user()))<a href="{{ route('incidents.edit', $i) }}" class="btn-ghost"><x-ui.icon name="edit" class="w-4 h-4" />Ubah</a>@endif
</x-ui.page-header>

<div class="grid grid-cols-1 xl:grid-cols-[1fr_1.1fr] gap-4 stagger">
    <section class="glass p-6 text-sm">
        <div class="grid grid-cols-2 gap-3 mb-5">
            <div class="rounded-xl bg-white/[.03] border border-white/5 p-3"><div class="text-xs muted">Skor risiko model</div><div class="text-2xl font-bold num mt-0.5">{{ $i->skor_risiko !== null ? round($i->skor_risiko, 1) : '–' }}<span class="text-sm muted font-medium"> / 100</span></div>
                @if($i->skor_risiko !== null)<div class="progress mt-2"><span style="width:{{ $i->skor_risiko }}%;background:{{ RiskScore::ZONES[$i->tingkat_risiko][1] ?? '#3fbf5f' }}"></span></div>@endif</div>
            <div class="rounded-xl bg-white/[.03] border border-white/5 p-3"><div class="text-xs muted">Jenis konflik</div><div class="text-lg font-semibold mt-1">{{ $i->jenis_konflik }}</div></div>
        </div>
        <dl class="divide-y divide-white/5">
            @foreach([
                ['layers', 'Provinsi', $i->provinsi], ['area', 'Kabupaten/Kota', $i->kabupaten],
                ['map-pin', 'Koordinat', number_format($i->lat, 6).', '.number_format($i->lng, 6)],
                ['database', 'Sumber', $i->sumber.($i->user ? ' · '.$i->user->name : '')], ['report', 'Referensi', $i->referensi ?? '–'],
            ] as [$ic, $k, $v])
                <div class="flex gap-3 py-3"><x-ui.icon :name="$ic" class="w-4 h-4 green mt-0.5 flex-none" /><dt class="muted w-32 flex-none">{{ $k }}</dt><dd class="font-medium break-all">{{ $v }}</dd></div>
            @endforeach
        </dl>
        <div class="mt-4 rounded-xl bg-white/[.02] border border-white/5 p-4"><div class="text-xs muted mb-1">Keterangan</div><p class="leading-relaxed break-words">{{ $i->keterangan ?: '–' }}</p></div>
    </section>
    <section class="glass p-2"><div class="map-shell h-[480px]"><div id="show-map" class="map-fill"></div></div></section>
</div>
@endsection

@push('scripts')
<script>
(() => {
    const map = SPATIO.baseMap('show-map', {center: [{{ $i->lat }}, {{ $i->lng }}], zoom: 10});
    SPATIO.borders(map).addTo(map);
    L.circleMarker([{{ $i->lat }}, {{ $i->lng }}], {radius: 10, color: '#fff', weight: 2.5, fillColor: SPATIO.zoneColor(@json($i->tingkat_risiko)), fillOpacity: 1}).addTo(map);
    L.circle([{{ $i->lat }}, {{ $i->lng }}], {radius: 5000, color: '#5fd38a', weight: 1, dashArray: '4 4', fillOpacity: .05}).addTo(map);
})();
</script>
@endpush

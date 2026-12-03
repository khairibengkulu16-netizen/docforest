@extends('layouts.app')

@section('content')
@php
    use App\Models\{RiskScore, ConflictIncident};
    $sortLink = fn($col, $default = 'asc') => request()->fullUrlWithQuery(['sort' => $col, 'dir' => $sort === $col ? ($dir === 'asc' ? 'desc' : 'asc') : $default, 'page' => null]);
    $sortIcon = fn($col) => $sort === $col ? ($dir === 'asc' ? 'arrow-up' : 'arrow-down') : null;
    $active = collect($f)->except('q')->filter();
@endphp
<x-ui.page-header title="Data Konflik" subtitle="Kelola data konflik manusia–satwa liar secara lengkap.">
    <a href="{{ route('incidents.create') }}" class="btn-green"><x-ui.icon name="plus" class="w-4 h-4" stroke="2.2" />Tambah Data</a>
</x-ui.page-header>

<form data-autosubmit class="grid grid-cols-2 lg:grid-cols-[1fr_1fr_1fr_1.5fr_auto] gap-3 mb-3 stagger">
    @if(!empty($f['q']))<input type="hidden" name="q" value="{{ $f['q'] }}">@endif
    <x-ui.field label="Area Studi" icon="layers"><select name="provinsi"><option value="">Semua</option>@foreach(RiskScore::PROVINSI as $p)<option @selected(($f['provinsi'] ?? null)===$p)>{{ $p }}</option>@endforeach</select></x-ui.field>
    <x-ui.field label="Jenis Satwa" icon="paw"><select name="species"><option value="">Semua</option>@foreach(array_slice(RiskScore::SPECIES,1) as $k=>$v)<option value="{{ $k }}" @selected(($f['species'] ?? null)===$k)>{{ $v }}</option>@endforeach</select></x-ui.field>
    <x-ui.field label="Jenis Konflik" icon="map-pin"><select name="jenis"><option value="">Semua</option>@foreach(ConflictIncident::JENIS as $j)<option @selected(($f['jenis'] ?? null)===$j)>{{ $j }}</option>@endforeach</select></x-ui.field>
    <x-ui.field label="Rentang Tanggal" icon="calendar" class="col-span-2 lg:col-span-1"><div class="flex items-center gap-2"><input type="date" name="dari" value="{{ $f['dari'] ?? '' }}" aria-label="Dari tanggal"><span class="muted">–</span><input type="date" name="sampai" value="{{ $f['sampai'] ?? '' }}" aria-label="Sampai tanggal"></div></x-ui.field>
    <button class="btn-green !px-4 col-span-2 lg:col-span-1" aria-label="Terapkan filter"><x-ui.icon name="search" class="w-5 h-5" /><span class="lg:hidden">Cari</span></button>
</form>

@if($active->isNotEmpty() || !empty($f['q']))
    <div class="flex flex-wrap items-center gap-2 mb-3 text-sm">
        <span class="muted">Filter aktif:</span>
        @if(!empty($f['q']))<span class="chip"><x-ui.icon name="search" class="w-3 h-3" />“{{ $f['q'] }}”</span>@endif
        @foreach($active as $k => $v)<span class="chip">{{ $k === 'species' ? (RiskScore::SPECIES[$v] ?? $v) : $v }}</span>@endforeach
        <a href="{{ route('incidents.index') }}" class="text-xs green hover:underline ml-1">Reset</a>
    </div>
@endif

<div class="glass overflow-hidden">
    <div class="overflow-x-auto">
        <table class="table-modern">
            <thead><tr>
                <th class="w-12 hidden md:table-cell">No</th>
                <th><a class="sort-link" href="{{ $sortLink('tanggal', 'desc') }}">Tanggal @if($sortIcon('tanggal'))<x-ui.icon :name="$sortIcon('tanggal')" class="w-3.5 h-3.5 green" />@endif</a></th>
                <th><a class="sort-link" href="{{ $sortLink('lokasi') }}">Lokasi @if($sortIcon('lokasi'))<x-ui.icon :name="$sortIcon('lokasi')" class="w-3.5 h-3.5 green" />@endif</a></th>
                <th>Satwa</th>
                <th><a class="sort-link" href="{{ $sortLink('jenis_konflik') }}">Jenis Konflik @if($sortIcon('jenis_konflik'))<x-ui.icon :name="$sortIcon('jenis_konflik')" class="w-3.5 h-3.5 green" />@endif</a></th>
                <th><a class="sort-link" href="{{ $sortLink('skor_risiko', 'desc') }}">Tingkat Risiko @if($sortIcon('skor_risiko'))<x-ui.icon :name="$sortIcon('skor_risiko')" class="w-3.5 h-3.5 green" />@endif</a></th>
                <th class="hidden lg:table-cell">Koordinat</th><th class="hidden md:table-cell">Sumber</th><th class="!text-center">Aksi</th>
            </tr></thead>
            <tbody>
            @forelse($incidents as $i)
                <tr>
                    <td class="muted num hidden md:table-cell">{{ $incidents->firstItem() + $loop->index }}</td>
                    <td class="whitespace-nowrap">{{ $i->tanggal->translatedFormat('d M Y') }}</td>
                    <td><a href="{{ route('incidents.show', $i) }}" class="font-medium hover:text-[#7ee2a0] transition">{{ $i->lokasi }}</a><div class="text-xs muted">{{ $i->provinsi }}</div></td>
                    <td class="whitespace-nowrap">{{ $i->species_label }}</td>
                    <td>{{ $i->jenis_konflik }}</td>
                    <td><x-ui.risk-badge :zone="$i->tingkat_risiko" /></td>
                    <td class="whitespace-nowrap muted num hidden lg:table-cell">{{ number_format($i->lat, 4) }}, {{ number_format($i->lng, 4) }}</td>
                    <td class="hidden md:table-cell">@if($i->sumber === 'GBIF')<span class="chip !py-0.5 !text-[11px]">GBIF</span>@else<span class="chip !py-0.5 !text-[11px] !text-[#7ee2a0] !border-[#5fd38a]/30">Operator</span>@endif</td>
                    <td><div class="flex items-center justify-center gap-0.5">
                        @if($i->canBeEditedBy(auth()->user()))
                            <a href="{{ route('incidents.edit', $i) }}" class="icon-btn" title="Ubah" aria-label="Ubah {{ $i->lokasi }}"><x-ui.icon name="edit" class="w-[18px] h-[18px]" /></a>
                        @endif
                        <a href="{{ route('incidents.show', $i) }}" class="icon-btn" title="Lihat" aria-label="Lihat {{ $i->lokasi }}"><x-ui.icon name="eye" class="w-[18px] h-[18px]" /></a>
                        @if($i->canBeEditedBy(auth()->user()))
                            <form method="POST" action="{{ route('incidents.destroy', $i) }}" onsubmit="return confirm('Hapus data konflik di {{ addslashes($i->lokasi) }}?')">@csrf @method('DELETE')
                                <button class="icon-btn danger" title="Hapus" aria-label="Hapus {{ $i->lokasi }}"><x-ui.icon name="trash" class="w-[18px] h-[18px]" /></button></form>
                        @endif
                    </div></td>
                </tr>
            @empty
                <tr><td colspan="9"><x-ui.empty icon="database" title="Tidak ada data yang cocok" text="Ubah atau reset filter, atau tambahkan data konflik baru.">
                    <a href="{{ route('incidents.create') }}" class="btn-green mt-3"><x-ui.icon name="plus" class="w-4 h-4" />Tambah Data</a></x-ui.empty></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @include('risk.partials.pagination', ['paginator' => $incidents])
</div>
@endsection

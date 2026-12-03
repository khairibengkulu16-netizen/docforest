<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<title>{{ $title }}</title>
<style>
    /* Poppins (SIL OFL) dari resources/fonts; tebal = SemiBold agar tidak terlalu berat di tabel */
    @font-face { font-family: 'Poppins'; font-weight: normal; font-style: normal; src: url("{{ resource_path('fonts/Poppins-Regular.ttf') }}") format('truetype'); }
    @font-face { font-family: 'Poppins'; font-weight: bold; font-style: normal; src: url("{{ resource_path('fonts/Poppins-SemiBold.ttf') }}") format('truetype'); }
    @page { margin: 28px 30px 40px; }
    body { font-family: 'Poppins', DejaVu Sans, sans-serif; font-size: 9px; color: #17322a; }
    .head { background: #0f4a30; color: #fff; padding: 14px 16px; border-radius: 6px; }
    .brand { font-size: 18px; font-weight: bold; letter-spacing: .5px; }
    .sub { font-size: 8.5px; color: #cfe8dc; }
    h1 { font-size: 15px; margin: 12px 0 2px; }
    .meta { color: #5b746c; margin-bottom: 10px; }
    table { width: 100%; border-collapse: collapse; }
    th { background: #e5f2ec; text-align: left; padding: 5px 4px; border-bottom: 1px solid #9cc5b2; }
    td { padding: 4px; border-bottom: 1px solid #e3ece8; vertical-align: top; }
    tr:nth-child(even) td { background: #f7fbf9; }
    .z { padding: 1px 5px; border-radius: 3px; color: #fff; font-weight: bold; }
    .note { margin-top: 10px; color: #5b746c; font-size: 8px; line-height: 1.25; }
    .footer { position: fixed; bottom: -26px; left: 0; right: 0; font-size: 8px; color: #7a8f88; }
</style>
</head>
<body>
@php $zc = ['Sangat Tinggi' => '#e5322d', 'Tinggi' => '#f08a24', 'Sedang' => '#c99a00', 'Rendah' => '#2f9e4f']; @endphp
<div class="head">
    <div class="brand">SPATIO</div>
    <div class="sub">Spatio-Temporal Machine Learning for Human-Wildlife Conflict Risk Mapping in Tropical Forest Landscapes</div>
</div>
<h1>{{ $title }}</h1>
<div class="meta">{{ $period }}</div>

<table>
    <thead><tr><th>No</th>@foreach($columns as $label)<th>{{ $label }}</th>@endforeach</tr></thead>
    <tbody>
    @forelse($rows as $row)
        <tr><td>{{ $loop->iteration }}</td>
            @foreach($columns as $key => $label)
                @php $v = $row[$key] ?? ''; @endphp
                <td>@if(isset($zc[$v]))<span class="z" style="background:{{ $zc[$v] }}">{{ $v }}</span>@elseif(is_float($v) || (is_numeric($v) && str_contains((string)$v, '.')))
                    {{ rtrim(rtrim(number_format((float)$v, 4, ',', '.'), '0'), ',') }}@else{{ $v }}@endif</td>
            @endforeach</tr>
    @empty
        <tr><td colspan="{{ count($columns) + 1 }}">Tidak ada data.</td></tr>
    @endforelse
    </tbody>
</table>
@if($truncated)<p class="note">Ditampilkan 200 baris teratas dari {{ number_format($truncated, 0, ',', '.') }} baris. Unduh format Excel/GeoJSON untuk data lengkap.</p>@endif

<div class="note">
    <b>Metodologi.</b> Skor risiko (0–100) = 100 × √(bahaya × keterpaparan). Bahaya = peluang kehadiran satwa dari model Random Forest + XGBoost
    (presence–background, fitur elevasi, kemiringan, kawasan konservasi, curah hujan bulanan & musim); keterpaparan = kepadatan dan kedekatan permukiman.
    Zona: Rendah 0–24, Sedang 25–49, Tinggi 50–74, Sangat Tinggi 75–100.
    @if($run) Validasi spatial block CV, AUC rata-rata {{ number_format($run['ringkasan']['auc_roc'] * 100, 1) }}%. Sumber data: {{ implode(', ', $run['sumber_data']) }}.@endif
    Data konflik bersumber GBIF merupakan proksi interaksi (kemunculan satwa ≤ 5 km dari permukiman).
</div>
<div class="footer">SPATIO · dicetak {{ now()->translatedFormat('d F Y H:i') }}</div>
</body>
</html>

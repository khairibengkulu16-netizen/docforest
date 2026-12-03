<?php

namespace App\Http\Controllers;

use App\Models\ConflictIncident;
use App\Models\ModelRun;
use App\Models\RiskScore;
use App\Support\Shapefile;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer;

class ReportController extends Controller
{
    public const TYPES = [
        'rekap' => ['Rekap Risiko Konflik per Kabupaten', true],
        'hotspot' => ['Laporan Hotspot', true],
        'wilayah' => ['Laporan Per Wilayah (Provinsi)', false],
        'spesies' => ['Laporan Per Jenis Satwa', false],
        'periode' => ['Laporan Periode Waktu (Bulanan)', false],
        'zonasi' => ['Peta Zonasi Risiko', true],
        'konflik' => ['Data Konflik', true],
    ];

    public const FORMATS = ['pdf' => 'PDF', 'xlsx' => 'Excel', 'geojson' => 'GeoJSON', 'shp' => 'Shapefile'];

    private function params(Request $r): array
    {
        return [
            'species' => array_key_exists($r->query('species'), RiskScore::SPECIES) ? $r->query('species') : 'semua',
            'bulan' => max(1, min(12, (int) $r->query('bulan', now()->month))),
            'provinsi' => in_array($r->query('provinsi'), RiskScore::PROVINSI, true) ? $r->query('provinsi') : null,
        ] + ConflictIncidentController::filtersFrom($r);
    }

    public function index(Request $r, string $tab = 'rekap')
    {
        abort_unless(in_array($tab, ['rekap', 'zonasi', 'konflik', 'kustom'], true), 404);
        $p = $this->params($r);
        $data = [];
        if ($tab === 'zonasi') {
            $grid = RiskScore::grid($p['species'], $p['bulan'], $p['provinsi']);
            $data['cells'] = $grid->map(fn ($c) => [(float) $c->lat, (float) $c->lng, $c->zone, $c->risk_score, $c->kabupaten])->values();
            $data['zones'] = collect(RiskScore::ZONES)->map(fn ($v, $z) => [
                'pct' => $grid->count() ? round($grid->where('zone', $z)->count() / $grid->count() * 100, 1) : 0,
                'km2' => round($grid->where('zone', $z)->sum('luas_km2')),
                'color' => $v[1], 'min' => $v[0],
            ]);
        }
        if (in_array($tab, ['konflik', 'kustom'], true)) {
            $data['incidents'] = ConflictIncident::filter($p)->latest('tanggal')->paginate(5)->withQueryString();
        }
        if ($tab === 'rekap') {
            $data['laporan'] = array_key_exists($r->query('laporan'), self::TYPES) ? $r->query('laporan') : 'rekap';
        }

        return view('risk.reports', ['pageTitle' => 'Laporan', 'tab' => $tab, 'p' => $p] + $data);
    }

    public function export(Request $r)
    {
        $r->validate([
            'laporan' => ['required', 'in:'.implode(',', array_keys(self::TYPES))],
            'format' => ['required', 'in:'.implode(',', array_keys(self::FORMATS))],
        ]);
        [$title, $spatial] = self::TYPES[$r->laporan];
        if (in_array($r->format, ['geojson', 'shp'], true) && ! $spatial) {
            return back()->withErrors(['format' => "$title tidak memiliki data spasial. Pilih PDF atau Excel."]);
        }
        $p = $this->params($r);
        $report = $this->build($r->laporan, $p) + ['title' => $title, 'p' => $p];
        $file = 'spatio_'.$r->laporan.'_'.now()->format('Ymd_His');

        return match ($r->format) {
            'pdf' => $this->pdf($report, $file),
            'xlsx' => $this->xlsx($report, $file),
            'geojson' => response()->streamDownload(fn () => print (json_encode(['type' => 'FeatureCollection', 'features' => $this->features($report)])), "$file.geojson", ['Content-Type' => 'application/geo+json']),
            'shp' => response()->download(Shapefile::zip($file, $this->features($report)), "$file.zip")->deleteFileAfterSend(),
        };
    }

    /** @return array{columns: array<string,string>, rows: array<int,array>, geom: ?callable} */
    private function build(string $jenis, array $p): array
    {
        $scores = fn () => RiskScore::query()->join('risk_cells as c', 'c.cell_id', '=', 'risk_scores.cell_id')
            ->where('species', $p['species'])->when($p['provinsi'], fn ($q, $v) => $q->where('c.provinsi', $v));
        $highKm2 = "SUM(CASE WHEN risk_score >= 50 THEN c.luas_km2 ELSE 0 END)";
        $incidentCounts = fn (string $col) => ConflictIncident::filter($p)->selectRaw("$col as k, count(*) as n")->groupBy('k')->pluck('n', 'k');

        switch ($jenis) {
            case 'rekap':
                $inc = $incidentCounts('kabupaten');
                $rows = $scores()->where('month', $p['bulan'])->groupBy('c.provinsi', 'c.kabupaten')
                    ->selectRaw("c.provinsi, c.kabupaten, ROUND(AVG(risk_score),1) as skor_rata, ROUND(MAX(risk_score),1) as skor_maks, ROUND($highKm2) as luas_tinggi_km2")
                    ->orderByDesc('skor_rata')->get()
                    ->map(fn ($x) => $x->toArray() + ['zona' => RiskScore::zoneOf($x->skor_rata), 'insiden' => (int) ($inc[$x->kabupaten] ?? 0)])->all();
                $kab = collect(json_decode(@file_get_contents(public_path('geo/kabupaten.geojson')) ?: '{"features":[]}', true)['features'])
                    ->keyBy(fn ($f) => $f['properties']['provinsi'].'|'.$f['properties']['nama']);

                return ['columns' => ['provinsi' => 'Provinsi', 'kabupaten' => 'Kabupaten/Kota', 'skor_rata' => 'Skor Rata-rata', 'skor_maks' => 'Skor Maks', 'zona' => 'Zona', 'luas_tinggi_km2' => 'Luas Risiko Tinggi (km²)', 'insiden' => 'Insiden'],
                    'rows' => $rows, 'geom' => fn ($row) => $kab[$row['provinsi'].'|'.$row['kabupaten']]['geometry'] ?? null];

            case 'hotspot':
                $rows = $scores()->where('month', $p['bulan'])->where('risk_score', '>=', 50)->orderByDesc('risk_score')->limit(100)
                    ->get(['risk_scores.cell_id', 'c.provinsi', 'c.kabupaten', 'c.lat', 'c.lng', 'risk_score', 'zone', 'c.kawasan_terdekat', 'c.permukiman_terdekat'])
                    ->map->toArray()->all();

                return ['columns' => ['cell_id' => 'ID Sel', 'provinsi' => 'Provinsi', 'kabupaten' => 'Kabupaten', 'lat' => 'Lintang', 'lng' => 'Bujur', 'risk_score' => 'Skor', 'zone' => 'Zona', 'kawasan_terdekat' => 'Kawasan Terdekat', 'permukiman_terdekat' => 'Permukiman Terdekat'],
                    'rows' => $rows, 'geom' => fn ($row) => ['type' => 'Point', 'coordinates' => [(float) $row['lng'], (float) $row['lat']]]];

            case 'wilayah':
                $inc = $incidentCounts('provinsi');
                $rows = $scores()->where('month', $p['bulan'])->groupBy('c.provinsi')
                    ->selectRaw("c.provinsi, ROUND(AVG(risk_score),1) as skor_rata, ROUND(MAX(risk_score),1) as skor_maks, ROUND($highKm2) as luas_tinggi_km2, ROUND(SUM(c.luas_km2)) as luas_km2")
                    ->orderByDesc('skor_rata')->get()->map(fn ($x) => $x->toArray() + ['insiden' => (int) ($inc[$x->provinsi] ?? 0)])->all();

                return ['columns' => ['provinsi' => 'Provinsi', 'skor_rata' => 'Skor Rata-rata', 'skor_maks' => 'Skor Maks', 'luas_tinggi_km2' => 'Luas Risiko Tinggi (km²)', 'luas_km2' => 'Luas Wilayah (km²)', 'insiden' => 'Insiden'], 'rows' => $rows, 'geom' => null];

            case 'spesies':
                $run = ModelRun::latestRun()?->data['spesies'] ?? [];
                $inc = ConflictIncident::filter(array_diff_key($p, ['species' => 1]))->selectRaw('species as k, count(*) as n')->groupBy('k')->pluck('n', 'k');
                $rows = RiskScore::query()->join('risk_cells as c', 'c.cell_id', '=', 'risk_scores.cell_id')->where('month', $p['bulan'])
                    ->when($p['provinsi'], fn ($q, $v) => $q->where('c.provinsi', $v))->where('species', '!=', 'semua')->groupBy('species')
                    ->selectRaw("species, ROUND(AVG(risk_score),1) as skor_rata, ROUND($highKm2) as luas_tinggi_km2")->get()
                    ->map(fn ($x) => ['satwa' => RiskScore::SPECIES[$x->species], 'skor_rata' => $x->skor_rata, 'luas_tinggi_km2' => $x->luas_tinggi_km2,
                        'n_kehadiran' => $run[$x->species]['n_kehadiran'] ?? null, 'auc' => $run[$x->species]['metrik']['Ensemble (RF + XGBoost)']['auc_roc'] ?? null,
                        'insiden' => (int) ($inc[$x->species] ?? 0)])->all();

                return ['columns' => ['satwa' => 'Jenis Satwa', 'skor_rata' => 'Skor Rata-rata', 'luas_tinggi_km2' => 'Luas Risiko Tinggi (km²)', 'n_kehadiran' => 'Data Latih (titik)', 'auc' => 'AUC Model', 'insiden' => 'Insiden'], 'rows' => $rows, 'geom' => null];

            case 'periode':
                $monthExpr = DB::getDriverName() === 'sqlite' ? "CAST(strftime('%m', tanggal) AS INTEGER)" : 'MONTH(tanggal)';
                $inc = ConflictIncident::filter($p)->selectRaw("$monthExpr as k, count(*) as n")->groupBy('k')->pluck('n', 'k');
                $rows = $scores()->groupBy('month')->selectRaw("month, ROUND(AVG(risk_score),1) as skor_rata, ROUND($highKm2) as luas_tinggi_km2")->orderBy('month')->get()
                    ->map(fn ($x) => ['bulan' => RiskScore::BULAN[$x->month], 'skor_rata' => $x->skor_rata, 'luas_tinggi_km2' => $x->luas_tinggi_km2, 'insiden' => (int) ($inc[$x->month] ?? 0)])->all();

                return ['columns' => ['bulan' => 'Bulan', 'skor_rata' => 'Skor Rata-rata', 'luas_tinggi_km2' => 'Luas Risiko Tinggi (km²)', 'insiden' => 'Insiden (semua tahun)'], 'rows' => $rows, 'geom' => null];

            case 'zonasi':
                $rows = RiskScore::grid($p['species'], $p['bulan'], $p['provinsi'])->sortByDesc('risk_score')
                    ->map(fn ($c) => ['cell_id' => $c->cell_id, 'provinsi' => $c->provinsi, 'kabupaten' => $c->kabupaten, 'lat' => (float) $c->lat, 'lng' => (float) $c->lng,
                        'skor' => $c->risk_score, 'zona' => $c->zone, 'bahaya' => $c->hazard, 'paparan' => $c->exposure, 'luas_km2' => $c->luas_km2])->values()->all();
                $h = 0.05;

                return ['columns' => ['cell_id' => 'ID Sel', 'provinsi' => 'Provinsi', 'kabupaten' => 'Kabupaten', 'skor' => 'Skor', 'zona' => 'Zona', 'bahaya' => 'Bahaya', 'paparan' => 'Keterpaparan', 'luas_km2' => 'Luas (km²)'],
                    'rows' => $rows, 'geom' => fn ($row) => ['type' => 'Polygon', 'coordinates' => [[
                        [$row['lng'] - $h, $row['lat'] - $h], [$row['lng'] + $h, $row['lat'] - $h], [$row['lng'] + $h, $row['lat'] + $h], [$row['lng'] - $h, $row['lat'] + $h], [$row['lng'] - $h, $row['lat'] - $h]]]]];

            default: // konflik
                $rows = ConflictIncident::filter($p)->latest('tanggal')->get()->map(fn ($i) => [
                    'tanggal' => $i->tanggal->toDateString(), 'satwa' => $i->species_label, 'lokasi' => $i->lokasi, 'provinsi' => $i->provinsi,
                    'kabupaten' => $i->kabupaten, 'lat' => $i->lat, 'lng' => $i->lng, 'jenis' => $i->jenis_konflik, 'risiko' => $i->tingkat_risiko,
                    'skor' => $i->skor_risiko, 'sumber' => $i->sumber, 'referensi' => $i->referensi])->all();

                return ['columns' => ['tanggal' => 'Tanggal', 'satwa' => 'Satwa', 'lokasi' => 'Lokasi', 'provinsi' => 'Provinsi', 'kabupaten' => 'Kabupaten', 'lat' => 'Lintang', 'lng' => 'Bujur', 'jenis' => 'Jenis Konflik', 'risiko' => 'Tingkat Risiko', 'skor' => 'Skor', 'sumber' => 'Sumber', 'referensi' => 'Referensi'],
                    'rows' => $rows, 'geom' => fn ($row) => ['type' => 'Point', 'coordinates' => [(float) $row['lng'], (float) $row['lat']]]];
        }
    }

    private function features(array $report): array
    {
        return collect($report['rows'])->map(fn ($row) => ['type' => 'Feature', 'geometry' => ($report['geom'])($row), 'properties' => $row])
            ->filter(fn ($f) => $f['geometry'])->values()->all();
    }

    private function xlsx(array $report, string $file)
    {
        $path = tempnam(sys_get_temp_dir(), 'xlsx');
        $w = new Writer;
        $w->openToFile($path);
        $w->addRow(Row::fromValues([$report['title']]));
        $w->addRow(Row::fromValues([$this->periodText($report['p'])]));
        $w->addRow(Row::fromValues([]));
        $w->addRow(Row::fromValues(array_values($report['columns'])));
        foreach ($report['rows'] as $row) {
            $w->addRow(Row::fromValues(array_map(fn ($k) => is_numeric($row[$k] ?? null) ? $row[$k] + 0 : ($row[$k] ?? ''), array_keys($report['columns']))));
        }
        $w->close();

        return response()->download($path, "$file.xlsx")->deleteFileAfterSend();
    }

    private function pdf(array $report, string $file)
    {
        $limit = 200; // ponytail: dompdf boros memori (~0.4 MB/baris); data lengkap lewat Excel/GeoJSON/Shapefile
        // naikkan batas memori bila perlu — jangan pernah menurunkan batas yang sudah lebih besar
        $cur = ini_get('memory_limit');
        $bytes = $cur === '-1' ? PHP_INT_MAX : (int) $cur * (['g' => 1 << 30, 'm' => 1 << 20, 'k' => 1 << 10][strtolower(substr($cur, -1))] ?? 1);
        if ($bytes < 512 << 20) {
            ini_set('memory_limit', '512M');
        }
        $report['truncated'] = count($report['rows']) > $limit ? count($report['rows']) : null;
        $report['rows'] = array_slice($report['rows'], 0, $limit);
        $report['period'] = $this->periodText($report['p']);
        $report['run'] = ModelRun::latestRun()?->data;

        return Pdf::loadView('reports.pdf', $report)->setPaper('a4', count($report['columns']) > 7 ? 'landscape' : 'portrait')->download("$file.pdf");
    }

    private function periodText(array $p): string
    {
        return 'Satwa: '.RiskScore::SPECIES[$p['species']].' · Bulan: '.RiskScore::BULAN[$p['bulan']].' · Wilayah: '.($p['provinsi'] ?? 'Seluruh Sumatra')
            .(isset($p['dari']) || isset($p['sampai']) ? ' · Insiden: '.($p['dari'] ?? '…').' s.d. '.($p['sampai'] ?? '…') : '')
            .' · Dibuat: '.now()->translatedFormat('d F Y H:i');
    }
}

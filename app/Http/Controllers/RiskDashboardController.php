<?php

namespace App\Http\Controllers;

use App\Support\TrainStatus;
use App\Models\AppNotification;
use App\Models\ConflictIncident;
use App\Models\ModelRun;
use App\Models\RiskScore;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class RiskDashboardController extends Controller
{
    /** Filter standar halaman risiko: spesies, bulan (1-12), provinsi. */
    private function filters(Request $r): array
    {
        $species = array_key_exists($r->query('species'), RiskScore::SPECIES) ? $r->query('species') : 'semua';
        $month = (int) $r->query('bulan', now()->month);
        $provinsi = in_array($r->query('provinsi'), RiskScore::PROVINSI, true) ? $r->query('provinsi') : null;
        $tahun = $r->query('tahun') && ctype_digit((string) $r->query('tahun')) ? (int) $r->query('tahun') : null;

        return ['species' => $species, 'bulan' => $month >= 1 && $month <= 12 ? $month : now()->month,
            'provinsi' => $provinsi, 'tahun' => $tahun];
    }

    private function summary(string $species, int $month, ?string $provinsi): array
    {
        $grid = RiskScore::grid($species, $month, $provinsi);
        $high = $grid->whereIn('zone', ['Tinggi', 'Sangat Tinggi']);

        return [
            'grid' => $grid,
            'index' => $grid->count() ? round($grid->avg('risk_score') / 100, 2) : 0,
            'high_km2' => round($high->sum('luas_km2')),
            'hotspots' => $grid->where('zone', 'Sangat Tinggi')->count(),
            'kab_high' => $grid->where('zone', 'Sangat Tinggi')->pluck('kabupaten')->unique()->count(),
        ];
    }

    private function pct($now, $before): ?float
    {
        return $before > 0 ? round(($now - $before) / $before * 100, 1) : null;
    }

    private function heatPoints($grid): array
    {
        return $grid->map(fn ($c) => [(float) $c->lat, (float) $c->lng, round($c->risk_score / 100, 3)])->values()->all();
    }

    public function dashboard(Request $r)
    {
        $f = $this->filters($r);
        $now = $this->summary($f['species'], $f['bulan'], $f['provinsi']);
        $prevMonth = $f['bulan'] === 1 ? 12 : $f['bulan'] - 1;
        $nextMonth = $f['bulan'] === 12 ? 1 : $f['bulan'] + 1;
        $prev = $this->summary($f['species'], $prevMonth, $f['provinsi']);
        $next = $this->summary($f['species'], $nextMonth, $f['provinsi']);

        $trend = RiskScore::remember("trend:{$f['species']}:{$f['provinsi']}", fn () => RiskScore::query()->join('risk_cells as c', 'c.cell_id', '=', 'risk_scores.cell_id')
            ->where('species', $f['species'])->when($f['provinsi'], fn ($q, $v) => $q->where('c.provinsi', $v))
            ->groupBy('month', 'zone')->selectRaw('month, zone, SUM(c.luas_km2) as km2')->toBase()->get())
            ->groupBy('zone');
        $totalKm2 = max(1, $now['grid']->sum('luas_km2'));
        $series = collect(['Rendah', 'Sedang', 'Tinggi'])->mapWithKeys(fn ($z) => [$z => collect(range(1, 12))->map(function ($m) use ($trend, $z, $totalKm2) {
            $zones = $z === 'Tinggi' ? ['Tinggi', 'Sangat Tinggi'] : [$z];
            $km2 = collect($zones)->sum(fn ($zz) => optional($trend->get($zz))->firstWhere('month', $m)?->km2 ?? 0);

            return round($km2 / $totalKm2 * 100, 1);
        })->all()]);

        $monthly = RiskScore::remember("monthly:{$f['species']}:{$f['provinsi']}", fn () => RiskScore::query()->join('risk_cells as c', 'c.cell_id', '=', 'risk_scores.cell_id')
            ->where('species', $f['species'])->when($f['provinsi'], fn ($q, $v) => $q->where('c.provinsi', $v))
            ->groupBy('month')->orderBy('month')
            ->selectRaw('month, AVG(risk_score) as rata, SUM(CASE WHEN risk_score >= 50 THEN c.luas_km2 ELSE 0 END) as km2_tinggi, SUM(CASE WHEN risk_score >= 75 THEN 1 ELSE 0 END) as hotspot')
            ->toBase()->get());
        $nextTop = $next['grid']->where('zone', 'Sangat Tinggi')->sortByDesc('risk_score')->pluck('kabupaten')->unique()->take(3)->values();

        $warnings = $now['grid']->sortByDesc('risk_score')->unique('kabupaten')->take(3)->values();
        $notes = AppNotification::where('user_id', Auth::id())->latest()->take(3)->get();
        $grid = $now['grid'];

        // distribusi zona (luas) bulan ini
        $zoneDist = collect(RiskScore::ZONES)->map(fn ($v, $z) => ['km2' => round($grid->where('zone', $z)->sum('luas_km2')),
            'pct' => $grid->count() ? round($grid->where('zone', $z)->count() / $grid->count() * 100, 1) : 0, 'color' => $v[1]]);

        // per provinsi & kabupaten prioritas
        $byProv = $grid->groupBy('provinsi')->map(fn ($g, $p) => ['provinsi' => $p, 'rata' => round($g->avg('risk_score'), 1),
            'km2' => round($g->where('risk_score', '>=', 50)->sum('luas_km2'))])->sortByDesc('rata')->values();
        $topKab = $grid->groupBy('kabupaten')->map(fn ($g, $k) => ['kabupaten' => $k, 'provinsi' => $g->first()->provinsi,
            'maks' => round($g->max('risk_score'), 1), 'rata' => round($g->avg('risk_score'), 1),
            'kawasan' => $g->sortBy('jarak_kawasan_km')->first()->kawasan_terdekat])->sortByDesc('maks')->take(6)->values();

        // per satwa: rata-rata bulan ini + pola 12 bulan
        $spRows = RiskScore::remember("spmonth:{$f['provinsi']}", fn () => RiskScore::query()->join('risk_cells as c', 'c.cell_id', '=', 'risk_scores.cell_id')
            ->where('species', '!=', 'semua')->when($f['provinsi'], fn ($q, $v) => $q->where('c.provinsi', $v))
            ->groupBy('species', 'month')->selectRaw('species, month, AVG(risk_score) as rata, SUM(CASE WHEN risk_score >= 50 THEN c.luas_km2 ELSE 0 END) as km2')->toBase()->get())->groupBy('species');
        $spInc = ConflictIncident::when($f['provinsi'], fn ($q, $v) => $q->where('provinsi', $v))->selectRaw('species, count(*) as n')->groupBy('species')->pluck('n', 'species');
        $runData = ModelRun::latestRun()?->data;
        $bySpecies = collect(RiskScore::SPECIES)->except('semua')->map(function ($label, $sp) use ($spRows, $spInc, $f, $runData) {
            $rows = $spRows->get($sp, collect())->sortBy('month');
            $cur = $rows->firstWhere('month', $f['bulan']);

            return ['key' => $sp, 'label' => $label, 'rata' => round($cur->rata ?? 0, 1), 'km2' => round($cur->km2 ?? 0),
                'series' => $rows->pluck('rata')->map(fn ($v) => round($v, 1))->all(), 'insiden' => (int) ($spInc[$sp] ?? 0),
                'auc' => $runData['spesies'][$sp]['metrik']['Ensemble (RF + XGBoost)']['auc_roc'] ?? null];
        })->sortByDesc('rata')->values();

        $latest = ConflictIncident::filter(['provinsi' => $f['provinsi'], 'species' => $f['species']])->latest('tanggal')->latest('id')->take(6)->get();
        $stats = [
            'insiden' => ConflictIncident::count(), 'operator' => ConflictIncident::where('sumber', 'Operator')->count(),
            'sel' => $grid->count(), 'kabupaten' => $grid->pluck('kabupaten')->unique()->count(),
            'luas' => round($grid->sum('luas_km2')), 'tahun' => ConflictIncident::max('tanggal'),
        ];

        return view('home', [
            'zoneDist' => $zoneDist, 'byProv' => $byProv, 'topKab' => $topKab, 'bySpecies' => $bySpecies,
            'latest' => $latest, 'stats' => $stats,
            'pageTitle' => 'Dashboard', 'f' => $f, 'now' => $now, 'prev' => $prev, 'next' => $next,
            'indexDelta' => $this->pct($now['index'], $prev['index']),
            'areaDelta' => $this->pct($now['high_km2'], $prev['high_km2']),
            'heat' => $this->heatPoints($now['grid']), 'series' => $series,
            'warnings' => $warnings, 'notes' => $notes, 'run' => ModelRun::latestRun()?->data,
            'monthly' => $monthly, 'nextTop' => $nextTop,
        ]);
    }

    public function map(Request $r)
    {
        $f = $this->filters($r);
        $grid = RiskScore::grid($f['species'], $f['bulan'], $f['provinsi']);
        $incidents = ConflictIncident::filter($f + ['species' => $f['species']])
            ->when(! $f['tahun'], fn ($q) => $q->whereMonth('tanggal', $f['bulan']))
            ->latest('tanggal')->limit(1000)->get();

        return view('risk.map', [
            'pageTitle' => 'Peta Risiko', 'f' => $f,
            'cells' => $grid->map(fn ($c) => [(float) $c->lat, (float) $c->lng, $c->risk_score, $c->zone, $c->kabupaten,
                $c->provinsi, $c->kawasan_terdekat, round($c->jarak_kawasan_km, 1), $c->permukiman_terdekat,
                round($c->jarak_permukiman_km, 1), round($c->elevasi)])->values(),
            'incidents' => $incidents->map(fn ($i) => ['id' => $i->id, 'lat' => $i->lat, 'lng' => $i->lng,
                'lokasi' => $i->lokasi, 'provinsi' => $i->provinsi, 'satwa' => $i->species_label,
                'jenis' => $i->jenis_konflik, 'risiko' => $i->tingkat_risiko, 'tanggal' => $i->tanggal->translatedFormat('d M Y'),
                'sp' => $i->species, 'skor' => $i->skor_risiko,
                'url' => route('incidents.show', $i)])->values(),
            'zoneShare' => collect(RiskScore::ZONES)->map(fn ($v, $z) => $grid->count() ? round($grid->where('zone', $z)->count() / $grid->count() * 100, 1) : 0),
            'hotspots' => $grid->sortByDesc('risk_score')->unique('kabupaten')->take(5)->values(),
            'years' => $this->years(),
            'hotspotPins' => $grid->sortByDesc('risk_score')->unique('kabupaten')->take(5)->map(fn ($h) => ['lat' => (float) $h->lat, 'lng' => (float) $h->lng,
                'kab' => $h->kabupaten, 'prov' => $h->provinsi, 'skor' => $h->risk_score, 'zone' => $h->zone])->values(),
            'photos' => collect(json_decode(@file_get_contents(public_path('img/satwa/credits.json')) ?: '{}', true))
                ->map(fn ($c, $k) => $c + ['url' => asset("img/satwa/$k.jpg"), 'label' => RiskScore::SPECIES[$k] ?? $k]),
        ]);
    }

    public function analytics(Request $r)
    {
        $f = $this->filters($r);
        $f['dari_bulan'] = max(1, min(12, (int) $r->query('dari_bulan', 1)));
        $f['sampai_bulan'] = max($f['dari_bulan'], min(12, (int) $r->query('sampai_bulan', 12)));
        $base = ConflictIncident::filter($f)
            ->whereRaw($this->monthExpr().' between ? and ?', [$f['dari_bulan'], $f['sampai_bulan']]);

        // tren: per bulan jika tahun dipilih, per tahun jika tidak
        $bucket = $f['tahun'] ? $this->monthExpr() : $this->yearExpr();
        $rows = (clone $base)->selectRaw("$bucket as b, jenis_konflik, count(*) as n")->groupBy('b', 'jenis_konflik')->get();
        $labels = $f['tahun'] ? range($f['dari_bulan'], $f['sampai_bulan']) : $rows->pluck('b')->map(fn ($v) => (int) $v)->unique()->sort()->values()->all();
        $trend = $rows->groupBy('jenis_konflik')->map(fn ($g) => collect($labels)->map(fn ($l) => (int) optional($g->firstWhere('b', $l))->n)->all());
        $labelText = $f['tahun'] ? collect($labels)->map(fn ($m) => mb_substr(RiskScore::BULAN[$m], 0, 3))->all() : $labels;

        $dist = (clone $base)->selectRaw('jenis_konflik, count(*) as n')->groupBy('jenis_konflik')->pluck('n', 'jenis_konflik');
        $bySpecies = (clone $base)->selectRaw('species, count(*) as n')->groupBy('species')->pluck('n', 'species');

        // pola musiman risiko dari model
        $seasonal = RiskScore::remember("seasonal:{$f['species']}:{$f['provinsi']}", fn () => RiskScore::query()->join('risk_cells as c', 'c.cell_id', '=', 'risk_scores.cell_id')
            ->where('species', $f['species'])->when($f['provinsi'], fn ($q, $v) => $q->where('c.provinsi', $v))
            ->groupBy('month')->selectRaw('month, AVG(risk_score) as avg')->toBase()->pluck('avg', 'month'));
        $topKab = RiskScore::remember("topkab:{$f['species']}:{$f['provinsi']}:{$f['dari_bulan']}:{$f['sampai_bulan']}", fn () => RiskScore::query()->join('risk_cells as c', 'c.cell_id', '=', 'risk_scores.cell_id')
            ->where('species', $f['species'])->whereBetween('month', [$f['dari_bulan'], $f['sampai_bulan']])
            ->when($f['provinsi'], fn ($q, $v) => $q->where('c.provinsi', $v))
            ->groupBy('c.kabupaten', 'c.provinsi')->selectRaw('c.kabupaten, c.provinsi, AVG(risk_score) as avg')
            ->orderByDesc('avg')->limit(3)->toBase()->get());
        $run = ModelRun::latestRun()?->data;
        $total = $dist->sum();

        // KPI insiden terfilter
        $high = (clone $base)->whereIn('tingkat_risiko', ['Tinggi', 'Sangat Tinggi'])->count();
        $kpi = [
            'total' => $total,
            'kabupaten' => (clone $base)->distinct()->count('kabupaten'),
            'skor' => round((float) (clone $base)->avg('skor_risiko'), 1),
            'pct_tinggi' => $total ? round($high / $total * 100, 1) : 0,
            'satwa' => $bySpecies->sortDesc()->keys()->first(),
            'jenis' => $dist->sortDesc()->keys()->first(),
        ];

        // pola musiman: insiden per bulan (semua tahun) vs skor risiko model
        $incMonth = (clone $base)->selectRaw($this->monthExpr().' as m, count(*) as n')->groupBy('m')->pluck('n', 'm');
        $seasonInc = collect(range(1, 12))->map(fn ($m) => (int) ($incMonth[$m] ?? 0))->all();

        // matriks risiko satwa x bulan
        $matrix = RiskScore::remember("matrix:{$f['provinsi']}", fn () => RiskScore::query()->join('risk_cells as c', 'c.cell_id', '=', 'risk_scores.cell_id')
            ->when($f['provinsi'], fn ($q, $v) => $q->where('c.provinsi', $v))
            ->groupBy('species', 'month')->selectRaw('species, month, AVG(risk_score) as avg')->toBase()->get())
            ->groupBy('species')->map(fn ($g) => $g->pluck('avg', 'month')->map(fn ($v) => round($v, 1)));

        // sebaran insiden per provinsi & kabupaten
        $byProv = (clone $base)->selectRaw('provinsi, count(*) as n')->groupBy('provinsi')->orderByDesc('n')->pluck('n', 'provinsi');
        $byKab = (clone $base)->selectRaw('kabupaten, provinsi, count(*) as n')->groupBy('kabupaten', 'provinsi')->orderByDesc('n')->limit(8)->get();

        // validasi: proporsi insiden per zona vs proporsi luas wilayah per zona (rata-rata 12 bulan)
        $areaZone = RiskScore::remember("areazone:{$f['species']}:{$f['provinsi']}", fn () => RiskScore::query()->join('risk_cells as c', 'c.cell_id', '=', 'risk_scores.cell_id')
            ->where('species', $f['species'])->when($f['provinsi'], fn ($q, $v) => $q->where('c.provinsi', $v))
            ->groupBy('zone')->selectRaw('zone, SUM(c.luas_km2) as km2')->toBase()->pluck('km2', 'zone'));
        $areaTot = max(1, $areaZone->sum());
        $incZone = (clone $base)->selectRaw('tingkat_risiko as z, count(*) as n')->groupBy('z')->pluck('n', 'z');
        $validation = collect(array_reverse(array_keys(RiskScore::ZONES)))->mapWithKeys(fn ($z) => [$z => [
            'area' => round(($areaZone[$z] ?? 0) / $areaTot * 100, 1),
            'insiden' => $total ? round(($incZone[$z] ?? 0) / $total * 100, 1) : 0,
            'color' => RiskScore::ZONES[$z][1],
        ]]);
        $highArea = $validation['Tinggi']['area'] + $validation['Sangat Tinggi']['area'];
        $highInc = $validation['Tinggi']['insiden'] + $validation['Sangat Tinggi']['insiden'];

        return view('risk.analytics', [
            'pageTitle' => 'Analitik', 'f' => $f, 'labels' => $labelText, 'trend' => $trend, 'dist' => $dist,
            'bySpecies' => $bySpecies, 'total' => $total, 'seasonal' => $seasonal, 'topKab' => $topKab,
            'factors' => collect($run['faktor_risiko'] ?? [])->take(6), 'run' => $run, 'years' => $this->years(),
            'kpi' => $kpi, 'seasonInc' => $seasonInc, 'matrix' => $matrix, 'byProv' => $byProv, 'byKab' => $byKab,
            'validation' => $validation, 'highArea' => round($highArea, 1), 'highInc' => round($highInc, 1),
            'lift' => $highArea > 0 ? round($highInc / $highArea, 1) : null,
        ]);
    }

    public function prediction(Request $r)
    {
        $f = $this->filters($r);
        $target = $r->has('bulan') ? $f['bulan'] : (now()->month % 12) + 1; // default: bulan depan
        $ranking = RiskScore::remember("ranking:{$f['species']}:{$f['provinsi']}:$target", fn () => RiskScore::query()->join('risk_cells as c', 'c.cell_id', '=', 'risk_scores.cell_id')
            ->where('species', $f['species'])->where('month', $target)
            ->when($f['provinsi'], fn ($q, $v) => $q->where('c.provinsi', $v))
            ->groupBy('c.kabupaten', 'c.provinsi')
            ->selectRaw('c.kabupaten, c.provinsi, MAX(risk_score) as maks, AVG(risk_score) as rata, SUM(CASE WHEN risk_score >= 50 THEN c.luas_km2 ELSE 0 END) as km2_tinggi')
            ->orderByDesc('maks')->limit(10)->toBase()->get());

        // pembanding: skor maksimum kabupaten yang sama pada bulan berjalan
        $nowMonth = now()->month;
        $current = RiskScore::remember("kabmax:{$f['species']}:{$f['provinsi']}:$nowMonth", fn () => RiskScore::query()->join('risk_cells as c', 'c.cell_id', '=', 'risk_scores.cell_id')
            ->where('species', $f['species'])->where('month', $nowMonth)->when($f['provinsi'], fn ($q, $v) => $q->where('c.provinsi', $v))
            ->groupBy('c.kabupaten')->selectRaw('c.kabupaten, MAX(risk_score) as maks')->toBase()->pluck('maks', 'kabupaten'));
        $grid = RiskScore::grid($f['species'], $target, $f['provinsi']);

        return view('risk.prediction', [
            'pageTitle' => 'Prediksi ML', 'f' => $f, 'target' => $target, 'ranking' => $ranking, 'current' => $current, 'nowMonth' => $nowMonth,
            'cells' => $grid->filter(fn ($c) => $c->risk_score >= 25)->map(fn ($c) => [(float) $c->lat, (float) $c->lng, $c->zone, $c->risk_score, $c->kabupaten])->values(),
            'zoneShare' => collect(RiskScore::ZONES)->map(fn ($v, $z) => $grid->count() ? round($grid->where('zone', $z)->count() / $grid->count() * 100, 1) : 0),
            'run' => ModelRun::latestRun(), 'runs' => ModelRun::latest('id')->take(5)->get(),
            'operatorCount' => ConflictIncident::where('sumber', 'Operator')->count(),
            'trainStatus' => TrainStatus::get(),
        ]);
    }

    public function runPrediction()
    {
        abort_unless(Auth::user()->role === 'admin', 403);
        $status = TrainStatus::get();
        // cegah dua pelatihan bersamaan (kecuali status "running" sudah basi > 30 menit)
        if (($status['state'] ?? null) === 'running' && now()->diffInMinutes($status['started'] ?? now(), true) < 30) {
            return back()->with('error', 'Pelatihan model masih berjalan. Tunggu hingga selesai.');
        }
        TrainStatus::set(['state' => 'running', 'started' => now()->toIso8601String(), 'finished' => null, 'message' => 'Memulai pelatihan…']);
        // jalan di latar belakang: halaman tidak menunggu ±1 menit & server tetap melayani request lain
        $cmd = sprintf('nohup %s artisan spatio:train >> %s 2>&1 &', escapeshellarg(PHP_BINARY), escapeshellarg(storage_path('logs/spatio-train.log')));
        // proses latar belakang memakai koneksi database yang sama dengan aplikasi web (bukan sekadar isi .env)
        $conn = config('database.default');
        $db = config("database.connections.$conn");
        $env = array_filter(['DB_CONNECTION' => $conn, 'DB_DATABASE' => $db['database'] ?? null, 'DB_HOST' => $db['host'] ?? null,
            'DB_PORT' => $db['port'] ?? null, 'DB_USERNAME' => $db['username'] ?? null, 'DB_PASSWORD' => $db['password'] ?? null], fn ($v) => $v !== null);
        Process::path(base_path())->env($env)->run(['sh', '-c', $cmd]);

        return back()->with('status', 'Pelatihan model dimulai di latar belakang. Progres tampil di bawah.');
    }

    public function trainStatus()
    {
        abort_unless(Auth::user()->role === 'admin', 403);
        $s = TrainStatus::get();
        $s['elapsed'] = isset($s['started']) ? (int) \Carbon\Carbon::parse($s['started'])->diffInSeconds(($s['finished'] ?? null) ? \Carbon\Carbon::parse($s['finished']) : now(), true) : null;

        return response()->json($s);
    }

    private function years(): array
    {
        return ConflictIncident::selectRaw($this->yearExpr().' as y')->distinct()->orderByDesc('y')->pluck('y')->map(fn ($y) => (int) $y)->all();
    }

    // ponytail: dua dialek saja (MySQL produksi, SQLite untuk test)
    private function yearExpr(): string
    {
        return DB::getDriverName() === 'sqlite' ? "CAST(strftime('%Y', tanggal) AS INTEGER)" : 'YEAR(tanggal)';
    }

    private function monthExpr(): string
    {
        return DB::getDriverName() === 'sqlite' ? "CAST(strftime('%m', tanggal) AS INTEGER)" : 'MONTH(tanggal)';
    }
}

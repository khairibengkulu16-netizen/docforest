<?php

use App\Models\ConflictIncident;
use App\Models\ModelRun;
use App\Support\TrainStatus;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;

/** Baca CSV jadi generator array asosiatif (hemat memori untuk ~260 ribu baris). */
$csv = function (string $path): Generator {
    $h = fopen($path, 'r');
    $head = fgetcsv($h, escape: '\\');
    while (($row = fgetcsv($h, escape: '\\')) !== false) {
        yield array_combine($head, $row);
    }
    fclose($h);
};

Artisan::command('spatio:import {--dir= : Folder keluaran ML (default ml/output)}', function () use ($csv) {
    $dir = $this->option('dir') ?: base_path('ml/output');
    foreach (['cells.csv', 'risk_scores.csv', 'incidents_gbif.csv', 'model_run.json'] as $f) {
        if (! is_file("$dir/$f")) {
            $this->error("File $dir/$f tidak ditemukan. Jalankan ml/train.py dulu.");

            return 1;
        }
    }

    DB::transaction(function () use ($dir, $csv) {
        DB::table('risk_scores')->delete();
        DB::table('risk_cells')->delete();

        $cols = ['cell_id', 'lat', 'lng', 'provinsi', 'kabupaten', 'luas_km2', 'elevasi', 'kemiringan',
            'jarak_permukiman_km', 'permukiman_terdekat', 'kepadatan_permukiman', 'jarak_kawasan_km',
            'dalam_kawasan', 'kawasan_terdekat'];
        foreach (collect($csv("$dir/cells.csv"))->map(fn ($r) => array_intersect_key($r, array_flip($cols)))->chunk(1000) as $chunk) {
            DB::table('risk_cells')->insert($chunk->values()->all());
        }
        $this->info('risk_cells: '.DB::table('risk_cells')->count());

        $buf = [];
        foreach ($csv("$dir/risk_scores.csv") as $r) {
            $buf[] = ['cell_id' => $r['cell_id'], 'species' => $r['species'], 'month' => (int) $r['month'],
                'hazard' => (float) $r['hazard'], 'exposure' => (float) $r['exposure'],
                'risk_score' => (float) $r['risk_score'], 'zone' => $r['zone']];
            if (count($buf) === 2000) {
                DB::table('risk_scores')->insert($buf);
                $buf = [];
            }
        }
        $buf && DB::table('risk_scores')->insert($buf);
        $this->info('risk_scores: '.DB::table('risk_scores')->count());
    });

    $n = 0;
    foreach ($csv("$dir/incidents_gbif.csv") as $r) {
        ConflictIncident::updateOrCreate(['referensi' => 'GBIF:'.$r['gbif_id']], [
            'tanggal' => $r['tanggal'], 'species' => $r['species'], 'lokasi' => $r['lokasi'],
            'provinsi' => $r['provinsi'], 'kabupaten' => $r['kabupaten'], 'lat' => $r['lat'], 'lng' => $r['lng'],
            'jenis_konflik' => $r['jenis_konflik'], 'tingkat_risiko' => $r['tingkat_risiko'],
            'skor_risiko' => $r['skor_risiko'], 'sumber' => 'GBIF',
            'keterangan' => "Proksi interaksi: kemunculan satwa {$r['jarak_permukiman_km']} km dari permukiman. Dataset: {$r['dataset']}. https://www.gbif.org/occurrence/{$r['gbif_id']}",
        ]);
        $n++;
    }
    $this->info("insiden GBIF: $n");

    // skor ulang insiden input operator memakai peta risiko terbaru
    ConflictIncident::where('sumber', 'Operator')->each(fn ($i) => $i->rescore()->save());

    ModelRun::create(['data' => json_decode(File::get("$dir/model_run.json"), true)]);
    File::ensureDirectoryExists(public_path('geo'));
    File::copy("$dir/kabupaten.geojson", public_path('geo/kabupaten.geojson'));
    $this->info('Import selesai.');
})->purpose('Impor hasil model ML (ml/output) ke database');

Artisan::command('spatio:train', function () {
    TrainStatus::set(['state' => 'running', 'started' => now()->toIso8601String(), 'finished' => null, 'message' => 'Menyiapkan data latih…']);
    try {
        $csv = base_path('ml/data/incidents_operator.csv');
        File::ensureDirectoryExists(dirname($csv));
        $h = fopen($csv, 'w');
        fputcsv($h, ['species', 'lat', 'lng', 'tanggal'], escape: '\\');
        ConflictIncident::where('sumber', 'Operator')->whereNot('species', 'semua')
            ->each(fn ($i) => fputcsv($h, [$i->species, $i->lat, $i->lng, $i->tanggal->toDateString()], escape: '\\'));
        fclose($h);

        $python = is_file(base_path('ml/.venv/bin/python')) ? base_path('ml/.venv/bin/python') : 'python3';
        $this->info('Melatih model...');
        $result = Process::path(base_path())->timeout(1800)
            ->run([$python, '-W', 'ignore', 'ml/train.py'], function ($type, $out) {
                $this->output->write($out);
                // baris log terakhir pipeline jadi pesan progres di halaman
                if ($line = trim(collect(explode("\n", trim($out)))->last() ?? '')) {
                    TrainStatus::set(['message' => preg_replace('/^\[[\d:]+\]\s*/', '', $line)]);
                }
            });
        if ($result->failed()) {
            throw new RuntimeException(trim($result->errorOutput()) ?: 'Proses Python gagal.');
        }
        TrainStatus::set(['message' => 'Mengimpor hasil ke database…']);
        if ($this->call('spatio:import') !== 0) {
            throw new RuntimeException('Impor hasil model gagal.');
        }
        TrainStatus::set(['state' => 'done', 'finished' => now()->toIso8601String(), 'message' => 'Selesai. Peta risiko diperbarui.']);

        return 0;
    } catch (Throwable $e) {
        $this->error('Pelatihan gagal: '.$e->getMessage());
        TrainStatus::set(['state' => 'failed', 'finished' => now()->toIso8601String(), 'message' => mb_substr($e->getMessage(), -300)]);

        return 1;
    }
})->purpose('Latih ulang model (termasuk insiden operator) lalu impor hasilnya');

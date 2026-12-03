<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RiskScore extends Model
{
    public $timestamps = false;

    public const SPECIES = [
        'semua' => 'Semua Satwa',
        'gajah' => 'Gajah Sumatera',
        'harimau' => 'Harimau Sumatera',
        'beruang' => 'Beruang Madu',
        'tapir' => 'Tapir Asia',
        'orangutan' => 'Orangutan Sumatera',
    ];

    public const PROVINSI = ['Aceh', 'Sumatera Utara', 'Sumatera Barat', 'Riau', 'Jambi', 'Sumatera Selatan', 'Bengkulu', 'Lampung'];

    public const ZONES = [ // label => [min, warna]
        'Sangat Tinggi' => [75, '#e5322d'],
        'Tinggi' => [50, '#f08a24'],
        'Sedang' => [25, '#f3c51e'],
        'Rendah' => [0, '#3fbf5f'],
    ];

    public const BULAN = [1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];

    protected $guarded = [];

    public static function zoneOf(float $score): string
    {
        foreach (self::ZONES as $zone => [$min]) {
            if ($score >= $min) {
                return $zone;
            }
        }

        return 'Rendah';
    }

    public static function badgeClass(?string $zone): string
    {
        return match ($zone) {
            'Sangat Tinggi', 'Tinggi' => 'badge-high',
            'Sedang' => 'badge-mid',
            default => 'badge-low',
        };
    }

    /**
     * Cache hasil turunan peta risiko. Data hanya berubah saat model diimpor ulang, jadi kunci memuat
     * ID model terakhir: impor baru = kunci baru, cache lama otomatis tidak terpakai.
     */
    public static function remember(string $key, \Closure $fn)
    {
        $run = ModelRun::max('id') ?? 0;

        return \Illuminate\Support\Facades\Cache::rememberForever("spatio:$run:$key", $fn);
    }

    /** Skor per sel untuk satu spesies & bulan, digabung atribut sel (opsional filter provinsi). */
    public static function grid(string $species, int $month, ?string $provinsi = null)
    {
        return self::remember("grid:$species:$month:$provinsi", fn () => self::query()
            ->join('risk_cells as c', 'c.cell_id', '=', 'risk_scores.cell_id')
            ->where('species', $species)->where('month', $month)
            ->when($provinsi, fn ($q) => $q->where('c.provinsi', $provinsi))
            ->toBase()   // objek ringan (bukan model Eloquent): lebih cepat dibuat & di-cache
            ->get(['risk_scores.cell_id', 'c.lat', 'c.lng', 'c.provinsi', 'c.kabupaten', 'c.luas_km2',
                'c.kawasan_terdekat', 'c.jarak_kawasan_km', 'c.permukiman_terdekat', 'c.jarak_permukiman_km',
                'c.elevasi', 'hazard', 'exposure', 'risk_score', 'zone']));
    }
}

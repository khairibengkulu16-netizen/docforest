<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class ConflictIncident extends Model
{
    public const JENIS = ['Perkebunan', 'Permukiman', 'Hutan', 'Ternak', 'Lainnya'];

    protected $fillable = [
        'tanggal', 'species', 'lokasi', 'provinsi', 'kabupaten', 'lat', 'lng', 'jenis_konflik',
        'tingkat_risiko', 'skor_risiko', 'sumber', 'referensi', 'keterangan', 'user_id',
    ];

    protected $casts = ['tanggal' => 'date', 'lat' => 'float', 'lng' => 'float', 'skor_risiko' => 'float'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function getSpeciesLabelAttribute(): string
    {
        return RiskScore::SPECIES[$this->species] ?? $this->species;
    }

    /** Filter umum dipakai halaman Data, Peta, Analitik, dan Laporan. */
    public function scopeFilter(Builder $q, array $f): Builder
    {
        return $q
            ->when($f['provinsi'] ?? null, fn ($q, $v) => $q->where('provinsi', $v))
            ->when($f['species'] ?? null, fn ($q, $v) => $v === 'semua' ? $q : $q->where('species', $v))
            ->when($f['jenis'] ?? null, fn ($q, $v) => $q->where('jenis_konflik', $v))
            ->when($f['tahun'] ?? null, fn ($q, $v) => $q->whereYear('tanggal', $v))
            ->when($f['dari'] ?? null, fn ($q, $v) => $q->whereDate('tanggal', '>=', $v))
            ->when($f['sampai'] ?? null, fn ($q, $v) => $q->whereDate('tanggal', '<=', $v))
            ->when($f['q'] ?? null, function ($q, $v) {
                // label satwa ("Harimau Sumatera") dipetakan ke kode yang tersimpan ("harimau")
                $keys = collect(RiskScore::SPECIES)->except('semua')
                    ->filter(fn ($label, $key) => str_contains(mb_strtolower($label), mb_strtolower($v)) || str_contains($key, mb_strtolower($v)))->keys();

                return $q->where(fn ($w) => $w->where('lokasi', 'like', "%$v%")->orWhere('kabupaten', 'like', "%$v%")
                    ->orWhere('provinsi', 'like', "%$v%")->orWhere('jenis_konflik', 'like', "%$v%")->orWhereIn('species', $keys));
            });
    }

    /** Ambil skor risiko dari sel grid 0.1 derajat tempat titik berada, untuk spesies & bulan kejadian. */
    public function rescore(): static
    {
        $cell = sprintf('%.2f_%.2f', floor($this->lng * 10) / 10 + 0.05, floor($this->lat * 10) / 10 + 0.05);
        $row = RiskScore::where('cell_id', $cell)->where('species', $this->species)
            ->where('month', $this->tanggal->month)->first();
        $cellInfo = \DB::table('risk_cells')->where('cell_id', $cell)->first();
        $this->skor_risiko = $row?->risk_score;
        $this->tingkat_risiko = $row ? $row->zone : ($this->tingkat_risiko ?: 'Rendah');
        $this->provinsi = $cellInfo->provinsi ?? $this->provinsi;
        $this->kabupaten = $this->kabupaten ?: ($cellInfo->kabupaten ?? '-');

        return $this;
    }

    public function canBeEditedBy(?User $user): bool
    {
        return $user && ($user->role === 'admin' || ($this->user_id && $this->user_id === $user->id));
    }
}

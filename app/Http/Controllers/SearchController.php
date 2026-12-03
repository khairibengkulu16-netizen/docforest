<?php

namespace App\Http\Controllers;

use App\Models\ConflictIncident;
use App\Models\RiskScore;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SearchController extends Controller
{
    /** Saran pencarian global di header: kabupaten, kawasan konservasi, lokasi kejadian, satwa. */
    public function suggest(Request $r)
    {
        $q = trim((string) $r->query('q'));
        if (mb_strlen($q) < 2) {
            return response()->json([]);
        }
        $like = '%'.str_replace(['%', '_'], ['\%', '\_'], $q).'%';
        $month = now()->month;

        $kab = DB::table('risk_cells as c')
            ->leftJoin('risk_scores as s', fn ($j) => $j->on('s.cell_id', '=', 'c.cell_id')->where('s.species', 'semua')->where('s.month', $month))
            ->where(fn ($w) => $w->where('c.kabupaten', 'like', $like)->orWhere('c.provinsi', 'like', $like))
            ->groupBy('c.kabupaten', 'c.provinsi')
            ->selectRaw('c.kabupaten, c.provinsi, MAX(s.risk_score) as maks, AVG(c.lat) as lat, AVG(c.lng) as lng')
            ->orderByRaw('CASE WHEN c.kabupaten LIKE ? THEN 0 ELSE 1 END', [$q.'%'])->orderBy('c.kabupaten')
            ->limit(6)->get()
            ->map(fn ($k) => ['group' => 'Kabupaten/Kota', 'icon' => 'area', 'title' => $k->kabupaten, 'subtitle' => $k->provinsi.($k->maks !== null ? ' · risiko maks '.round($k->maks) : ''),
                'zone' => $k->maks !== null ? RiskScore::zoneOf($k->maks) : null,
                'url' => route('risk.map', ['provinsi' => $k->provinsi, 'kab' => $k->kabupaten])]);

        $kawasan = DB::table('risk_cells')->where('kawasan_terdekat', 'like', $like)->where('jarak_kawasan_km', 0)
            ->groupBy('kawasan_terdekat')->selectRaw('kawasan_terdekat as nama, AVG(lat) as lat, AVG(lng) as lng, MIN(provinsi) as provinsi')
            ->limit(4)->get()
            ->map(fn ($k) => ['group' => 'Kawasan Konservasi', 'icon' => 'tree', 'title' => $k->nama, 'subtitle' => $k->provinsi,
                'url' => route('risk.map', ['fokus' => round($k->lat, 3).','.round($k->lng, 3)])]);

        $species = collect(RiskScore::SPECIES)->except('semua')
            ->filter(fn ($label, $key) => str_contains(mb_strtolower($label), mb_strtolower($q)) || str_contains($key, mb_strtolower($q)))
            ->map(fn ($label, $key) => ['group' => 'Satwa', 'icon' => 'paw', 'title' => $label,
                'subtitle' => ConflictIncident::where('species', $key)->count().' data konflik · lihat peta & data',
                'url' => route('incidents.index', ['species' => $key])])->values();

        $lokasi = ConflictIncident::where(fn ($w) => $w->where('lokasi', 'like', $like)->orWhere('kabupaten', 'like', $like))
            ->latest('tanggal')->limit(5)->get()
            ->map(fn ($i) => ['group' => 'Lokasi Kejadian', 'icon' => 'map-pin', 'title' => $i->lokasi,
                'subtitle' => $i->species_label.' · '.$i->tanggal->translatedFormat('d M Y'), 'zone' => $i->tingkat_risiko,
                'url' => route('incidents.show', $i)]);

        return response()->json($kab->concat($kawasan)->concat($species)->concat($lokasi)->values());
    }
}

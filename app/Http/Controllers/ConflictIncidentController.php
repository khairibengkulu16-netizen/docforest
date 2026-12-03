<?php

namespace App\Http\Controllers;

use App\Models\ConflictIncident;
use App\Models\RiskScore;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class ConflictIncidentController extends Controller
{
    public static function filtersFrom(Request $r): array
    {
        return array_filter($r->only(['provinsi', 'species', 'jenis', 'dari', 'sampai', 'q', 'tahun']), fn ($v) => $v !== null && $v !== '');
    }

    public function index(Request $r)
    {
        $f = self::filtersFrom($r);
        $sort = in_array($r->query('sort'), ['tanggal', 'jenis_konflik', 'skor_risiko', 'lokasi'], true) ? $r->query('sort') : 'tanggal';
        $dir = $r->query('dir') === 'asc' ? 'asc' : 'desc';
        $incidents = ConflictIncident::filter($f)->orderBy($sort, $dir)->orderByDesc('id')->paginate(10)->withQueryString();

        return view('risk.data', ['pageTitle' => 'Data Konflik', 'incidents' => $incidents, 'f' => $f, 'sort' => $sort, 'dir' => $dir]);
    }

    public function show(ConflictIncident $incident)
    {
        return view('risk.incident-show', ['pageTitle' => 'Detail Konflik', 'i' => $incident]);
    }

    public function create()
    {
        return view('risk.incident-form', ['pageTitle' => 'Tambah Data Konflik', 'i' => new ConflictIncident(['tanggal' => now()])]);
    }

    public function store(Request $r)
    {
        $i = new ConflictIncident($this->validated($r) + ['sumber' => 'Operator', 'user_id' => Auth::id()]);
        $i->rescore()->save();

        return redirect()->route('incidents.index')->with('status', 'Data konflik ditambahkan (tingkat risiko: '.$i->tingkat_risiko.').');
    }

    public function edit(ConflictIncident $incident)
    {
        abort_unless($incident->canBeEditedBy(Auth::user()), 403);

        return view('risk.incident-form', ['pageTitle' => 'Ubah Data Konflik', 'i' => $incident]);
    }

    public function update(Request $r, ConflictIncident $incident)
    {
        abort_unless($incident->canBeEditedBy(Auth::user()), 403);
        $incident->fill($this->validated($r))->rescore()->save();

        return redirect()->route('incidents.index')->with('status', 'Data konflik diperbarui.');
    }

    public function destroy(ConflictIncident $incident)
    {
        abort_unless($incident->canBeEditedBy(Auth::user()), 403);
        $incident->delete();

        return back()->with('status', 'Data konflik dihapus.');
    }

    private function validated(Request $r): array
    {
        $data = $r->validate([
            'tanggal' => ['required', 'date', 'before_or_equal:today'],
            'species' => ['required', Rule::in(array_keys(array_diff_key(RiskScore::SPECIES, ['semua' => 1])))],
            'lokasi' => ['required', 'string', 'max:255'],
            'kabupaten' => ['nullable', 'string', 'max:100'],
            'provinsi' => ['required', Rule::in(RiskScore::PROVINSI)],
            // batas kotak Pulau Sumatra
            'lat' => ['required', 'numeric', 'between:-6.2,6.2'],
            'lng' => ['required', 'numeric', 'between:95,106.2'],
            'jenis_konflik' => ['required', Rule::in(ConflictIncident::JENIS)],
            'keterangan' => ['nullable', 'string', 'max:2000'],
        ]);

        // bounding box saja meloloskan Malaysia/laut: titik harus dekat (<= ~15 km) sel daratan Sumatra
        $onLand = \DB::table('risk_cells')->whereBetween('lat', [$data['lat'] - .15, $data['lat'] + .15])
            ->whereBetween('lng', [$data['lng'] - .15, $data['lng'] + .15])->exists();
        if (! $onLand && \DB::table('risk_cells')->exists()) {
            throw \Illuminate\Validation\ValidationException::withMessages(['lat' => 'Koordinat berada di luar daratan Sumatra.']);
        }

        return $data;
    }
}

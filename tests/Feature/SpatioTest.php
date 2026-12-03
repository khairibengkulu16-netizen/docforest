<?php

namespace Tests\Feature;

use App\Models\ConflictIncident;
use App\Models\Document;
use App\Models\PermissionRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;
use ZipArchive;

class SpatioTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $staff;

    protected function setUp(): void
    {
        parent::setUp();
        Artisan::call('spatio:import');
        $this->admin = User::create(['name' => 'Admin', 'email' => 'a@x.id', 'password' => 'secret123', 'role' => 'admin', 'approved' => true]);
        $this->staff = User::create(['name' => 'Linia', 'email' => 's@x.id', 'password' => 'secret123', 'role' => 'staff', 'approved' => true]);
    }

    public function test_import_loads_model_outputs(): void
    {
        $this->assertGreaterThan(3000, \DB::table('risk_cells')->count());
        $this->assertSame(\DB::table('risk_cells')->count() * 12 * 6, \DB::table('risk_scores')->count());
        $this->assertGreaterThan(0, ConflictIncident::where('sumber', 'GBIF')->count());
    }

    public function test_all_pages_render(): void
    {
        $i = ConflictIncident::first();
        $urls = [
            route('home'), route('home', ['provinsi' => 'Lampung', 'species' => 'gajah', 'bulan' => 5]), route('risk.map'), route('risk.map', ['species' => 'gajah', 'provinsi' => 'Lampung', 'tahun' => 2024]),
            route('risk.analytics'), route('risk.analytics', ['tahun' => 2024, 'species' => 'orangutan']),
            route('risk.prediction'), route('incidents.index'), route('incidents.index', ['q' => 'Langkat', 'jenis' => 'Hutan']),
            route('incidents.create'), route('incidents.show', $i), route('incidents.edit', $i),
            route('risk.reports'), route('risk.reports', 'zonasi'), route('risk.reports', 'konflik'), route('risk.reports', 'kustom'),
            route('documents.index'), route('documents.personal'), route('documents.create'),
            route('admin.users'), route('admin.approvals'), route('admin.documents'),
            route('notifications.index'), route('profile.edit'),
        ];
        foreach ($urls as $url) {
            $this->actingAs($this->admin)->get($url)->assertOk();
        }
        $this->actingAs($this->staff)->get(route('home'))->assertOk()->assertDontSee(route('admin.users'));
        $this->actingAs($this->staff)->get('/halaman-tidak-ada')->assertNotFound()->assertSee('Halaman tidak ditemukan');
        $this->actingAs($this->staff)->get(route('admin.users'))->assertForbidden()->assertSee('Akses ditolak');
    }

    public function test_global_search_finds_kabupaten_species_and_locations(): void
    {
        $res = $this->actingAs($this->staff)->getJson(route('search.suggest', ['q' => 'lampung tim']))->assertOk();
        $kab = collect($res->json())->firstWhere('group', 'Kabupaten/Kota');
        $this->assertSame('Lampung Timur', $kab['title']);
        $this->assertStringContainsString('kab=Lampung', $kab['url']);

        $groups = collect($this->actingAs($this->staff)->getJson(route('search.suggest', ['q' => 'harimau sumatera']))->json())->pluck('group');
        $this->assertContains('Satwa', $groups);
        $this->assertContains('Kawasan Konservasi', collect($this->actingAs($this->staff)->getJson(route('search.suggest', ['q' => 'Way Kambas']))->json())->pluck('group'));
        $this->actingAs($this->staff)->getJson(route('search.suggest', ['q' => 'x']))->assertExactJson([]);

        // pencarian penuh: label satwa dipetakan ke kode yang tersimpan
        $this->actingAs($this->staff)->get(route('incidents.index', ['q' => 'Harimau Sumatera']))->assertOk()->assertSee('Harimau Sumatera');
        $this->actingAs($this->staff)->get(route('risk.map', ['kab' => 'Lampung Timur', 'provinsi' => 'Lampung']))->assertOk();
        $this->actingAs($this->staff)->get(route('risk.map', ['fokus' => '-4.9,105.8']))->assertOk();
    }

    public function test_guest_pages_render(): void
    {
        $this->get(route('login'))->assertOk()->assertSee('Selamat datang kembali');
        $this->get(route('register'))->assertOk()->assertSee('Daftar akun operator');
        $this->post(route('login'), ['email' => 'a@x.id', 'password' => 'salah'])->assertSessionHasErrors('email');
    }

    public function test_operator_incident_crud_and_permissions(): void
    {
        $data = ['tanggal' => '2025-05-01', 'species' => 'gajah', 'lokasi' => 'Labuhan Ratu', 'provinsi' => 'Lampung',
            'lat' => -5.1749, 'lng' => 105.6687, 'jenis_konflik' => 'Perkebunan', 'keterangan' => 'uji'];
        $this->actingAs($this->staff)->post(route('incidents.store'), $data)->assertRedirect(route('incidents.index'));
        $mine = ConflictIncident::where('sumber', 'Operator')->firstOrFail();
        $this->assertNotNull($mine->skor_risiko, 'skor risiko diambil dari sel grid');
        $this->assertSame('Lampung Timur', $mine->kabupaten);

        $this->actingAs($this->staff)->put(route('incidents.update', $mine), ['jenis_konflik' => 'Permukiman'] + $data)->assertRedirect();
        $this->assertSame('Permukiman', $mine->fresh()->jenis_konflik);

        $gbif = ConflictIncident::where('sumber', 'GBIF')->first();
        $this->actingAs($this->staff)->get(route('incidents.edit', $gbif))->assertForbidden();
        $this->actingAs($this->staff)->delete(route('incidents.destroy', $gbif))->assertForbidden();
        $this->actingAs($this->staff)->post(route('incidents.store'), ['lat' => 20] + $data)->assertSessionHasErrors('lat');
        $this->actingAs($this->staff)->post(route('risk.prediction.run'))->assertForbidden();

        $this->actingAs($this->staff)->delete(route('incidents.destroy', $mine))->assertRedirect();
        $this->assertModelMissing($mine);
    }

    public function test_every_report_exports_in_its_formats(): void
    {
        foreach (\App\Http\Controllers\ReportController::TYPES as $type => [, $spatial]) {
            foreach (['pdf', 'xlsx', 'geojson', 'shp'] as $fmt) {
                $res = $this->actingAs($this->admin)->get(route('reports.export', ['laporan' => $type, 'format' => $fmt, 'provinsi' => 'Lampung']));
                if (! $spatial && in_array($fmt, ['geojson', 'shp'])) {
                    $res->assertRedirect()->assertSessionHasErrors('format');

                    continue;
                }
                $res->assertOk();
                if ($fmt === 'geojson') {
                    $geo = json_decode($res->streamedContent(), true);
                    $this->assertNotEmpty($geo['features'], "$type geojson kosong");
                }
                if ($fmt === 'shp') {
                    $zip = new ZipArchive;
                    $zip->open($res->baseResponse->getFile()->getPathname());
                    $this->assertSame(5, $zip->numFiles);
                    $shp = $zip->getFromIndex(0);
                    // panjang file di header (word 16-bit, big-endian) harus sama dengan ukuran sebenarnya
                    $this->assertSame(strlen($shp), unpack('N', substr($shp, 24, 4))[1] * 2, "$type shp header");
                    $this->assertSame(9994, unpack('N', substr($shp, 0, 4))[1]);
                }
            }
        }
    }

    public function test_used_permission_no_longer_grants_inline_preview(): void
    {
        $doc = Document::create(['title' => 'Rahasia', 'file_path' => 'documents/x.pdf', 'uploader_id' => $this->admin->id, 'status' => 'rahasia']);
        $pr = PermissionRequest::create(['document_id' => $doc->id, 'requester_id' => $this->staff->id, 'status' => 'approved', 'used' => true]);
        $this->actingAs($this->staff)->get(route('documents.inline', $doc))->assertForbidden();
        $pr->update(['used' => false]);
        $this->actingAs($this->staff)->get(route('documents.inline', $doc))->assertOk();
    }
}

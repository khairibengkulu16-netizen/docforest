<?php

namespace Tests\Feature;

use App\Models\ConflictIncident;
use App\Models\Document;
use App\Models\User;
use Illuminate\Support\Facades\Storage;

/**
 * Matriks hak akses: setiap halaman GET diuji untuk tamu, operator, dan admin.
 * Nilai: 200 = boleh, 403 = ditolak, 'login' = dialihkan ke login.
 */
class RoleAccessMatrixTest extends SpatioTestCase
{
    protected bool $withModel = true;

    private function pages(): array
    {
        Storage::fake('local');
        Storage::put('documents/a.pdf', '%PDF');
        $doc = Document::create(['title' => 'Umum', 'file_path' => 'documents/a.pdf', 'uploader_id' => $this->admin->id, 'status' => 'umum']);
        $gbif = ConflictIncident::where('sumber', 'GBIF')->first();
        $ok = 200;

        //                                                     tamu     operator  admin
        return [
            'dashboard' => [route('home'),                        'login', $ok, $ok],
            'peta' => [route('risk.map'),                         'login', $ok, $ok],
            'analitik' => [route('risk.analytics'),               'login', $ok, $ok],
            'prediksi' => [route('risk.prediction'),              'login', $ok, $ok],
            'status pelatihan' => [route('risk.prediction.status'), 'login', 403, $ok],
            'data' => [route('incidents.index'),                  'login', $ok, $ok],
            'tambah data' => [route('incidents.create'),          'login', $ok, $ok],
            'detail data' => [route('incidents.show', $gbif),     'login', $ok, $ok],
            'ubah data GBIF' => [route('incidents.edit', $gbif),  'login', 403, $ok],
            'laporan' => [route('risk.reports'),                  'login', $ok, $ok],
            'laporan zonasi' => [route('risk.reports', 'zonasi'), 'login', $ok, $ok],
            'ekspor' => [route('reports.export', ['laporan' => 'wilayah', 'format' => 'xlsx']), 'login', $ok, $ok],
            'cari' => [route('search.suggest', ['q' => 'aceh']),  'login', $ok, $ok],
            'dokumen' => [route('documents.index'),               'login', $ok, $ok],
            'dokumen saya' => [route('documents.personal'),       'login', $ok, $ok],
            'upload' => [route('documents.create'),               'login', $ok, $ok],
            'detail dokumen' => [route('documents.show', $doc),   'login', $ok, $ok],
            'unduh dokumen umum' => [route('documents.download', $doc), 'login', $ok, $ok],
            'admin user' => [route('admin.users'),                'login', 403, $ok],
            'admin persetujuan' => [route('admin.approvals'),     'login', 403, $ok],
            'admin dokumen' => [route('admin.documents'),         'login', 403, $ok],
            'notifikasi' => [route('notifications.index'),        'login', $ok, $ok],
            'pengaturan' => [route('profile.edit'),               'login', $ok, $ok],
        ];
    }

    private function check(?User $user, int $col): void
    {
        $fails = [];
        foreach ($this->pages() as $name => $row) {
            $expect = $row[$col];
            $req = $user ? $this->actingAs($user) : $this;
            $res = $req->get($row[0]);
            $got = $res->isRedirect(route('login')) ? 'login' : $res->getStatusCode();
            if ($got !== $expect) {
                $fails[] = "$name: diharapkan $expect, didapat $got";
            }
            auth()->forgetGuards();
        }
        $this->assertSame([], $fails);
    }

    public function test_guest_matrix(): void
    {
        $this->check(null, 1);
    }

    public function test_operator_matrix(): void
    {
        $this->check($this->staff, 2);
    }

    public function test_admin_matrix(): void
    {
        $this->check($this->admin, 3);
    }

    public function test_operator_ui_hides_admin_only_controls(): void
    {
        $this->actingAs($this->staff)->get(route('home'))->assertDontSee(route('admin.users'), false);
        $this->actingAs($this->staff)->get(route('risk.prediction'))->assertDontSee(route('risk.prediction.run'), false)->assertSee('Hanya admin');
        $gbif = ConflictIncident::where('sumber', 'GBIF')->first();
        $this->actingAs($this->staff)->get(route('incidents.show', $gbif))->assertDontSee(route('incidents.edit', $gbif), false);
        $this->actingAs($this->staff)->get(route('incidents.index'))->assertDontSee(route('incidents.edit', $gbif), false);
        // admin melihat kontrol yang sama
        $this->actingAs($this->admin)->get(route('home'))->assertSee(route('admin.users'), false);
        $this->actingAs($this->admin)->get(route('risk.prediction'))->assertSee(route('risk.prediction.run'), false);
        $this->actingAs($this->admin)->get(route('incidents.show', $gbif))->assertSee(route('incidents.edit', $gbif), false);
    }
}

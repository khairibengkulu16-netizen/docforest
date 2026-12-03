<?php

namespace Tests\Feature;

use App\Models\ConflictIncident;

class IncidentTest extends SpatioTestCase
{
    protected bool $withModel = true;

    private function createAs($user, array $override = []): ConflictIncident
    {
        $this->actingAs($user)->post(route('incidents.store'), $this->incidentData($override))->assertRedirect(route('incidents.index'));

        return ConflictIncident::where('sumber', 'Operator')->latest('id')->firstOrFail();
    }

    // ---------- positif ----------
    public function test_operator_input_gets_risk_score_and_kabupaten_from_model(): void
    {
        $i = $this->createAs($this->staff);
        $this->assertSame('Lampung Timur', $i->kabupaten);
        $this->assertNotNull($i->skor_risiko);
        $this->assertContains($i->tingkat_risiko, ['Rendah', 'Sedang', 'Tinggi', 'Sangat Tinggi']);
        $this->assertSame($this->staff->id, $i->user_id);
    }

    public function test_province_is_corrected_from_coordinates(): void
    {
        $i = $this->createAs($this->staff, ['provinsi' => 'Aceh']);   // koordinat sebenarnya di Lampung
        $this->assertSame('Lampung', $i->provinsi);
    }

    public function test_owner_can_update_and_delete_own_incident(): void
    {
        $i = $this->createAs($this->staff);
        $this->actingAs($this->staff)->put(route('incidents.update', $i), $this->incidentData(['jenis_konflik' => 'Permukiman', 'tanggal' => '2025-12-10']))->assertRedirect();
        $i->refresh();
        $this->assertSame('Permukiman', $i->jenis_konflik);
        $this->assertSame(12, $i->tanggal->month);
        $this->actingAs($this->staff)->delete(route('incidents.destroy', $i))->assertRedirect();
        $this->assertModelMissing($i);
    }

    public function test_admin_can_edit_any_incident_including_gbif(): void
    {
        $gbif = ConflictIncident::where('sumber', 'GBIF')->first();
        $this->actingAs($this->admin)->get(route('incidents.edit', $gbif))->assertOk();
        $this->actingAs($this->admin)->put(route('incidents.update', $gbif), $this->incidentData(['lokasi' => 'Dikoreksi admin']))->assertRedirect();
        $this->assertSame('Dikoreksi admin', $gbif->fresh()->lokasi);
    }

    public function test_filters_return_matching_rows_only(): void
    {
        $this->createAs($this->staff, ['lokasi' => 'Desa Uji Filter', 'species' => 'harimau']);
        // cek baris tabel (link lokasi), bukan sekadar teks — kata kunci juga tampil di chip filter & kolom cari
        $row = '>Desa Uji Filter</a>';
        $this->actingAs($this->staff)->get(route('incidents.index', ['q' => 'Harimau Sumatera']))->assertOk()->assertSee($row, false);
        $this->actingAs($this->staff)->get(route('incidents.index', ['q' => 'Desa Uji Filter']))->assertOk()->assertSee($row, false);
        $this->actingAs($this->staff)->get(route('incidents.index', ['q' => 'Desa Uji Filter', 'species' => 'gajah']))->assertOk()->assertDontSee($row, false);
        $this->actingAs($this->staff)->get(route('incidents.index', ['q' => 'Desa Uji Filter', 'dari' => '2025-06-01']))->assertOk()->assertDontSee($row, false);
        $this->actingAs($this->staff)->get(route('incidents.index', ['provinsi' => 'Aceh', 'q' => 'Desa Uji Filter']))->assertOk()->assertSee('Tidak ada data yang cocok');
    }

    // ---------- negatif ----------
    public function test_required_fields_are_enforced(): void
    {
        foreach (['tanggal', 'species', 'lokasi', 'provinsi', 'lat', 'lng', 'jenis_konflik'] as $field) {
            $data = $this->incidentData();
            unset($data[$field]);
            $this->actingAs($this->staff)->post(route('incidents.store'), $data)->assertSessionHasErrors($field);
        }
        $this->assertSame(0, ConflictIncident::where('sumber', 'Operator')->count());
    }

    public function test_invalid_values_are_rejected(): void
    {
        $cases = [
            'tanggal' => now()->addDay()->toDateString(),   // tanggal di masa depan
            'species' => 'semua',                            // bukan spesies nyata
            'jenis_konflik' => 'Banjir',
            'provinsi' => 'Jawa Barat',
            'lokasi' => str_repeat('a', 256),
            'lat' => 'abc',
        ];
        foreach ($cases as $field => $value) {
            $this->actingAs($this->staff)->post(route('incidents.store'), $this->incidentData([$field => $value]))->assertSessionHasErrors($field);
        }
        $this->assertSame(0, ConflictIncident::where('sumber', 'Operator')->count());
    }

    public function test_coordinates_outside_sumatra_are_rejected(): void
    {
        $outside = [
            [-7.2, 110.4],    // Jawa (di luar kotak)
            [3.14, 101.69],   // Kuala Lumpur, Malaysia (di dalam kotak)
            [-2.0, 96.5],     // Samudra Hindia (di dalam kotak)
        ];
        foreach ($outside as [$lat, $lng]) {
            $this->actingAs($this->staff)->post(route('incidents.store'), $this->incidentData(['lat' => $lat, 'lng' => $lng]))->assertSessionHasErrors('lat');
        }
        $this->assertSame(0, ConflictIncident::where('sumber', 'Operator')->count());
    }

    public function test_other_staff_cannot_edit_or_delete_someone_elses_incident(): void
    {
        $i = $this->createAs($this->staff);
        $this->actingAs($this->staff2)->get(route('incidents.edit', $i))->assertForbidden();
        $this->actingAs($this->staff2)->put(route('incidents.update', $i), $this->incidentData(['lokasi' => 'Diretas']))->assertForbidden();
        $this->actingAs($this->staff2)->delete(route('incidents.destroy', $i))->assertForbidden();
        $this->assertSame('Labuhan Ratu', $i->fresh()->lokasi);
    }

    public function test_staff_cannot_modify_gbif_records(): void
    {
        $gbif = ConflictIncident::where('sumber', 'GBIF')->first();
        $this->actingAs($this->staff)->get(route('incidents.edit', $gbif))->assertForbidden();
        $this->actingAs($this->staff)->delete(route('incidents.destroy', $gbif))->assertForbidden();
        $this->assertModelExists($gbif);
    }

    public function test_missing_incident_returns_404_and_unknown_sort_is_ignored(): void
    {
        $this->actingAs($this->staff)->get(route('incidents.show', 999999))->assertNotFound();
        $this->actingAs($this->staff)->get(route('incidents.index', ['sort' => 'password; drop table users', 'dir' => 'sideways']))->assertOk();
    }

    public function test_html_in_input_is_escaped_on_output(): void
    {
        $i = $this->createAs($this->staff, ['lokasi' => '<script>alert(1)</script>', 'keterangan' => '<img src=x onerror=alert(1)>']);
        $this->actingAs($this->staff)->get(route('incidents.show', $i))->assertOk()
            ->assertDontSee('<script>alert(1)</script>', false)->assertDontSee('<img src=x', false)
            ->assertSee('&lt;script&gt;', false);
    }
}

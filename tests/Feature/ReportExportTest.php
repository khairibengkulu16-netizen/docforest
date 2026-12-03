<?php

namespace Tests\Feature;

use ZipArchive;

class ReportExportTest extends SpatioTestCase
{
    protected bool $withModel = true;

    private function export(array $q)
    {
        return $this->actingAs($this->staff)->get(route('reports.export', $q));
    }

    // ---------- positif ----------
    public function test_conflict_geojson_respects_filters(): void
    {
        $geo = json_decode($this->export(['laporan' => 'konflik', 'format' => 'geojson', 'provinsi' => 'Lampung', 'species' => 'gajah'])->assertOk()->streamedContent(), true);
        $this->assertNotEmpty($geo['features']);
        foreach ($geo['features'] as $f) {
            $this->assertSame('Lampung', $f['properties']['provinsi']);
            $this->assertSame('Gajah Sumatera', $f['properties']['satwa']);
            [$lng, $lat] = $f['geometry']['coordinates'];
            $this->assertTrue($lng > 95 && $lng < 106.2 && $lat > -6.2 && $lat < 6.2);
        }
    }

    public function test_zonation_geojson_has_one_square_per_cell(): void
    {
        $geo = json_decode($this->export(['laporan' => 'zonasi', 'format' => 'geojson', 'provinsi' => 'Bengkulu'])->assertOk()->streamedContent(), true);
        $this->assertSame(\DB::table('risk_cells')->where('provinsi', 'Bengkulu')->count(), count($geo['features']));
        $this->assertCount(5, $geo['features'][0]['geometry']['coordinates'][0]);   // ring tertutup
    }

    public function test_pdf_and_excel_are_real_files(): void
    {
        $this->assertStringStartsWith('%PDF', $this->export(['laporan' => 'wilayah', 'format' => 'pdf'])->assertOk()->getContent());
        $xlsx = $this->export(['laporan' => 'periode', 'format' => 'xlsx'])->assertOk()->baseResponse->getFile()->getPathname();
        $this->assertSame("PK\x03\x04", file_get_contents($xlsx, false, null, 0, 4));   // xlsx = zip
    }

    public function test_empty_result_still_produces_valid_shapefile(): void
    {
        $zipPath = $this->export(['laporan' => 'konflik', 'format' => 'shp', 'dari' => '2099-01-01'])->assertOk()->baseResponse->getFile()->getPathname();
        $zip = new ZipArchive;
        $this->assertTrue($zip->open($zipPath));
        $shp = $zip->getFromIndex(0);
        $this->assertSame(100, strlen($shp));   // hanya header, 0 record
        $this->assertSame(50, unpack('N', substr($shp, 24, 4))[1]);
    }

    // ---------- negatif ----------
    public function test_invalid_report_or_format_is_rejected(): void
    {
        $this->export(['format' => 'pdf'])->assertSessionHasErrors('laporan');
        $this->export(['laporan' => 'konflik'])->assertSessionHasErrors('format');
        $this->export(['laporan' => 'gaji-pegawai', 'format' => 'pdf'])->assertSessionHasErrors('laporan');
        $this->export(['laporan' => 'konflik', 'format' => 'exe'])->assertSessionHasErrors('format');
    }

    public function test_non_spatial_reports_refuse_gis_formats(): void
    {
        foreach (['wilayah', 'spesies', 'periode'] as $laporan) {
            foreach (['geojson', 'shp'] as $fmt) {
                $this->export(['laporan' => $laporan, 'format' => $fmt])->assertRedirect()->assertSessionHasErrors('format');
            }
        }
    }

    public function test_garbage_filter_values_do_not_break_export(): void
    {
        $this->export(['laporan' => 'rekap', 'format' => 'xlsx', 'bulan' => 99, 'species' => 'x', 'provinsi' => "'; DROP TABLE users; --"])->assertOk();
        $this->assertDatabaseHas('users', ['email' => 'admin@x.id']);
    }

    public function test_guest_cannot_export(): void
    {
        $this->get(route('reports.export', ['laporan' => 'konflik', 'format' => 'geojson']))->assertRedirect(route('login'));
    }
}

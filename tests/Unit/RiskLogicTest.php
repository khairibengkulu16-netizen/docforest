<?php

namespace Tests\Unit;

use App\Models\RiskScore;
use App\Support\Shapefile;
use PHPUnit\Framework\TestCase;
use ZipArchive;

class RiskLogicTest extends TestCase
{
    public function test_zone_boundaries(): void
    {
        // pasangan [skor, zona] — bukan key array, karena key float dibulatkan PHP jadi integer
        $cases = [[0, 'Rendah'], [24.9, 'Rendah'], [25, 'Sedang'], [49.99, 'Sedang'], [50, 'Tinggi'], [74.9, 'Tinggi'], [75, 'Sangat Tinggi'], [100, 'Sangat Tinggi']];
        foreach ($cases as [$score, $zone]) {
            $this->assertSame($zone, RiskScore::zoneOf((float) $score), "skor $score");
        }
    }

    public function test_zone_handles_out_of_range_scores(): void
    {
        $this->assertSame('Rendah', RiskScore::zoneOf(-5));
        $this->assertSame('Sangat Tinggi', RiskScore::zoneOf(150));
    }

    public function test_badge_class_maps_unknown_zone_to_low(): void
    {
        $this->assertSame('badge-high', RiskScore::badgeClass('Sangat Tinggi'));
        $this->assertSame('badge-mid', RiskScore::badgeClass('Sedang'));
        $this->assertSame('badge-low', RiskScore::badgeClass(null));
        $this->assertSame('badge-low', RiskScore::badgeClass('Tidak dikenal'));
    }

    private function unzip(string $path): array
    {
        $zip = new ZipArchive;
        $zip->open($path);
        $files = [];
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $files[pathinfo($zip->getNameIndex($i), PATHINFO_EXTENSION)] = $zip->getFromIndex($i);
        }

        return $files;
    }

    public function test_shapefile_points_have_consistent_header_index_and_dbf(): void
    {
        $f = $this->unzip(Shapefile::zip('uji', [
            ['geometry' => ['type' => 'Point', 'coordinates' => [105.6, -5.1]], 'properties' => ['nama' => 'Labuhan Ratu', 'skor' => 79.4, 'n' => 3]],
            ['geometry' => ['type' => 'Point', 'coordinates' => [98.1, 3.7]], 'properties' => ['nama' => 'Langkat', 'skor' => 50.8, 'n' => 1]],
        ]));
        $this->assertEqualsCanonicalizing(['shp', 'shx', 'dbf', 'prj', 'cpg'], array_keys($f));
        $this->assertSame(strlen($f['shp']), unpack('N', substr($f['shp'], 24, 4))[1] * 2);
        $this->assertSame(1, unpack('V', substr($f['shp'], 32, 4))[1]);                       // tipe Point
        $this->assertSame([98.1, -5.1, 105.6, 3.7], array_values(unpack('e4', substr($f['shp'], 36, 32))));   // bbox
        $this->assertSame(100 + 2 * 8, strlen($f['shx']));
        $this->assertSame(2, unpack('V', substr($f['dbf'], 4, 4))[1]);                        // jumlah record
        $this->assertStringContainsString('Labuhan Ratu', $f['dbf']);
    }

    public function test_shapefile_polygon_rings_are_clockwise(): void
    {
        $ccw = [[0, 0], [1, 0], [1, 1], [0, 1], [0, 0]];   // berlawanan jarum jam (GeoJSON)
        $f = $this->unzip(Shapefile::zip('poly', [['geometry' => ['type' => 'Polygon', 'coordinates' => [$ccw]], 'properties' => ['id' => 1]]]));
        $rec = substr($f['shp'], 100 + 8);
        $this->assertSame(5, unpack('V', substr($rec, 0, 4))[1]);   // tipe Polygon
        $n = unpack('V', substr($rec, 40, 4))[1];
        $pts = array_chunk(array_values(unpack("e".($n * 2), substr($rec, 48))), 2);
        $area = 0;
        for ($i = 0; $i < $n - 1; $i++) {
            $area += $pts[$i][0] * $pts[$i + 1][1] - $pts[$i + 1][0] * $pts[$i][1];
        }
        $this->assertLessThan(0, $area, 'ring luar shapefile harus searah jarum jam');
    }

    public function test_shapefile_with_no_features_is_still_valid(): void
    {
        $f = $this->unzip(Shapefile::zip('kosong', []));
        $this->assertSame(100, strlen($f['shp']));
        $this->assertSame(0, unpack('V', substr($f['dbf'], 4, 4))[1]);
    }
}

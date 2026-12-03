<?php

namespace App\Support;

use ZipArchive;

/**
 * Penulis ESRI Shapefile minimal (Point / Polygon) -> .zip berisi .shp .shx .dbf .prj .cpg.
 * ponytail: hanya 2D, satu tipe geometri per file; cukup untuk ekspor titik konflik & zonasi.
 */
class Shapefile
{
    private const PRJ = 'GEOGCS["GCS_WGS_1984",DATUM["D_WGS_1984",SPHEROID["WGS_1984",6378137.0,298.257223563]],PRIMEM["Greenwich",0.0],UNIT["Degree",0.0174532925199433]]';

    /**
     * @param  array<int, array{geometry: array, properties: array}>  $features  GeoJSON-like
     * @return string path file zip sementara
     */
    public static function zip(string $name, array $features): string
    {
        $isPoint = ($features[0]['geometry']['type'] ?? 'Point') === 'Point';
        $records = [];
        $bbox = [INF, INF, -INF, -INF];
        foreach ($features as $f) {
            [$content, $b] = $isPoint ? self::point($f['geometry']) : self::polygon($f['geometry']);
            $records[] = $content;
            $bbox = [min($bbox[0], $b[0]), min($bbox[1], $b[1]), max($bbox[2], $b[2]), max($bbox[3], $b[3])];
        }
        if (! $records) {
            $bbox = [0, 0, 0, 0];
        }
        $type = $isPoint ? 1 : 5;

        $shp = '';
        $shx = '';
        $offset = 50; // dalam word 16-bit, setelah header 100 byte
        foreach ($records as $i => $c) {
            $words = strlen($c) / 2;
            $shp .= pack('NN', $i + 1, $words).$c;
            $shx .= pack('NN', $offset, $words);
            $offset += 4 + $words;
        }
        $shp = self::header(100 + strlen($shp), $type, $bbox).$shp;
        $shx = self::header(100 + strlen($shx), $type, $bbox).$shx;

        $tmp = tempnam(sys_get_temp_dir(), 'shp');
        $zip = new ZipArchive;
        $zip->open($tmp, ZipArchive::OVERWRITE);
        $zip->addFromString("$name.shp", $shp);
        $zip->addFromString("$name.shx", $shx);
        $zip->addFromString("$name.dbf", self::dbf(array_column($features, 'properties')));
        $zip->addFromString("$name.prj", self::PRJ);
        $zip->addFromString("$name.cpg", 'UTF-8');
        $zip->close();

        return $tmp;
    }

    private static function header(int $bytes, int $type, array $bbox): string
    {
        return pack('N', 9994).str_repeat("\0", 20).pack('N', $bytes / 2)
            .pack('VV', 1000, $type).pack('e4', ...$bbox).pack('e4', 0, 0, 0, 0);
    }

    private static function point(array $g): array
    {
        [$x, $y] = $g['coordinates'];

        return [pack('V', 1).pack('ee', $x, $y), [$x, $y, $x, $y]];
    }

    private static function polygon(array $g): array
    {
        $polys = $g['type'] === 'MultiPolygon' ? $g['coordinates'] : [$g['coordinates']];
        $parts = [];
        $points = [];
        foreach ($polys as $rings) {
            foreach ($rings as $k => $ring) {
                // shapefile: ring luar searah jarum jam (luas bertanda negatif), lubang berlawanan
                $area = 0;
                for ($i = 0, $n = count($ring); $i < $n - 1; $i++) {
                    $area += $ring[$i][0] * $ring[$i + 1][1] - $ring[$i + 1][0] * $ring[$i][1];
                }
                if (($k === 0) === ($area > 0)) {
                    $ring = array_reverse($ring);
                }
                $parts[] = count($points);
                array_push($points, ...$ring);
            }
        }
        $xs = array_column($points, 0);
        $ys = array_column($points, 1);
        $bbox = [min($xs), min($ys), max($xs), max($ys)];
        $c = pack('V', 5).pack('e4', ...$bbox).pack('VV', count($parts), count($points));
        foreach ($parts as $p) {
            $c .= pack('V', $p);
        }
        foreach ($points as $pt) {
            $c .= pack('ee', $pt[0], $pt[1]);
        }

        return [$c, $bbox];
    }

    private static function dbf(array $rows): string
    {
        $keys = array_keys($rows[0] ?? ['id' => 0]);
        $fields = [];
        $used = [];
        foreach ($keys as $k) {
            $name = substr(preg_replace('/[^A-Za-z0-9_]/', '_', $k), 0, 10);
            for ($n = 1; isset($used[strtoupper($name)]); $n++) {
                $name = substr($name, 0, 8).$n;
            }
            $used[strtoupper($name)] = true;
            $vals = array_filter(array_column($rows, $k), fn ($v) => $v !== null && $v !== '');
            $numeric = $vals && count(array_filter($vals, fn ($v) => is_int($v) || is_float($v) || (is_string($v) && is_numeric($v)))) === count($vals);
            $isInt = $numeric && count(array_filter($vals, fn ($v) => (string) (int) $v === (string) $v)) === count($vals);
            $fields[] = [$k, $name, $numeric ? 'N' : 'C', $numeric ? ($isInt ? 12 : 18) : 254, $numeric && ! $isInt ? 6 : 0];
        }
        $recLen = 1 + array_sum(array_column($fields, 3));
        $out = pack('CCCCVvv', 3, (int) date('y') + 100, (int) date('m'), (int) date('d'), count($rows), 32 + 32 * count($fields) + 1, $recLen).str_repeat("\0", 20);
        foreach ($fields as [, $name, $type, $len, $dec]) {
            $out .= str_pad($name, 11, "\0").$type.str_repeat("\0", 4).pack('CC', $len, $dec).str_repeat("\0", 14);
        }
        $out .= "\r";
        foreach ($rows as $row) {
            $out .= ' ';
            foreach ($fields as [$k, , $type, $len, $dec]) {
                $v = $row[$k] ?? '';
                $out .= $type === 'N'
                    ? str_pad($v === '' || $v === null ? '' : number_format((float) $v, $dec, '.', ''), $len, ' ', STR_PAD_LEFT)
                    : str_pad(mb_strcut((string) $v, 0, $len, 'UTF-8'), $len, ' ');
            }
        }

        return $out."\x1A";
    }
}

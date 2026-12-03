<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

abstract class SpatioTestCase extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected User $staff;

    protected User $staff2;

    /** Impor hasil model (ml/output) — hanya untuk test yang butuh peta risiko. */
    protected bool $withModel = false;

    protected function setUp(): void
    {
        parent::setUp();
        if ($this->withModel) {
            Artisan::call('spatio:import');
        }
        $this->admin = User::create(['name' => 'Admin', 'email' => 'admin@x.id', 'password' => 'rahasia123', 'role' => 'admin', 'approved' => true]);
        $this->staff = User::create(['name' => 'Linia', 'email' => 'linia@x.id', 'password' => 'rahasia123', 'role' => 'staff', 'approved' => true]);
        $this->staff2 = User::create(['name' => 'Rahmat', 'email' => 'rahmat@x.id', 'password' => 'rahasia123', 'role' => 'staff', 'approved' => true]);
    }

    /** Data konflik valid: Labuhan Ratu, Lampung Timur (dekat TN Way Kambas). */
    protected function incidentData(array $override = []): array
    {
        return $override + ['tanggal' => '2025-05-01', 'species' => 'gajah', 'lokasi' => 'Labuhan Ratu', 'provinsi' => 'Lampung',
            'lat' => -5.1749, 'lng' => 105.6687, 'jenis_konflik' => 'Perkebunan', 'keterangan' => 'Gajah masuk kebun sawit warga.'];
    }
}

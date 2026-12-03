<?php

namespace Tests\Feature;

use App\Support\TrainStatus;
use Illuminate\Support\Facades\Process;

class SearchAndRiskPagesTest extends SpatioTestCase
{
    protected bool $withModel = true;

    // ---------- pencarian: positif ----------
    public function test_search_groups_results_and_links_to_the_map(): void
    {
        $res = collect($this->actingAs($this->staff)->getJson(route('search.suggest', ['q' => 'langkat']))->assertOk()->json());
        $this->assertSame('Langkat', $res->firstWhere('group', 'Kabupaten/Kota')['title']);
        $this->assertNotNull($res->firstWhere('group', 'Lokasi Kejadian'));
        $this->assertContains('Satwa', collect($this->actingAs($this->staff)->getJson(route('search.suggest', ['q' => 'GAJAH']))->json())->pluck('group'));
    }

    // ---------- pencarian: negatif ----------
    public function test_search_rejects_short_empty_and_unmatched_queries(): void
    {
        foreach (['', 'a', '   ', ' b '] as $q) {
            $this->actingAs($this->staff)->getJson(route('search.suggest', ['q' => $q]))->assertExactJson([]);
        }
        $this->actingAs($this->staff)->getJson(route('search.suggest', ['q' => 'zzzqqqxx']))->assertExactJson([]);
    }

    public function test_search_wildcards_and_html_are_treated_as_plain_text(): void
    {
        $this->actingAs($this->staff)->getJson(route('search.suggest', ['q' => '%%']))->assertExactJson([]);   // tidak boleh mencocokkan semua
        $this->actingAs($this->staff)->getJson(route('search.suggest', ['q' => '__']))->assertExactJson([]);
        $this->actingAs($this->staff)->get(route('incidents.index', ['q' => '"><script>alert(1)</script>']))->assertOk()
            ->assertDontSee('<script>alert(1)</script>', false);
    }

    // ---------- halaman risiko: parameter tidak valid jatuh ke default ----------
    public function test_invalid_filter_params_fall_back_to_defaults(): void
    {
        $bad = ['bulan' => 13, 'species' => 'dinosaurus', 'provinsi' => 'Narnia', 'tahun' => 'abc', 'dari_bulan' => -4, 'sampai_bulan' => 99];
        foreach (['home', 'risk.map', 'risk.analytics', 'risk.prediction'] as $r) {
            $this->actingAs($this->staff)->get(route($r, $bad))->assertOk()->assertSee('Semua Satwa');
        }
        $this->actingAs($this->staff)->get(route('risk.map', ['kab' => 'Kabupaten Fiktif', 'fokus' => 'bukan,koordinat']))->assertOk();
        $this->actingAs($this->staff)->get(route('risk.reports', 'tab-tidak-ada'))->assertNotFound();
    }

    public function test_filters_change_the_numbers(): void
    {
        $all = $this->actingAs($this->staff)->get(route('home'))->viewData('now');
        $lampung = $this->actingAs($this->staff)->get(route('home', ['provinsi' => 'Lampung']))->viewData('now');
        $this->assertGreaterThan($lampung['grid']->count(), $all['grid']->count());
        $this->assertTrue($lampung['grid']->every(fn ($c) => $c->provinsi === 'Lampung'));
    }

    // ---------- latih ulang model (latar belakang) ----------
    private function useTempStatusFile(): string
    {
        $file = tempnam(sys_get_temp_dir(), 'train');
        unlink($file);
        config(['app.spatio_train_status' => $file]);

        return $file;
    }

    public function test_admin_starts_background_training_and_can_poll_status(): void
    {
        $this->useTempStatusFile();
        Process::fake();
        $this->actingAs($this->admin)->from(route('risk.prediction'))->post(route('risk.prediction.run'))
            ->assertRedirect(route('risk.prediction'))->assertSessionHas('status');
        Process::assertRan(fn ($p) => str_contains(implode(' ', (array) $p->command), 'artisan spatio:train') && str_contains(implode(' ', (array) $p->command), 'nohup')
            && ($p->environment['DB_CONNECTION'] ?? null) === config('database.default'));   // koneksi DB ikut diwariskan
        $this->actingAs($this->admin)->getJson(route('risk.prediction.status'))->assertOk()->assertJson(['state' => 'running']);
    }

    public function test_second_training_is_refused_while_one_is_running(): void
    {
        $this->useTempStatusFile();
        TrainStatus::set(['state' => 'running', 'started' => now()->subSeconds(20)->toIso8601String()]);
        Process::fake();
        $this->actingAs($this->admin)->post(route('risk.prediction.run'))->assertSessionHas('error');
        Process::assertNothingRan();
    }

    public function test_stale_running_status_does_not_block_forever(): void
    {
        $this->useTempStatusFile();
        TrainStatus::set(['state' => 'running', 'started' => now()->subHour()->toIso8601String()]);   // proses mati tanpa lapor
        Process::fake();
        $this->actingAs($this->admin)->post(route('risk.prediction.run'))->assertSessionHas('status');
        Process::assertRanTimes(fn ($p) => true, 1);
    }

    public function test_failed_training_is_shown_on_the_page(): void
    {
        $this->useTempStatusFile();
        TrainStatus::set(['state' => 'failed', 'started' => now()->subMinute()->toIso8601String(), 'finished' => now()->toIso8601String(), 'message' => 'ModuleNotFoundError: xgboost']);
        $this->actingAs($this->admin)->getJson(route('risk.prediction.status'))->assertJson(['state' => 'failed', 'message' => 'ModuleNotFoundError: xgboost']);
        $this->actingAs($this->admin)->get(route('risk.prediction'))->assertOk()->assertSee('ModuleNotFoundError: xgboost');
    }

    public function test_staff_cannot_train_or_read_training_status(): void
    {
        $this->useTempStatusFile();
        Process::fake();
        $this->actingAs($this->staff)->post(route('risk.prediction.run'))->assertForbidden();
        $this->actingAs($this->staff)->getJson(route('risk.prediction.status'))->assertForbidden();
        Process::assertNothingRan();
        $this->actingAs($this->staff)->get(route('risk.prediction'))->assertOk()->assertSee('Hanya admin');
    }

    public function test_prediction_numbers_match_the_database(): void
    {
        $v = $this->actingAs($this->staff)->get(route('risk.prediction', ['bulan' => 12]))->assertOk()->viewData('ranking');
        $sql = \DB::table('risk_scores as s')->join('risk_cells as c', 'c.cell_id', '=', 's.cell_id')->where('species', 'semua')->where('month', 12)
            ->groupBy('c.kabupaten')->selectRaw('c.kabupaten, MAX(risk_score) as maks')->orderByDesc('maks')->limit(10)->pluck('maks', 'kabupaten');
        $this->assertSame($sql->keys()->all(), $v->pluck('kabupaten')->all());
        $this->assertEqualsWithDelta($sql->first(), $v->first()->maks, 1e-9);
        $this->assertTrue($v->pluck('maks')->sortDesc()->values()->all() === $v->pluck('maks')->values()->all(), 'urut menurun');
    }
}

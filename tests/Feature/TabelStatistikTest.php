<?php

namespace Tests\Feature;

use App\Services\SampleDataService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TabelStatistikTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        app(SampleDataService::class)->seedSampleData();
    }

    public function test_semua_8_tabel_statistik_dapat_diakses(): void
    {
        for ($i = 1; $i <= 8; $i++) {
            $response = $this->get("/tabel-statistik?tabel={$i}&tahun=2024");
            $response->assertStatus(200);
            $response->assertSee("Tabel {$i}.");
        }
    }

    public function test_tabel_lapangan_usaha_2024_menampilkan_peringatan_validasi(): void
    {
        $response = $this->get('/tabel-statistik?tabel=8&tahun=2024');
        $response->assertStatus(200);
        $response->assertSee('Peringatan Temuan Validasi');
    }
}

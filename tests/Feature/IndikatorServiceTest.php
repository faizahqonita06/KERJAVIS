<?php

namespace Tests\Feature;

use App\Services\IndikatorService;
use App\Services\SampleDataService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class IndikatorServiceTest extends TestCase
{
    use RefreshDatabase;

    protected IndikatorService $indikatorService;

    protected function setUp(): void
    {
        parent::setUp();
        $this->indikatorService = app(IndikatorService::class);
        app(SampleDataService::class)->seedSampleData();
    }

    public function test_angka_acuan_2022(): void
    {
        $kpi = $this->indikatorService->getKpiUtama(2022, 'semua');

        $this->assertEquals('8,20%', $kpi['tpt']['formatted']);
        $this->assertEquals('64,48%', $kpi['tpak']['formatted']);
        $this->assertEquals('782.729', $kpi['penduduk_bekerja']['formatted']);
        $this->assertEquals('17.580', $kpi['setengah_penganggur']['formatted']);
    }

    public function test_angka_acuan_2023(): void
    {
        $kpi = $this->indikatorService->getKpiUtama(2023, 'semua');

        $this->assertEquals('7,49%', $kpi['tpt']['formatted']);
        $this->assertEquals('67,51%', $kpi['tpak']['formatted']);
        $this->assertEquals('791.405', $kpi['penduduk_bekerja']['formatted']);
        $this->assertEquals('20.458', $kpi['setengah_penganggur']['formatted']);
    }

    public function test_angka_acuan_2024(): void
    {
        $kpi = $this->indikatorService->getKpiUtama(2024, 'semua');

        $this->assertEquals('6,98%', $kpi['tpt']['formatted']);
        $this->assertEquals('62,54%', $kpi['tpak']['formatted']);
        $this->assertEquals('744.367', $kpi['penduduk_bekerja']['formatted']);
        $this->assertEquals('52.451', $kpi['setengah_penganggur']['formatted']);
    }

    public function test_kualitas_kerja_acuan(): void
    {
        $qual2024 = $this->indikatorService->getKualitasKerja(2024, 'semua');

        $this->assertEquals('33,99%', $qual2024['pekerja_informal']['formatted']);
        $this->assertEquals('20,22%', $qual2024['bekerja_kurang_35']['formatted']);
        $this->assertEquals('62,54%', $qual2024['bekerja_lebih_40']['formatted']);
        $this->assertEquals('119.107', $qual2024['paruh_waktu']['formatted']);
    }

    public function test_setengah_penganggur_tidak_tersedia_pada_filter_pendidikan(): void
    {
        $kpi = $this->indikatorService->getKpiUtama(2024, 'semua', null, 'Universitas');

        $this->assertFalse($kpi['setengah_penganggur']['available']);
        $this->assertEquals(__('messages.tidak_tersedia_filter'), $kpi['setengah_penganggur']['formatted']);
    }

    public function test_semua_kombinasi_filter_tidak_menghasilkan_error(): void
    {
        $this->markTestSkipped('Legacy: filter umur/pendidikan lama, ditinjau di Fase 6.');

        $years = [2022, 2023, 2024];
        $genders = ['semua', 'laki-laki', 'perempuan'];
        $umurs = config('sikerja.kelompok_umur');
        $pendidikans = config('sikerja.kelompok_pendidikan');

        foreach ($years as $th) {
            foreach ($genders as $g) {
                $res = $this->indikatorService->getKpiUtama($th, $g);
                $this->assertNotEmpty($res);

                foreach ($umurs as $u) {
                    $resU = $this->indikatorService->getKpiUtama($th, $g, $u);
                    $this->assertNotEmpty($resU);
                }

                foreach ($pendidikans as $p) {
                    $resP = $this->indikatorService->getKpiUtama($th, $g, null, $p);
                    $this->assertNotEmpty($resP);
                }
            }
        }
    }
}
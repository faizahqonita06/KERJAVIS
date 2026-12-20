<?php

namespace Tests\Unit;

use App\Services\RingkasanService;
use PHPUnit\Framework\TestCase;

class RingkasanServiceTest extends TestCase
{
    protected RingkasanService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new RingkasanService;
    }

    public function test_hitung_tpak_normal_dan_pembagi_nol(): void
    {
        // 782.035 / 1.227.000 * 100 = 63.7355338...
        $this->assertEqualsWithDelta(63.7355, $this->service->hitungTpak(782035, 1227000), 0.0001);

        // Pembagi nol atau negatif atau null -> harus null, bukan 0
        $this->assertNull($this->service->hitungTpak(100, 0));
        $this->assertNull($this->service->hitungTpak(0, 0));
        $this->assertNull($this->service->hitungTpak(null, 1000));
        $this->assertNull($this->service->hitungTpak(1000, null));
    }

    public function test_hitung_tpt_normal_dan_pembagi_nol(): void
    {
        // (782.035 - 735.042) / 782.035 * 100 = 6.009066...
        $this->assertEqualsWithDelta(6.0091, $this->service->hitungTpt(782035, 735042), 0.0001);

        // Pembagi nol atau null -> harus null
        $this->assertNull($this->service->hitungTpt(0, 0));
        $this->assertNull($this->service->hitungTpt(0, 100));
        $this->assertNull($this->service->hitungTpt(null, 500));
        $this->assertNull($this->service->hitungTpt(500, null));
    }

    public function test_hitung_tkk_normal_dan_pembagi_nol(): void
    {
        // 735.042 / 782.035 * 100 = 93.990933...
        $this->assertEqualsWithDelta(93.9909, $this->service->hitungTkk(782035, 735042), 0.0001);

        // Pembagi nol -> null
        $this->assertNull($this->service->hitungTkk(0, 0));
        $this->assertNull($this->service->hitungTkk(null, 100));
    }

    public function test_hitung_kualitas_kerja_terhadap_bekerja_dan_pembagi_nol(): void
    {
        // Setengah penganggur: 28.534 / 735.042 * 100 = 3.88195...
        $this->assertEqualsWithDelta(3.8820, $this->service->hitungPersenTerhadapBekerja(28534, 735042), 0.0001);
        // Paruh waktu: 135.528 / 735.042 * 100 = 18.43813...
        $this->assertEqualsWithDelta(18.4381, $this->service->hitungPersenTerhadapBekerja(135528, 735042), 0.0001);
        // Informal: 348.691 / 735.042 * 100 = 47.43824...
        $this->assertEqualsWithDelta(47.4382, $this->service->hitungPersenTerhadapBekerja(348691, 735042), 0.0001);

        // Pembilang nol dengan penyebut > 0 -> 0.0 (valid!)
        $this->assertSame(0.0, $this->service->hitungPersenTerhadapBekerja(0, 735042));

        // Penyebut nol -> null
        $this->assertNull($this->service->hitungPersenTerhadapBekerja(100, 0));
        $this->assertNull($this->service->hitungPersenTerhadapBekerja(0, 0));
        $this->assertNull($this->service->hitungPersenTerhadapBekerja(null, 500));
    }

    public function test_hitung_struktur_persen_dan_total_nol(): void
    {
        $hasil = $this->service->hitungStrukturPersen([
            'Pertanian' => 29402,
            'Industri' => 147008,
            'Jasa' => 558632,
        ]);

        $this->assertEqualsWithDelta(4.0, $hasil['Pertanian'], 0.01);
        $this->assertEqualsWithDelta(20.0, $hasil['Industri'], 0.01);
        $this->assertEqualsWithDelta(76.0, $hasil['Jasa'], 0.01);

        // Semua nol -> setiap kategori harus null (bukan 0 dan bukan DivisionByZeroError)
        $hasilNol = $this->service->hitungStrukturPersen([
            'Pertanian' => 0,
            'Industri' => 0,
            'Jasa' => 0,
        ]);
        $this->assertNull($hasilNol['Pertanian']);
        $this->assertNull($hasilNol['Industri']);
        $this->assertNull($hasilNol['Jasa']);
    }

    public function test_hitung_selisih_poin_dan_persen_perubahan(): void
    {
        $this->assertEqualsWithDelta(-0.97, $this->service->hitungSelisihPoin(6.01, 6.98), 0.0001);
        $this->assertNull($this->service->hitungSelisihPoin(6.01, null));
        $this->assertNull($this->service->hitungSelisihPoin(null, 6.98));

        // Persen perubahan: (800 - 1000) / 1000 * 100 = -20%
        $this->assertEqualsWithDelta(-20.0, $this->service->hitungPersenPerubahan(800, 1000), 0.0001);
        // Pembanding nol -> null
        $this->assertNull($this->service->hitungPersenPerubahan(800, 0));
        $this->assertNull($this->service->hitungPersenPerubahan(null, 1000));
    }
}

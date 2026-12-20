<?php

namespace Tests\Feature;

use App\Models\DataKetenagakerjaan;
use App\Models\ImporTahun;
use App\Services\RingkasanService;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RingkasanServicePayloadTest extends TestCase
{
    use RefreshDatabase;

    public function test_payload_ketika_database_kosong(): void
    {
        $service = app(RingkasanService::class);
        $payload = $service->buildDashboardPayload();

        $this->assertSame([], $payload['years']);
        $this->assertFalse($payload['has_sample_data']);
        $this->assertSame([], $payload['meta']);
        $this->assertSame([], $payload['by_year']);
        $this->assertCount(11, $payload['categories']['umur']);
        $this->assertCount(6, $payload['categories']['pendidikan']);
    }

    public function test_unique_constraint_mencegah_duplikasi_data_tahun_sama(): void
    {
        $impor = ImporTahun::create([
            'tahun' => 2025,
            'nama_file' => 'contoh.xlsx',
            'sumber' => 'BPS',
            'is_sample' => true,
            'diunggah_pada' => now(),
        ]);

        DataKetenagakerjaan::create([
            'impor_tahun_id' => $impor->id,
            'tahun' => 2025,
            'kelompok_data' => 'utama',
            'kategori' => 'total',
            'jenis_kelamin' => 'laki_laki',
            'metrik' => 'angkatan_kerja',
            'nilai' => 1000,
        ]);

        $this->expectException(QueryException::class);

        DataKetenagakerjaan::create([
            'impor_tahun_id' => $impor->id,
            'tahun' => 2025,
            'kelompok_data' => 'utama',
            'kategori' => 'total',
            'jenis_kelamin' => 'laki_laki',
            'metrik' => 'angkatan_kerja',
            'nilai' => 2000,
        ]);
    }

    public function test_build_dashboard_payload_menghitung_persentase_dengan_benar_dan_jaga_pembagi_nol(): void
    {
        $impor = ImporTahun::create([
            'tahun' => 2025,
            'nama_file' => 'Contoh_Ketenagakerjaan_2025_DATA_CONTOH.xlsx',
            'sumber' => 'Contoh uji tampilan',
            'catatan_definisi' => 'Catatan uji metode 2025',
            'is_sample' => true,
            'diunggah_pada' => now(),
        ]);

        $entries = [
            // Utama L & P
            ['utama', 'total', 'laki_laki', 'usia_kerja', 600000],
            ['utama', 'total', 'perempuan', 'usia_kerja', 627000],
            ['utama', 'total', 'laki_laki', 'angkatan_kerja', 480054],
            ['utama', 'total', 'perempuan', 'angkatan_kerja', 301981],
            ['utama', 'total', 'laki_laki', 'penduduk_bekerja', 454240],
            ['utama', 'total', 'perempuan', 'penduduk_bekerja', 280802],
            ['utama', 'total', 'laki_laki', 'setengah_penganggur', 15898],
            ['utama', 'total', 'perempuan', 'setengah_penganggur', 12636],
            ['utama', 'total', 'laki_laki', 'paruh_waktu', 68136],
            ['utama', 'total', 'perempuan', 'paruh_waktu', 67392],
            ['utama', 'total', 'laki_laki', 'pekerja_informal', 199866],
            ['utama', 'total', 'perempuan', 'pekerja_informal', 148825],

            // Contoh satu kelompok umur dengan pembagi nol untuk perempuan
            ['umur', '65+', 'laki_laki', 'usia_kerja', 36000],
            ['umur', '65+', 'laki_laki', 'angkatan_kerja', 11556],
            ['umur', '65+', 'laki_laki', 'penduduk_bekerja', 11325],
            ['umur', '65+', 'perempuan', 'usia_kerja', 0],
            ['umur', '65+', 'perempuan', 'angkatan_kerja', 0],
            ['umur', '65+', 'perempuan', 'penduduk_bekerja', 0],

            // Pendidikan
            ['pendidikan', 'SMA', 'total', 'angkatan_kerja', 195509],
            ['pendidikan', 'SMA', 'total', 'penduduk_bekerja', 181157],

            // Struktur Lapangan usaha
            ['lapangan_usaha', 'Pertanian', 'total', 'jumlah', 29402],
            ['lapangan_usaha', 'Industri', 'total', 'jumlah', 147008],
            ['lapangan_usaha', 'Jasa', 'total', 'jumlah', 558632],
        ];

        foreach ($entries as [$kelompok, $kategori, $jk, $metrik, $nilai]) {
            DataKetenagakerjaan::create([
                'impor_tahun_id' => $impor->id,
                'tahun' => 2025,
                'kelompok_data' => $kelompok,
                'kategori' => $kategori,
                'jenis_kelamin' => $jk,
                'metrik' => $metrik,
                'nilai' => $nilai,
            ]);
        }

        $payload = app(RingkasanService::class)->buildDashboardPayload();

        $this->assertSame([2025], $payload['years']);
        $this->assertTrue($payload['has_sample_data']);
        $this->assertSame('Catatan uji metode 2025', $payload['meta'][2025]['catatan_definisi']);

        $utamaSemua = $payload['by_year'][2025]['utama']['semua'];
        $this->assertSame(1227000, $utamaSemua['usia_kerja']);
        $this->assertSame(782035, $utamaSemua['angkatan_kerja']);
        $this->assertSame(735042, $utamaSemua['penduduk_bekerja']);
        $this->assertSame(63.74, $utamaSemua['tpak']);
        $this->assertSame(6.01, $utamaSemua['tpt']);
        $this->assertSame(93.99, $utamaSemua['tkk']);
        $this->assertSame(3.88, $utamaSemua['pct_setengah_penganggur']);
        $this->assertSame(18.44, $utamaSemua['pct_paruh_waktu']);
        $this->assertSame(47.44, $utamaSemua['pct_informal']);

        // Cek umur 65+ perempuan pembagi nol -> null
        $umur65P = collect($payload['by_year'][2025]['umur']['perempuan'])->firstWhere('kategori', '65+');
        $this->assertNull($umur65P['tpak']);
        $this->assertNull($umur65P['tkk']);
        $this->assertNull($umur65P['tpt']);

        // Cek pendidikan SMA
        $pendSma = collect($payload['by_year'][2025]['pendidikan'])->firstWhere('kategori', 'SMA');
        $this->assertSame(7.34, $pendSma['tpt']);

        // Cek struktur tidak menyertakan angka orang, hanya kategori & persen
        $lap = $payload['by_year'][2025]['struktur']['lapangan_usaha'];
        $this->assertSame(['kategori' => 'Pertanian', 'persen' => 4.0], $lap[0]);
        $this->assertArrayNotHasKey('nilai', $lap[0]);
        $this->assertArrayNotHasKey('jumlah', $lap[0]);
    }
}

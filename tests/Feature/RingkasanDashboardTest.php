<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class RingkasanDashboardTest extends TestCase
{
    use RefreshDatabase;

    protected array $tempFiles = [];

    protected function tearDown(): void
    {
        foreach ($this->tempFiles as $file) {
            if (is_file($file)) {
                @unlink($file);
            }
        }
        parent::tearDown();
    }

    private function importSampleYear(User $pegawai, int $tahun, string $sumber, bool $isSample, ?string $catatan = null): void
    {
        $source = base_path('docs/template/Contoh_Ketenagakerjaan_2025_DATA_CONTOH.xlsx');
        $ss = IOFactory::load($source);
        $info = $ss->getSheetByName('Info');
        $info->setCellValue('B4', $tahun);
        $info->setCellValueExplicit('B5', $sumber, DataType::TYPE_INLINE);
        $info->setCellValueExplicit('B6', $catatan ?? '', DataType::TYPE_INLINE);
        $info->setCellValueExplicit('B7', $isSample ? 'Ya' : 'Tidak', DataType::TYPE_INLINE);

        $tmp = sys_get_temp_dir().DIRECTORY_SEPARATOR."sikerja_{$tahun}_".uniqid().'.xlsx';
        (new Xlsx($ss))->save($tmp);
        $this->tempFiles[] = $tmp;

        $this->actingAs($pegawai)->post('/impor-data/upload', [
            'berkas' => new UploadedFile(
                $tmp,
                "data_{$tahun}.xlsx",
                'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                null,
                true
            ),
        ])->assertRedirect('/impor-data');

        auth()->logout();
    }

    private function makePegawai(): User
    {
        return User::create([
            'name' => 'Pegawai BPS',
            'username' => 'pegawai_ringkasan',
            'email' => 'pegawai@sikerja.palembang.go.id',
            'password' => Hash::make('pegawai123'),
            'peran' => 'pegawai',
            'status_aktif' => true,
        ]);
    }

    public function test_ringkasan_menangani_database_kosong_tanpa_error(): void
    {
        $response = $this->get('/ringkasan');

        $response->assertStatus(200);
        $response->assertSee('Belum ada data, silakan impor');
        $response->assertDontSee('Data contoh:');

        $payload = $response->viewData('ringkasanData');
        $this->assertSame([], $payload['years']);
        $this->assertFalse($payload['has_sample_data']);
    }

    public function test_ringkasan_satu_tahun_dan_banner_data_contoh(): void
    {
        $pegawai = $this->makePegawai();
        $this->importSampleYear($pegawai, 2025, 'Contoh uji tampilan', true, 'Perubahan metode uji');

        $response = $this->get('/ringkasan');

        $response->assertStatus(200);
        $response->assertSee('Data contoh:');

        $payload = $response->viewData('ringkasanData');
        $initial = $response->viewData('initialState');

        $this->assertSame([2025], $payload['years']);
        $this->assertTrue($payload['has_sample_data']);
        $this->assertSame(2025, $initial['tahunUtama']);
        $this->assertSame('', $initial['tahunPembanding']);
        $this->assertSame(2025, $initial['trenDari']);
        $this->assertSame(2025, $initial['trenSampai']);
    }

    public function test_ringkasan_banyak_tahun_dan_aman_xss(): void
    {
        $pegawai = $this->makePegawai();
        $xssCatatan = '</script><script>alert("xss")</script>';

        foreach ([2020, 2021, 2022, 2023, 2024, 2025] as $th) {
            $this->importSampleYear(
                $pegawai,
                $th,
                "BPS {$th}",
                false,
                $th === 2025 ? $xssCatatan : null
            );
        }

        $response = $this->get('/ringkasan?tahun=2024&banding=2022&jk=perempuan&tren=tpak&dari=2021&sampai=2025&umur_ind=tpt&tab=kualitas_kerja');
        $response->assertStatus(200);
        $response->assertDontSee('Data contoh:');
        // Pastikan tag </script> mentah tidak muncul di HTML output
        $response->assertDontSee('</script><script>alert("xss")</script>', false);

        $payload = $response->viewData('ringkasanData');
        $initial = $response->viewData('initialState');

        $this->assertSame([2020, 2021, 2022, 2023, 2024, 2025], $payload['years']);
        $this->assertSame(2024, $initial['tahunUtama']);
        $this->assertSame('2022', $initial['tahunPembanding']);
        $this->assertSame('perempuan', $initial['jenisKelamin']);
        $this->assertSame('tpak', $initial['indikatorTren']);
        $this->assertSame(2021, $initial['trenDari']);
        $this->assertSame(2025, $initial['trenSampai']);
        $this->assertSame('tpt', $initial['indikatorUmur']);
        $this->assertSame('kualitas_kerja', $initial['tabStruktur']);

        // Tanpa query string: default tahun terbaru (2025), pembanding tahun sebelumnya (2024), tren 5 tahun terakhir (2021..2025)
        $resDefault = $this->get('/ringkasan');
        $defaultInit = $resDefault->viewData('initialState');
        $this->assertSame(2025, $defaultInit['tahunUtama']);
        $this->assertSame('2024', $defaultInit['tahunPembanding']);
        $this->assertSame(2021, $defaultInit['trenDari']);
        $this->assertSame(2025, $defaultInit['trenSampai']);
    }
}

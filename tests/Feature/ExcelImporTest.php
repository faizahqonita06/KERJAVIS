<?php

namespace Tests\Feature;

use App\Models\DataKetenagakerjaan;
use App\Models\ImporTahun;
use App\Models\User;
use App\Services\RingkasanService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class ExcelImporTest extends TestCase
{
    use RefreshDatabase;

    protected User $pegawai;

    protected array $tempFiles = [];

    protected function setUp(): void
    {
        parent::setUp();

        $this->pegawai = User::create([
            'name' => 'Pegawai BPS',
            'username' => 'pegawai_uji',
            'email' => 'pegawai@sikerja.palembang.go.id',
            'password' => Hash::make('pegawai123'),
            'peran' => 'pegawai',
            'status_aktif' => true,
        ]);
    }

    protected function tearDown(): void
    {
        foreach ($this->tempFiles as $file) {
            if (is_file($file)) {
                @unlink($file);
            }
        }
        parent::tearDown();
    }

    private function createModifiedExampleFile(callable $mutator): string
    {
        $source = base_path('docs/template/Contoh_Ketenagakerjaan_2025_DATA_CONTOH.xlsx');
        $spreadsheet = IOFactory::load($source);
        $mutator($spreadsheet);

        $tempPath = sys_get_temp_dir().DIRECTORY_SEPARATOR.'sikerja_test_'.uniqid().'.xlsx';
        $writer = new Xlsx($spreadsheet);
        $writer->save($tempPath);
        $this->tempFiles[] = $tempPath;

        return $tempPath;
    }

    private function makeUploadedFile(string $path, string $originalName): UploadedFile
    {
        return new UploadedFile(
            $path,
            $originalName,
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            null,
            true
        );
    }

    public function test_tamu_tidak_dapat_mengakses_halaman_impor_dan_template(): void
    {
        $this->get('/impor-data')->assertRedirect('/login');
        $this->get('/impor-data/template')->assertRedirect('/login');
    }

    public function test_pegawai_dapat_mengunduh_template_kosong(): void
    {
        $this->actingAs($this->pegawai);

        $response = $this->get('/impor-data/template');
        $response->assertStatus(200);
        $response->assertHeader('content-disposition', 'attachment; filename=Template_Ketenagakerjaan_KOSONG.xlsx');
    }

    public function test_template_kosong_ditolak_dan_tidak_menyimpan_sebagian(): void
    {
        $this->actingAs($this->pegawai);

        $path = base_path('docs/template/Template_Ketenagakerjaan_KOSONG.xlsx');
        $uploaded = $this->makeUploadedFile($path, 'Template_Ketenagakerjaan_KOSONG.xlsx');

        $response = $this->post('/impor-data/upload', ['berkas' => $uploaded]);

        $response->assertSessionHasErrors('import');
        $this->assertSame(0, ImporTahun::count());
        $this->assertSame(0, DataKetenagakerjaan::count());
    }

    public function test_file_contoh_2025_lolos_validasi_dan_tersimpan_utuh(): void
    {
        $this->actingAs($this->pegawai);

        $path = base_path('docs/template/Contoh_Ketenagakerjaan_2025_DATA_CONTOH.xlsx');
        $uploaded = $this->makeUploadedFile($path, 'Contoh_Ketenagakerjaan_2025_DATA_CONTOH.xlsx');

        $response = $this->post('/impor-data/upload', ['berkas' => $uploaded]);

        $response->assertRedirect('/impor-data');
        $response->assertSessionHas('success');

        $impor = ImporTahun::where('tahun', 2025)->first();
        $this->assertNotNull($impor);
        $this->assertSame('Contoh uji tampilan', $impor->sumber);
        $this->assertTrue($impor->is_sample);
        $this->assertSame($this->pegawai->id, $impor->diunggah_oleh);

        // 12 utama + 66 umur + 12 pendidikan + 12 pekerjaan = 102 baris
        $this->assertSame(102, DataKetenagakerjaan::where('tahun', 2025)->count());

        $payload = app(RingkasanService::class)->buildDashboardPayload();
        $this->assertSame([2025], $payload['years']);
        $this->assertTrue($payload['has_sample_data']);
        $this->assertSame(63.74, $payload['by_year'][2025]['utama']['semua']['tpak']);
        $this->assertSame(6.01, $payload['by_year'][2025]['utama']['semua']['tpt']);
        $this->assertSame(93.99, $payload['by_year'][2025]['utama']['semua']['tkk']);
    }

    public function test_impor_tahun_sudah_ada_meminta_konfirmasi_eksplisit_sebelum_menimpa(): void
    {
        $this->actingAs($this->pegawai);

        // 1. Impor awal tahun 2025
        $awalPath = base_path('docs/template/Contoh_Ketenagakerjaan_2025_DATA_CONTOH.xlsx');
        $this->post('/impor-data/upload', [
            'berkas' => $this->makeUploadedFile($awalPath, 'Contoh_2025.xlsx'),
        ])->assertRedirect('/impor-data');

        // 2. Unggah file baru untuk tahun 2025 yang sama
        $baruPath = $this->createModifiedExampleFile(function ($ss) {
            $info = $ss->getSheetByName('Info');
            $info->setCellValueExplicit('B5', 'Publikasi Resmi BPS 2025', DataType::TYPE_INLINE);
            $info->setCellValueExplicit('B6', 'Penyesuaian definisi sektor jasa', DataType::TYPE_INLINE);
            $info->setCellValueExplicit('B7', 'Tidak', DataType::TYPE_INLINE);
        });

        $resUpload = $this->post('/impor-data/upload', [
            'berkas' => $this->makeUploadedFile($baruPath, 'Resmi_2025.xlsx'),
        ]);

        // Harus diarahkan ke halaman konfirmasi, belum menimpa DB
        $resUpload->assertRedirect(route('impor.konfirmasi.show'));
        $this->assertSame('Contoh uji tampilan', ImporTahun::where('tahun', 2025)->value('sumber'));

        $resConfirmPage = $this->get(route('impor.konfirmasi.show'));
        $resConfirmPage->assertStatus(200);
        $resConfirmPage->assertSee('Konfirmasi Penimpaan Data Tahun 2025');

        $token = session('impor_pending.token');
        $this->assertNotEmpty($token);

        // 3. Konfirmasi eksplisit
        $resConfirm = $this->post(route('impor.konfirmasi'), ['token' => $token]);
        $resConfirm->assertRedirect('/impor-data');
        $resConfirm->assertSessionHas('success');

        $updated = ImporTahun::where('tahun', 2025)->first();
        $this->assertSame('Publikasi Resmi BPS 2025', $updated->sumber);
        $this->assertSame('Penyesuaian definisi sektor jasa', $updated->catatan_definisi);
        $this->assertFalse($updated->is_sample);
        $this->assertSame(1, ImporTahun::where('tahun', 2025)->count());
        $this->assertSame(102, DataKetenagakerjaan::where('tahun', 2025)->count());
    }

    public function test_varian_rusak_kategori_salah_ditolak_sepenuhnya(): void
    {
        $this->actingAs($this->pegawai);

        $badPath = $this->createModifiedExampleFile(function ($ss) {
            $sheet = $ss->getSheetByName('Pendidikan');
            $sheet->setCellValueExplicit('A8', 'SMK Tidak Terdaftar', DataType::TYPE_INLINE);
        });

        $response = $this->post('/impor-data/upload', [
            'berkas' => $this->makeUploadedFile($badPath, 'rusak_kategori.xlsx'),
        ]);

        $response->assertSessionHasErrors('import');
        $errors = session('errors')->get('import');
        $this->assertStringContainsString('Sheet Pendidikan', implode(' ', $errors));
        $this->assertSame(0, ImporTahun::count());
        $this->assertSame(0, DataKetenagakerjaan::count());
    }

    public function test_varian_rusak_angka_negatif_ditolak_sepenuhnya(): void
    {
        $this->actingAs($this->pegawai);

        $badPath = $this->createModifiedExampleFile(function ($ss) {
            $sheet = $ss->getSheetByName('Utama');
            $sheet->setCellValue('B9', -5);
        });

        $response = $this->post('/impor-data/upload', [
            'berkas' => $this->makeUploadedFile($badPath, 'rusak_negatif.xlsx'),
        ]);

        $response->assertSessionHasErrors('import');
        $errors = session('errors')->get('import');
        $this->assertStringContainsString('Sheet Utama', implode(' ', $errors));
        $this->assertSame(0, ImporTahun::count());
    }

    public function test_varian_rusak_total_tidak_cocok_ditolak_sepenuhnya(): void
    {
        $this->actingAs($this->pegawai);

        $badPath = $this->createModifiedExampleFile(function ($ss) {
            $sheet = $ss->getSheetByName('Pekerjaan');
            // Tambah Pertanian sebanyak +500 agar total Lapangan usaha != Penduduk bekerja
            $sheet->setCellValue('C5', 29902);
        });

        $response = $this->post('/impor-data/upload', [
            'berkas' => $this->makeUploadedFile($badPath, 'rusak_total.xlsx'),
        ]);

        $response->assertSessionHasErrors('import');
        $errors = session('errors')->get('import');
        $this->assertStringContainsString('Lapangan usaha', implode(' ', $errors));
        $this->assertSame(0, ImporTahun::count());
    }
}

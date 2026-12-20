<?php

namespace Tests\Feature;

use App\Models\CatatanSorotan;
use App\Models\User;
use App\Services\SampleDataService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CatatanSorotanTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        app(SampleDataService::class)->seedSampleData();
    }

    public function test_guest_cannot_save_or_reset_sorotan(): void
    {
        $resStore = $this->post('/sorotan', [
            'kunci' => '2024|semua|SEMUA|SEMUA',
            'teks' => 'Catatan uji coba',
        ]);
        $resStore->assertRedirect('/login');

        $resReset = $this->post('/sorotan/reset', [
            'kunci' => '2024|semua|SEMUA|SEMUA',
        ]);
        $resReset->assertRedirect('/login');
    }

    public function test_pegawai_can_save_sorotan_and_visible_to_public(): void
    {
        $pegawai = User::where('email', 'pegawai@sikerja.palembang.go.id')->first();
        $this->actingAs($pegawai);

        $teksBaru = 'Analisis resmi BPS: Terjadi pergeseran angkatan kerja signifikan di tahun 2024.';
        $kunci = '2024|semua|SEMUA|SEMUA';

        $response = $this->post('/sorotan', [
            'kunci' => $kunci,
            'teks' => $teksBaru,
        ]);

        $response->assertSessionHas('success');
        $this->assertDatabaseHas('catatan_sorotan', [
            'kunci' => $kunci,
            'teks' => $teksBaru,
            'diedit_oleh' => $pegawai->id,
        ]);

        // Karena seksi sorotan pada tampilan Ringkasan telah dihapus sesuai permintaan revisi desain,
        // pengujian memvalidasi bahwa penyimpanan data di database dan sesi berhasil.
    }

    public function test_pegawai_can_reset_sorotan_to_automatic(): void
    {
        $pegawai = User::where('email', 'pegawai@sikerja.palembang.go.id')->first();
        $this->actingAs($pegawai);

        $kunci = '2024|semua|SEMUA|SEMUA';

        // Pastikan catatan kustom ada
        CatatanSorotan::updateOrCreate(
            ['kunci' => $kunci],
            ['teks' => 'Catatan kustom', 'tahun' => 2024, 'diedit_oleh' => $pegawai->id]
        );

        $resReset = $this->post('/sorotan/reset', [
            'kunci' => $kunci,
        ]);

        $resReset->assertSessionHas('success');
        $this->assertDatabaseMissing('catatan_sorotan', ['kunci' => $kunci]);
    }
}

<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\SampleDataService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LayoutSidebarTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        app(SampleDataService::class)->seedSampleData();
    }

    public function test_beranda_page_loads_as_landing_page(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
        $response->assertSee('Memahami ketenagakerjaan Kota Palembang');
        $response->assertSee('KerjaVis');
        $response->assertSee('Lihat ringkasan data');
        $response->assertSee('Buka tabel statistik');
        $response->assertSee('Masuk');
    }

    public function test_ringkasan_page_loads_with_navbar_and_without_sidebar_for_guest(): void
    {
        $response = $this->get('/ringkasan');

        $response->assertStatus(200);
        $response->assertSee('KerjaVis');
        $response->assertSee('Ringkasan');
        $response->assertSee('Tabel Statistik');
        $response->assertSee('Badan Pusat Statistik Kota Palembang');
        // Pastikan tidak ada sidebar di halaman publik ringkasan
        $response->assertDontSee('app-sidebar');
        // Pastikan tidak ada delta/status perubahan di scorecard
        $response->assertDontSee('diff-badge');
    }

    public function test_tabel_statistik_route_loads_without_sidebar_for_guest(): void
    {
        $response = $this->get('/tabel-statistik');

        $response->assertStatus(200);
        $response->assertSee('Tabel Statistik');
        // Pastikan tidak ada sidebar di halaman publik tabel statistik
        $response->assertDontSee('app-sidebar');
    }

    public function test_login_page_loads_without_sidebar(): void
    {
        $response = $this->get('/login');

        $response->assertStatus(200);
        $response->assertSee('Gunakan akun pegawai atau administrator Anda.');
        // Pastikan tidak ada sidebar di halaman login
        $response->assertDontSee('app-sidebar');
    }

    public function test_pegawai_and_admin_have_sidebar_and_no_beranda_in_menu(): void
    {
        $pegawai = User::where('email', 'pegawai@sikerja.palembang.go.id')->first();
        $this->actingAs($pegawai);

        // Akses Ringkasan sebagai pegawai
        $response = $this->get('/ringkasan');
        $response->assertStatus(200);
        $response->assertSee('app-sidebar');
        // Pastikan di sidebar pegawai tidak ada Beranda
        $response->assertDontSee('<span>Beranda</span>', false);

        // Akses Tabel Statistik sebagai pegawai
        $responseTabel = $this->get('/tabel-statistik');
        $responseTabel->assertStatus(200);
        $responseTabel->assertSee('app-sidebar');
        $responseTabel->assertDontSee('<span>Beranda</span>', false);

        // Jika pegawai mengakses '/', diarahkan ke /ringkasan
        $responseHome = $this->get('/');
        $responseHome->assertRedirect('/ringkasan');
    }

    public function test_impor_data_route_loads_for_pegawai(): void
    {
        $pegawai = User::where('email', 'pegawai@sikerja.palembang.go.id')->first();
        $this->actingAs($pegawai);

        $response = $this->get('/impor-data');

        $response->assertStatus(200);
        $response->assertSee('Impor Data');
    }

    public function test_pengguna_route_loads_for_admin(): void
    {
        $admin = User::where('email', 'admin@sikerja.palembang.go.id')->first();
        $this->actingAs($admin);

        $response = $this->get('/pengguna');

        $response->assertStatus(200);
        $response->assertSee('Kelola Pengguna');
    }
}

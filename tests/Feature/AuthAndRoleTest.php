<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\SampleDataService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthAndRoleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        app(SampleDataService::class)->seedSampleData();
    }

    public function test_guest_can_access_ringkasan_and_tabel_statistik(): void
    {
        $resBeranda = $this->get('/');
        $resBeranda->assertStatus(200);

        $resRingkasan = $this->get('/ringkasan');
        $resRingkasan->assertStatus(200);

        $resTabel = $this->get('/tabel-statistik');
        $resTabel->assertStatus(200);
    }

    public function test_guest_cannot_access_protected_routes(): void
    {
        $resImpor = $this->get('/impor-data');
        $resImpor->assertRedirect('/login');

        $resPengguna = $this->get('/pengguna');
        $resPengguna->assertRedirect('/login');
    }

    public function test_pegawai_can_login_and_access_impor_but_not_pengguna(): void
    {
        $resLogin = $this->post('/login', [
            'login' => 'pegawai@sikerja.palembang.go.id',
            'password' => 'pegawai123',
        ]);
        $resLogin->assertRedirect('/ringkasan');
        $this->assertAuthenticated();

        // Pegawai can access impor data
        $resImpor = $this->get('/impor-data');
        $resImpor->assertStatus(200);

        // Pegawai cannot access kelola pengguna (403)
        $resPengguna = $this->get('/pengguna');
        $resPengguna->assertStatus(403);
    }

    public function test_admin_can_access_all_routes(): void
    {
        $this->post('/login', [
            'login' => 'admin@sikerja.palembang.go.id',
            'password' => 'admin123',
        ]);
        $this->assertAuthenticated();

        $resImpor = $this->get('/impor-data');
        $resImpor->assertStatus(200);

        $resPengguna = $this->get('/pengguna');
        $resPengguna->assertStatus(200);
        $resPengguna->assertSee('Kelola Pengguna');
    }

    public function test_inactive_user_cannot_login(): void
    {
        $pegawai = User::where('email', 'pegawai@sikerja.palembang.go.id')->first();
        $pegawai->update(['status_aktif' => false]);

        $resLogin = $this->post('/login', [
            'login' => 'pegawai@sikerja.palembang.go.id',
            'password' => 'pegawai123',
        ]);

        $this->assertGuest();
        $resLogin->assertSessionHasErrors('login');
    }
}

<?php

namespace Tests\Feature;

use App\Models\IndikatorUmum;
use App\Models\SumberBuku;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SampleDataCommandsTest extends TestCase
{
    use RefreshDatabase;

    public function test_seed_and_clear_sample_commands(): void
    {
        // 1. Muat data contoh
        $this->artisan('sikerja:seed-sample')->assertExitCode(0);
        $this->assertTrue(SumberBuku::where('is_sample', true)->exists());
        $this->assertTrue(IndikatorUmum::where('is_sample', true)->exists());

        // Halaman ringkasan harus memuat banner data contoh
        $response = $this->get('/');
        $response->assertSee('Data contoh:');

        // 2. Bersihkan data contoh
        $this->artisan('sikerja:clear-sample')->assertExitCode(0);
        $this->assertFalse(SumberBuku::where('is_sample', true)->exists());
        $this->assertFalse(IndikatorUmum::where('is_sample', true)->exists());

        // Banner data contoh harus hilang otomatis
        $responseAfter = $this->get('/');
        $responseAfter->assertDontSee('Data contoh:');
    }
}

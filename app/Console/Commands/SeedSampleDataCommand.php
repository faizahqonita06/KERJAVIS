<?php

namespace App\Console\Commands;

use App\Services\SampleDataService;
use Illuminate\Console\Command;

class SeedSampleDataCommand extends Command
{
    protected $signature = 'sikerja:seed-sample';

    protected $description = 'Memuat data contoh lengkap ketenagakerjaan Kota Palembang (2022-2024), temuan validasi, dan akun uji.';

    public function handle(SampleDataService $sampleDataService): int
    {
        $this->info('Sedang memuat data contoh SiKerja Palembang...');
        $sampleDataService->seedSampleData();
        $this->info('Data contoh berhasil dimuat.');
        $this->info('Akun uji yang tersedia:');
        $this->line('  - Admin: admin@sikerja.palembang.go.id / admin123');
        $this->line('  - Pegawai: pegawai@sikerja.palembang.go.id / pegawai123');

        return Command::SUCCESS;
    }
}

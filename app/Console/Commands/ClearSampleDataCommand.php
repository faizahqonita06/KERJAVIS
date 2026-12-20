<?php

namespace App\Console\Commands;

use App\Services\SampleDataService;
use Illuminate\Console\Command;

class ClearSampleDataCommand extends Command
{
    protected $signature = 'sikerja:clear-sample';

    protected $description = 'Menghapus semua data contoh SiKerja Palembang dari database.';

    public function handle(SampleDataService $sampleDataService): int
    {
        $this->info('Sedang membersihkan data contoh SiKerja Palembang...');
        $sampleDataService->clearSampleData();
        $this->info('Semua data contoh berhasil dihapus dari database.');

        return Command::SUCCESS;
    }
}

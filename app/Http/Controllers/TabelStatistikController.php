<?php

namespace App\Http\Controllers;

use App\Services\IndikatorService;
use Illuminate\Http\Request;

class TabelStatistikController extends Controller
{
    protected IndikatorService $indikatorService;

    public function __construct(IndikatorService $indikatorService)
    {
        $this->indikatorService = $indikatorService;
    }

    public function index(Request $request)
    {
        $availableYears = $this->indikatorService->getAvailableYears();
        $hasSampleData = $this->indikatorService->hasSampleData();
        $daftarTabel = config('sikerja.tabel_statistik', []);

        $defaultYear = ! empty($availableYears) ? $availableYears[0] : 2024;
        $tahun = (int) $request->input('tahun', $defaultYear);
        if (! in_array($tahun, $availableYears) && ! empty($availableYears)) {
            $tahun = $defaultYear;
        }

        $nomorTabel = (int) $request->input('tabel', 1);
        if (! array_key_exists($nomorTabel, $daftarTabel)) {
            $nomorTabel = 1;
        }

        $tabelData = $this->indikatorService->getTabelStatistik($nomorTabel, $tahun);
        $judulTabel = $daftarTabel[$nomorTabel];

        return view('tabel-statistik.index', compact(
            'availableYears',
            'hasSampleData',
            'daftarTabel',
            'tahun',
            'nomorTabel',
            'judulTabel',
            'tabelData'
        ));
    }
}

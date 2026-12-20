<?php

namespace App\Http\Controllers;

use App\Models\ImporTahun;
use App\Models\TemuanValidasi;
use App\Services\ExcelImporService;
use App\Services\RingkasanService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ImporDataController extends Controller
{
    public function __construct(
        protected ExcelImporService $excelImporService,
        protected RingkasanService $ringkasanService,
    ) {}

    public function index(Request $request)
    {
        $hasSampleData = $this->ringkasanService->hasSampleData();
        $imporList = ImporTahun::with('pengunggah')->orderBy('tahun', 'desc')->get();

        return view('impor-data.index', compact(
            'hasSampleData',
            'imporList'
        ));
    }

    public function downloadTemplate()
    {
        $path = base_path('docs/template/Template_Ketenagakerjaan_KOSONG.xlsx');
        if (! is_file($path)) {
            abort(404, 'Berkas template kosong tidak ditemukan.');
        }

        return response()->download($path, 'Template_Ketenagakerjaan_KOSONG.xlsx');
    }

    public function upload(Request $request)
    {
        $request->validate([
            'berkas' => 'required|file|mimes:xlsx|max:15360',
        ], [
            'berkas.required' => 'Pilih berkas Excel (.xlsx) terlebih dahulu.',
            'berkas.file' => 'Unggahan harus berupa berkas yang valid.',
            'berkas.mimes' => 'Format berkas harus Excel (.xlsx) sesuai template resmi.',
            'berkas.max' => 'Ukuran berkas maksimal 15 MB.',
        ]);

        $file = $request->file('berkas');
        $namaBerkas = $file->getClientOriginalName();

        $result = $this->excelImporService->parseAndValidate($file->getRealPath());

        if (! $result['valid'] || $result['data'] === null) {
            return back()->withErrors(['import' => $result['errors']]);
        }

        $tahun = (int) $result['data']['info']['tahun'];
        $existing = ImporTahun::where('tahun', $tahun)->first();

        if ($existing) {
            // Hapus file pending lama jika ada
            $oldPending = session('impor_pending');
            if ($oldPending && ! empty($oldPending['path'])) {
                Storage::disk('local')->delete($oldPending['path']);
            }

            $token = Str::uuid()->toString();
            $storedPath = Storage::disk('local')->putFileAs('pending-imports', $file, "{$token}.xlsx");

            session([
                'impor_pending' => [
                    'token' => $token,
                    'path' => $storedPath,
                    'nama_file' => $namaBerkas,
                    'tahun' => $tahun,
                    'info' => $result['data']['info'],
                ],
            ]);

            return redirect()->route('impor.konfirmasi.show');
        }

        $this->excelImporService->saveParsedData($result['data'], $namaBerkas, auth()->user());

        return redirect()->route('impor-data')
            ->with('success', "Data ketenagakerjaan tahun {$tahun} berhasil diimpor dari {$namaBerkas}.");
    }

    public function showConfirm()
    {
        $pending = session('impor_pending');
        if (! $pending || empty($pending['path']) || ! Storage::disk('local')->exists($pending['path'])) {
            session()->forget('impor_pending');

            return redirect()->route('impor-data')
                ->withErrors(['import' => ['Sesi konfirmasi impor tidak ditemukan atau sudah kedaluwarsa. Silakan unggah ulang berkas.']]);
        }

        $existing = ImporTahun::with('pengunggah')->where('tahun', $pending['tahun'])->first();
        if (! $existing) {
            return redirect()->route('impor-data');
        }

        return view('impor-data.konfirmasi', compact('pending', 'existing'));
    }

    public function confirmOverwrite(Request $request)
    {
        $request->validate([
            'token' => 'required|string',
        ]);

        $pending = session('impor_pending');
        if (! $pending || ($pending['token'] ?? '') !== $request->input('token')) {
            return redirect()->route('impor-data')
                ->withErrors(['import' => ['Token konfirmasi tidak valid atau sesi telah kedaluwarsa.']]);
        }

        if (! Storage::disk('local')->exists($pending['path'])) {
            session()->forget('impor_pending');

            return redirect()->route('impor-data')
                ->withErrors(['import' => ['Berkas sementara impor tidak ditemukan. Silakan unggah ulang.']]);
        }

        $fullPath = Storage::disk('local')->path($pending['path']);
        $result = $this->excelImporService->importFile($fullPath, $pending['nama_file'], auth()->user());

        Storage::disk('local')->delete($pending['path']);
        session()->forget('impor_pending');

        if (! $result['valid']) {
            return redirect()->route('impor-data')->withErrors(['import' => $result['errors']]);
        }

        return redirect()->route('impor-data')
            ->with('success', "Data ketenagakerjaan tahun {$pending['tahun']} berhasil ditimpa dari {$pending['nama_file']}.");
    }

    public function cancelOverwrite()
    {
        $pending = session('impor_pending');
        if ($pending && ! empty($pending['path'])) {
            Storage::disk('local')->delete($pending['path']);
        }
        session()->forget('impor_pending');

        return redirect()->route('impor-data')
            ->with('success', 'Impor dibatalkan. Data tahun sebelumnya tetap dipertahankan.');
    }

    public function updateTinjauan(Request $request, TemuanValidasi $temuan)
    {
        $request->validate([
            'catatan_tinjauan' => 'nullable|string|max:1000',
        ]);

        $temuan->update([
            'catatan_tinjauan' => $request->catatan_tinjauan,
            'ditinjau_oleh' => auth()->id(),
        ]);

        return back()->with('success', 'Catatan tinjauan validasi berhasil diperbarui.');
    }
}

<?php

namespace App\Http\Controllers;

use App\Services\SorotanService;
use Illuminate\Http\Request;

class CatatanSorotanController extends Controller
{
    protected SorotanService $sorotanService;

    public function __construct(SorotanService $sorotanService)
    {
        $this->sorotanService = $sorotanService;
    }

    public function store(Request $request)
    {
        $user = auth()->user();
        if (! $user || ! $user->canEditNotes()) {
            abort(403, 'Anda tidak memiliki hak akses untuk mengedit catatan sorotan.');
        }

        $validated = $request->validate([
            'kunci' => 'required|string|max:100',
            'teks' => 'required|string|max:2000',
        ]);

        $this->sorotanService->saveSorotan($validated['kunci'], $validated['teks'], $user);

        return back()->with('success', 'Catatan sorotan berhasil disimpan dan langsung ditampilkan ke publik.');
    }

    public function reset(Request $request)
    {
        $user = auth()->user();
        if (! $user || ! $user->canEditNotes()) {
            abort(403, 'Anda tidak memiliki hak akses untuk mengubah catatan sorotan.');
        }

        $validated = $request->validate([
            'kunci' => 'required|string|max:100',
        ]);

        $this->sorotanService->resetToAutomatic($validated['kunci']);

        return back()->with('success', 'Catatan sorotan telah dikembalikan ke draf otomatis sistem.');
    }
}

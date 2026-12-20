<?php

namespace App\Http\Controllers;

use App\Services\RingkasanService;
use Illuminate\Http\Request;

class RingkasanController extends Controller
{
    public function __construct(
        protected RingkasanService $ringkasanService,
    ) {}

    public function index(Request $request)
    {
        $ringkasanData = $this->ringkasanService->buildDashboardPayload();
        $hasSampleData = (bool) ($ringkasanData['has_sample_data'] ?? false);
        $initialState = $this->ringkasanService->resolveInitialState($ringkasanData, $request->query());

        return view('ringkasan.index', compact(
            'ringkasanData',
            'hasSampleData',
            'initialState'
        ));
    }
}

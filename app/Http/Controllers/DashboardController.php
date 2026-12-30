<?php

namespace App\Http\Controllers;

use App\Models\Station;
use App\Models\TrainOperation;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Display the main operational monitoring dashboard.
     */
    public function index(): View
    {
        $today = now()->toDateString();
        $todayOps = TrainOperation::whereDate('operational_date', $today)->get();
        $totalOps = $todayOps->count();
        $onTimeOps = $todayOps->where('last_delay_minutes', '<=', 0)->count();
        $delayedOps = $todayOps->where('last_delay_minutes', '>', 0)->count();

        $otpPersentase = $totalOps > 0
            ? round(($onTimeOps / $totalOps) * 100, 1).'%'
            : '0%';

        return view('dashboard', [
            'totalKaAktif' => $totalOps,
            'otpPersentase' => $otpPersentase,
            'totalKaTerlambat' => $delayedOps,
            'totalStasiun' => Station::where('is_active', true)->count(),
        ]);
    }

    /**
     * Placeholder view for upcoming operational modules during foundation phase.
     */
    public function moduleStub(Request $request, string $moduleTitle): View
    {
        return view('modules.stub', [
            'moduleTitle' => $moduleTitle,
        ]);
    }
}

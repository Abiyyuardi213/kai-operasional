<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Display the main operational monitoring dashboard.
     */
    public function index(): View
    {
        return view('dashboard', [
            'totalKaAktif' => 0,
            'otpPersentase' => '0%',
            'totalKaTerlambat' => 0,
            'totalStasiun' => 0,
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

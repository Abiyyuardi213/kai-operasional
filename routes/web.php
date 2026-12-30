<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\DaopLintasController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\GapekaController;
use App\Http\Controllers\GapekaImportController;
use App\Http\Controllers\MonitoringController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\StationController;
use App\Http\Controllers\UserController;
use App\Http\Middleware\EnsureAdminPanelRole;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return auth()->check()
        ? redirect()->route('dashboard')
        : redirect()->route('login');
});

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.attempt');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Master Prasarana (Daop, Lintas, Stasiun)
    Route::prefix('master')->name('master.')->group(function () {
        Route::get('daop-lintas', [DaopLintasController::class, 'index'])->name('daop-lintas');
        Route::post('daop', [DaopLintasController::class, 'storeDaop'])->name('daop.store');
        Route::put('daop/{daop}', [DaopLintasController::class, 'updateDaop'])->name('daop.update');
        Route::delete('daop/{daop}', [DaopLintasController::class, 'destroyDaop'])->name('daop.destroy');

        Route::post('lintas', [DaopLintasController::class, 'storeLintas'])->name('lintas.store');
        Route::put('lintas/{lintas}', [DaopLintasController::class, 'updateLintas'])->name('lintas.update');
        Route::delete('lintas/{lintas}', [DaopLintasController::class, 'destroyLintas'])->name('lintas.destroy');

        Route::get('stasiun', [StationController::class, 'index'])->name('stasiun');
        Route::get('stasiun/create', [StationController::class, 'create'])->name('stasiun.create');
        Route::post('stasiun', [StationController::class, 'store'])->name('stasiun.store');
        Route::get('stasiun/{station}', [StationController::class, 'show'])->name('stasiun.show');
        Route::get('stasiun/{station}/edit', [StationController::class, 'edit'])->name('stasiun.edit');
        Route::put('stasiun/{station}', [StationController::class, 'update'])->name('stasiun.update');
        Route::delete('stasiun/{station}', [StationController::class, 'destroy'])->name('stasiun.destroy');

        Route::get('gapeka', [GapekaController::class, 'index'])->name('gapeka');
        Route::get('gapeka/trains/{train}', [GapekaController::class, 'show'])->name('gapeka.show');
        Route::patch('gapeka/versions/{version}/activate', [GapekaController::class, 'activateVersion'])->name('gapeka.activate');

        Route::get('gapeka-import', [GapekaImportController::class, 'index'])->name('gapeka-import');
        Route::post('gapeka-import', [GapekaImportController::class, 'store'])->name('gapeka-import.store');
    });

    // Monitoring & Tracking Pergerakan KA
    Route::prefix('monitoring')->name('monitoring.')->group(function () {
        Route::get('live-board', [MonitoringController::class, 'liveBoard'])->name('live-board');
        Route::get('grafik-gapeka', [MonitoringController::class, 'grafikGapeka'])->name('grafik-gapeka');
        Route::get('peta-interaktif', [MonitoringController::class, 'petaInteraktif'])->name('peta-interaktif');
        Route::get('peta-interaktif/trains', [MonitoringController::class, 'petaTrainsApi'])->name('peta-interaktif.trains');
        Route::get('realisasi-ppka', [MonitoringController::class, 'realisasiPpka'])->name('realisasi-ppka');
        Route::post('realisasi-ppka', [MonitoringController::class, 'storeRealization'])->name('realisasi-ppka.store');
    });

    // Gangguan & Pelaporan OTP
    Route::prefix('laporan')->name('laporan.')->group(function () {
        Route::get('gangguan', [ReportController::class, 'incidents'])->name('gangguan');
        Route::post('gangguan', [ReportController::class, 'storeIncident'])->name('gangguan.store');
        Route::patch('gangguan/{incident}/resolve', [ReportController::class, 'resolveIncident'])->name('gangguan.resolve');
        Route::delete('gangguan/{incident}', [ReportController::class, 'destroyIncident'])->name('gangguan.destroy');

        Route::get('otp', [ReportController::class, 'otp'])->name('otp');
        Route::get('otp/export', [ReportController::class, 'exportOtpCsv'])->name('otp.export');
    });

    Route::middleware(EnsureAdminPanelRole::class)->prefix('admin')->name('admin.')->group(function () {
        Route::patch('roles/{role}/toggle-status', [RoleController::class, 'toggleStatus'])->name('roles.toggle-status');
        Route::resource('roles', RoleController::class);

        Route::patch('users/{user}/toggle-status', [UserController::class, 'toggleStatus'])->name('users.toggle-status');
        Route::resource('users', UserController::class);
    });
});

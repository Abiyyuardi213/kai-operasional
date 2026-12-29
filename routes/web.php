<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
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

    // Placeholder routes for operational modules (ready to be replaced per sprint)
    Route::get('/master/daop-lintas', fn () => app(DashboardController::class)->moduleStub(request(), 'Master Daop & Lintas'))->name('master.daop-lintas');
    Route::get('/master/stasiun', fn () => app(DashboardController::class)->moduleStub(request(), 'Master Stasiun'))->name('master.stasiun');
    Route::get('/master/gapeka', fn () => app(DashboardController::class)->moduleStub(request(), 'Master GAPEKA & Jadwal KA'))->name('master.gapeka');
    Route::get('/master/gapeka-import', fn () => app(DashboardController::class)->moduleStub(request(), 'Import Data GAPEKA DJKA'))->name('master.gapeka-import');

    Route::get('/monitoring/live-board', fn () => app(DashboardController::class)->moduleStub(request(), 'Live Running Board KA'))->name('monitoring.live-board');
    Route::get('/monitoring/grafik-gapeka', fn () => app(DashboardController::class)->moduleStub(request(), 'Grafik GAPEKA (Plan vs Actual)'))->name('monitoring.grafik-gapeka');
    Route::get('/monitoring/realisasi-ppka', fn () => app(DashboardController::class)->moduleStub(request(), 'Input Realisasi PPKA'))->name('monitoring.realisasi-ppka');

    Route::get('/laporan/gangguan', fn () => app(DashboardController::class)->moduleStub(request(), 'Log Gangguan & Andil Keterlambatan'))->name('laporan.gangguan');
    Route::get('/laporan/otp', fn () => app(DashboardController::class)->moduleStub(request(), 'Laporan On Time Performance (OTP)'))->name('laporan.otp');

    Route::get('/admin/users', fn () => app(DashboardController::class)->moduleStub(request(), 'Manajemen Pengguna'))->name('admin.users');
    Route::get('/admin/roles', fn () => app(DashboardController::class)->moduleStub(request(), 'Manajemen Peran'))->name('admin.roles');
});

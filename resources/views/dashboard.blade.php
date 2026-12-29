@extends('layouts.app')

@section('title', 'Dashboard Operasional | PT KAI')
@section('page_title', 'Dashboard Operasional KA (GAPEKA 2026)')

@push('styles')
<style>
    .small-box {
        transition: transform 0.25s ease;
    }
    .small-box:hover {
        transform: translateY(-4px);
    }
</style>
@endpush

@section('content')
    <!-- Stat Boxes -->
    <div class="row">
        <div class="col-lg-3 col-6">
            <div class="small-box bg-kai-navy">
                <div class="inner">
                    <h3>{{ $totalKaAktif }}</h3>
                    <p>KA Aktif Hari Ini (GAPEKA)</p>
                </div>
                <div class="icon">
                    <i class="fas fa-train"></i>
                </div>
                <a href="{{ route('monitoring.live-board') }}" class="small-box-footer">
                    Lihat Live Board <i class="fas fa-arrow-circle-right"></i>
                </a>
            </div>
        </div>

        <div class="col-lg-3 col-6">
            <div class="small-box bg-success">
                <div class="inner">
                    <h3>{{ $otpPersentase }}</h3>
                    <p>On Time Performance (OTP)</p>
                </div>
                <div class="icon">
                    <i class="fas fa-check-circle"></i>
                </div>
                <a href="{{ route('laporan.otp') }}" class="small-box-footer">
                    Laporan OTP <i class="fas fa-arrow-circle-right"></i>
                </a>
            </div>
        </div>

        <div class="col-lg-3 col-6">
            <div class="small-box bg-kai-orange">
                <div class="inner">
                    <h3>{{ $totalKaTerlambat }}</h3>
                    <p>KA Mengalami Keterlambatan</p>
                </div>
                <div class="icon">
                    <i class="fas fa-clock"></i>
                </div>
                <a href="{{ route('laporan.gangguan') }}" class="small-box-footer">
                    Log Gangguan <i class="fas fa-arrow-circle-right"></i>
                </a>
            </div>
        </div>

        <div class="col-lg-3 col-6">
            <div class="small-box bg-info">
                <div class="inner">
                    <h3>{{ $totalStasiun }}</h3>
                    <p>Stasiun Terdaftar (Daop 1–9)</p>
                </div>
                <div class="icon">
                    <i class="fas fa-building"></i>
                </div>
                <a href="{{ route('master.stasiun') }}" class="small-box-footer">
                    Master Stasiun <i class="fas fa-arrow-circle-right"></i>
                </a>
            </div>
        </div>
    </div>

    <!-- Foundation Status Card -->
    <div class="row">
        <div class="col-md-12">
            <div class="card card-outline card-primary" style="border-top-color: #0B2E6F;">
                <div class="card-header">
                    <h3 class="card-title font-weight-bold">
                        <i class="fas fa-info-circle mr-1 text-primary"></i>
                        Status Fondasi Sistem &amp; Sumber GAPEKA 2026
                    </h3>
                </div>
                <div class="card-body">
                    <p class="mb-2">
                        Pondasi aplikasi <strong>Laravel 13 + AdminLTE 3.2 (Top-Nav PT KAI)</strong> berhasil terpasang.
                        Dokumen sumber utama <code>public/pdf/gapeka2026.pdf</code> (KP-DJKA 116 Tahun 2026 — Wilayah Jawa) siap diparsing pada tahap berikutnya.
                    </p>
                    <div class="d-flex flex-wrap" style="gap: 8px;">
                        <a href="{{ route('master.gapeka-import') }}" class="btn btn-kai-primary btn-sm">
                            <i class="fas fa-file-import mr-1"></i> Modul Import GAPEKA
                        </a>
                        <a href="{{ route('monitoring.grafik-gapeka') }}" class="btn btn-kai-orange btn-sm">
                            <i class="fas fa-chart-line mr-1"></i> Grafik GAPEKA
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

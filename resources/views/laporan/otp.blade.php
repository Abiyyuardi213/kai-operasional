@extends('layouts.app')

@section('title', 'Laporan OTP Operasi | PT KAI Operasional')
@section('page_title', 'Laporan On Time Performance (OTP)')

@section('content')
    <!-- KPI Boxes -->
    <div class="row">
        <div class="col-lg-3 col-6">
            <div class="small-box bg-kai-navy">
                <div class="inner">
                    <h3>{{ $totalRuns }}</h3>
                    <p>Total Perjalanan Tercatat</p>
                </div>
                <div class="icon"><i class="fas fa-train"></i></div>
            </div>
        </div>
        <div class="col-lg-3 col-6">
            <div class="small-box bg-success">
                <div class="inner">
                    <h3>{{ $otpRate }}%</h3>
                    <p>Tingkat Ketepatan Waktu (OTP)</p>
                </div>
                <div class="icon"><i class="fas fa-percentage"></i></div>
            </div>
        </div>
        <div class="col-lg-3 col-6">
            <div class="small-box bg-info">
                <div class="inner">
                    <h3>{{ $onTimeRuns }}</h3>
                    <p>Perjalanan On Time / Early</p>
                </div>
                <div class="icon"><i class="fas fa-check-double"></i></div>
            </div>
        </div>
        <div class="col-lg-3 col-6">
            <div class="small-box bg-kai-orange">
                <div class="inner">
                    <h3>{{ $delayedRuns }} <small style="font-size: 0.9rem;">(avg +{{ $avgDelay }}m)</small></h3>
                    <p>Perjalanan Terlambat</p>
                </div>
                <div class="icon"><i class="fas fa-clock"></i></div>
            </div>
        </div>
    </div>

    <!-- Tabel Rekap OTP -->
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h3 class="card-title font-weight-bold mb-0">
                <i class="fas fa-chart-bar mr-2 text-primary"></i>Rekapitulasi Ketepatan Waktu Perjalanan KA
            </h3>
            <a href="{{ route('laporan.otp.export', ['date_from' => $dateFrom, 'date_to' => $dateTo, 'category' => $category]) }}"
                class="btn btn-success btn-sm ml-auto">
                <i class="fas fa-file-csv mr-1"></i> Ekspor CSV (Excel)
            </a>
        </div>
        <div class="card-body">
            <form method="GET" action="{{ route('laporan.otp') }}" class="mb-3">
                <div class="row align-items-end">
                    <div class="col-md-3 col-sm-6 mb-2">
                        <label class="mb-1 small font-weight-bold">Dari Tanggal</label>
                        <input type="date" name="date_from" class="form-control form-control-sm" value="{{ $dateFrom }}">
                    </div>
                    <div class="col-md-3 col-sm-6 mb-2">
                        <label class="mb-1 small font-weight-bold">Sampai Tanggal</label>
                        <input type="date" name="date_to" class="form-control form-control-sm" value="{{ $dateTo }}">
                    </div>
                    <div class="col-md-4 col-sm-8 mb-2">
                        <label class="mb-1 small font-weight-bold">Kategori Layanan</label>
                        <select name="category" class="form-control form-control-sm">
                            <option value="">Semua Kategori</option>
                            @foreach ($categories as $key => $label)
                                <option value="{{ $key }}" {{ $category === $key ? 'selected' : '' }}>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-2 col-sm-4 mb-2 d-flex">
                        <button type="submit" class="btn btn-kai-primary btn-sm mr-1 flex-fill">
                            <i class="fas fa-filter"></i> Filter
                        </button>
                        <a href="{{ route('laporan.otp') }}" class="btn btn-secondary btn-sm" title="Reset"><i class="fas fa-undo"></i></a>
                    </div>
                </div>
            </form>

            <div class="table-responsive">
                <table class="table table-bordered table-striped table-hover mb-0">
                    <thead class="bg-light">
                        <tr>
                            <th>Tanggal</th>
                            <th>No. KA</th>
                            <th>Nama KA</th>
                            <th>Kategori</th>
                            <th>Relasi</th>
                            <th>Stasiun Terakhir</th>
                            <th class="text-center">Status Jalan</th>
                            <th class="text-center">Deviasi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($operations as $op)
                            <tr>
                                <td>{{ $op->operational_date->format('d/m/Y') }}</td>
                                <td><span class="badge badge-dark">{{ $op->train->train_number }}</span></td>
                                <td class="font-weight-bold">{{ $op->train->train_name }}</td>
                                <td>{{ $op->train->category }}</td>
                                <td><code>{{ $op->train->relation ?? '-' }}</code></td>
                                <td>{{ $op->last_station_code ? $op->last_station_name . ' (' . $op->last_station_code . ')' : '-' }}</td>
                                <td class="text-center">
                                    <span class="badge {{ $op->status === 'COMPLETED' ? 'badge-success' : 'badge-info' }}">
                                        {{ $op->statusLabel() }}
                                    </span>
                                </td>
                                <td class="text-center">
                                    @if ($op->last_delay_minutes > 0)
                                        <span class="badge badge-danger">+{{ $op->last_delay_minutes }} mnt</span>
                                    @elseif ($op->last_delay_minutes < 0)
                                        <span class="badge badge-info">{{ $op->last_delay_minutes }} mnt</span>
                                    @else
                                        <span class="badge badge-success">On Time</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="text-center text-muted py-4">
                                    Belum ada data operasi KA pada rentang tanggal yang dipilih.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($operations->hasPages())
                <div class="mt-3 d-flex justify-content-end">
                    {{ $operations->links('pagination::bootstrap-4') }}
                </div>
            @endif
        </div>
    </div>
@endsection

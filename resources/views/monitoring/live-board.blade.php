@extends('layouts.app')

@section('title', 'Live Running Board KA | PT KAI Operasional')
@section('page_title', 'Live Running Board Pergerakan KA')

@php
    $canInput = auth()->user()?->role?->hasPermission('realisasi.input') ?? false;
@endphp

@section('content')
    <!-- Summary Boxes -->
    <div class="row">
        <div class="col-lg-3 col-6">
            <div class="small-box bg-kai-navy">
                <div class="inner">
                    <h3>{{ $totalOperations }}</h3>
                    <p>Total KA Tercatat ({{ \Carbon\Carbon::parse($date)->format('d/m/Y') }})</p>
                </div>
                <div class="icon"><i class="fas fa-train"></i></div>
            </div>
        </div>
        <div class="col-lg-3 col-6">
            <div class="small-box bg-info">
                <div class="inner">
                    <h3>{{ $runningCount }}</h3>
                    <p>Sedang Berjalan (Completed: {{ $completedCount }})</p>
                </div>
                <div class="icon"><i class="fas fa-broadcast-tower"></i></div>
            </div>
        </div>
        <div class="col-lg-3 col-6">
            <div class="small-box bg-success">
                <div class="inner">
                    <h3>{{ $onTimeCount }}</h3>
                    <p>Sesuai Jadwal (On Time / Early)</p>
                </div>
                <div class="icon"><i class="fas fa-check-circle"></i></div>
            </div>
        </div>
        <div class="col-lg-3 col-6">
            <div class="small-box bg-kai-orange">
                <div class="inner">
                    <h3>{{ $delayedCount }}</h3>
                    <p>Mengalami Keterlambatan</p>
                </div>
                <div class="icon"><i class="fas fa-exclamation-triangle"></i></div>
            </div>
        </div>
    </div>

    <!-- Live Board Table -->
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h3 class="card-title font-weight-bold mb-0">
                <i class="fas fa-tv mr-2 text-primary"></i>Pantauan Pergerakan Kereta Api
            </h3>
            @if ($canInput)
                <a href="{{ route('monitoring.realisasi-ppka', ['date' => $date]) }}" class="btn btn-kai-orange btn-sm ml-auto">
                    <i class="fas fa-edit mr-1"></i> Input Realisasi PPKA
                </a>
            @endif
        </div>
        <div class="card-body">
            <form method="GET" action="{{ route('monitoring.live-board') }}" class="mb-3">
                <div class="row align-items-end">
                    <div class="col-md-2 col-sm-6 mb-2">
                        <label for="filterDate" class="mb-1 small font-weight-bold">Tanggal Operasi</label>
                        <input type="date" name="date" id="filterDate" class="form-control form-control-sm" value="{{ $date }}">
                    </div>
                    <div class="col-md-2 col-sm-6 mb-2">
                        <label for="filterCategory" class="mb-1 small font-weight-bold">Kategori</label>
                        <select name="category" id="filterCategory" class="form-control form-control-sm">
                            <option value="">Semua</option>
                            @foreach ($categories as $key => $label)
                                <option value="{{ $key }}" {{ $category === $key ? 'selected' : '' }}>{{ $key }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3 col-sm-6 mb-2">
                        <label for="filterStatus" class="mb-1 small font-weight-bold">Status Ketepatan / Jalan</label>
                        <select name="status" id="filterStatus" class="form-control form-control-sm">
                            <option value="">Semua Status</option>
                            <option value="ON_TIME" {{ $statusFilter === 'ON_TIME' ? 'selected' : '' }}>On Time / Early</option>
                            <option value="DELAYED" {{ $statusFilter === 'DELAYED' ? 'selected' : '' }}>Terlambat</option>
                            <option value="RUNNING" {{ $statusFilter === 'RUNNING' ? 'selected' : '' }}>Sedang Berjalan</option>
                            <option value="COMPLETED" {{ $statusFilter === 'COMPLETED' ? 'selected' : '' }}>Tiba Tujuan</option>
                        </select>
                    </div>
                    <div class="col-md-3 col-sm-6 mb-2">
                        <label for="filterQ" class="mb-1 small font-weight-bold">Cari KA / Stasiun Terakhir</label>
                        <input type="text" name="q" id="filterQ" class="form-control form-control-sm"
                            value="{{ $q }}" placeholder="No. KA, Nama KA, Stasiun...">
                    </div>
                    <div class="col-md-2 col-sm-12 mb-2 d-flex">
                        <button type="submit" class="btn btn-kai-primary btn-sm mr-1 flex-fill">
                            <i class="fas fa-filter"></i> Filter
                        </button>
                        <a href="{{ route('monitoring.live-board') }}" class="btn btn-secondary btn-sm" title="Reset">
                            <i class="fas fa-undo"></i>
                        </a>
                    </div>
                </div>
            </form>

            <div class="table-responsive">
                <table class="table table-bordered table-striped table-hover mb-0">
                    <thead class="bg-light">
                        <tr>
                            <th>No. KA</th>
                            <th>Nama KA</th>
                            <th>Relasi</th>
                            <th>Posisi Terakhir</th>
                            <th class="text-center">Status Jalan</th>
                            <th class="text-center">Deviasi</th>
                            <th>Diperbarui</th>
                            <th width="130" class="text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($operations as $op)
                            <tr>
                                <td><span class="badge badge-dark">{{ $op->train->train_number }}</span></td>
                                <td class="font-weight-bold">
                                    {{ $op->train->train_name }}
                                    <small class="d-block text-muted">{{ $op->train->category }}</small>
                                </td>
                                <td><code>{{ $op->train->relation ?? '-' }}</code></td>
                                <td>
                                    @if ($op->last_station_code)
                                        <strong>{{ $op->last_station_name }}</strong>
                                        <span class="badge badge-light border">{{ $op->last_station_code }}</span>
                                        <small class="d-block text-muted">{{ $op->last_event_type }}</small>
                                    @else
                                        -
                                    @endif
                                </td>
                                <td class="text-center">
                                    <span class="badge {{ $op->status === 'COMPLETED' ? 'badge-success' : ($op->status === 'CANCELLED' ? 'badge-danger' : 'badge-info') }}">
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
                                <td>{{ $op->updated_at->format('H:i:s') }}</td>
                                <td class="text-center">
                                    <div class="btn-group btn-group-sm">
                                        @if ($canInput)
                                            <a href="{{ route('monitoring.realisasi-ppka', ['date' => $date, 'train_id' => $op->train_id]) }}"
                                                class="btn btn-warning" title="Update Realisasi">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                        @endif
                                        <a href="{{ route('master.gapeka.show', $op->train_id) }}" class="btn btn-info" title="Lihat DW">
                                            <i class="fas fa-clock"></i>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="text-center text-muted py-4">
                                    Belum ada realisasi perjalanan KA tercatat pada tanggal <strong>{{ \Carbon\Carbon::parse($date)->format('d M Y') }}</strong>.
                                    @if ($canInput)
                                        Silakan gunakan tombol <strong>Input Realisasi PPKA</strong> untuk mulai mencatat pergerakan KA.
                                    @endif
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

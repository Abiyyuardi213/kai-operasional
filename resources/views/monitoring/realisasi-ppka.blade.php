@extends('layouts.app')

@section('title', 'Input Realisasi PPKA | PT KAI Operasional')
@section('page_title', 'Input Realisasi Pergerakan KA (PPKA)')

@section('content')
    <!-- Filter & Pemilihan KA -->
    <div class="card mb-3">
        <div class="card-header bg-kai-navy">
            <h3 class="card-title mb-0"><i class="fas fa-search mr-2"></i>Pilih Tanggal Operasi &amp; Kereta Api</h3>
        </div>
        <div class="card-body">
            <form method="GET" action="{{ route('monitoring.realisasi-ppka') }}">
                <div class="row align-items-end">
                    <div class="col-md-2 col-sm-6 mb-2">
                        <label for="date" class="mb-1 small font-weight-bold">Tanggal Operasi</label>
                        <input type="date" name="date" id="date" class="form-control form-control-sm" value="{{ $date }}">
                    </div>
                    <div class="col-md-3 col-sm-6 mb-2">
                        <label for="train_q" class="mb-1 small font-weight-bold">Filter No. / Nama KA</label>
                        <input type="text" name="train_q" id="train_q" class="form-control form-control-sm"
                            value="{{ $trainSearch }}" placeholder="contoh: 1, Anggrek...">
                    </div>
                    <div class="col-md-5 col-sm-8 mb-2">
                        <label for="train_id" class="mb-1 small font-weight-bold">Pilih Perjalanan KA</label>
                        <select name="train_id" id="train_id" class="form-control form-control-sm">
                            @forelse ($trains as $tr)
                                <option value="{{ $tr->id }}" {{ $selectedTrain && $selectedTrain->id === $tr->id ? 'selected' : '' }}>
                                    KA {{ $tr->train_number }} — {{ $tr->train_name }} ({{ $tr->relation }})
                                </option>
                            @empty
                                <option value="">-- Tidak ada KA ditemukan --</option>
                            @endforelse
                        </select>
                    </div>
                    <div class="col-md-2 col-sm-4 mb-2">
                        <button type="submit" class="btn btn-kai-primary btn-sm btn-block">
                            <i class="fas fa-check mr-1"></i> Tampilkan
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    @if ($selectedTrain)
        <!-- Status Banner -->
        <div class="card mb-3">
            <div class="card-body py-2">
                <div class="row align-items-center">
                    <div class="col-md-4">
                        <small class="text-muted d-block">Kereta Api Terpilih</small>
                        <strong>KA {{ $selectedTrain->train_number }} ({{ $selectedTrain->train_name }})</strong>
                        <span class="badge badge-dark ml-1">{{ $selectedTrain->relation }}</span>
                    </div>
                    <div class="col-md-3">
                        <small class="text-muted d-block">Status Operasi ({{ \Carbon\Carbon::parse($date)->format('d/m/Y') }})</small>
                        @if ($operation)
                            <span class="badge badge-info">{{ $operation->statusLabel() }}</span>
                            @if ($operation->last_station_code)
                                <small class="ml-1">di <strong>{{ $operation->last_station_code }}</strong></small>
                            @endif
                        @else
                            <span class="badge badge-secondary">Belum Ada Realisasi</span>
                        @endif
                    </div>
                    <div class="col-md-2">
                        <small class="text-muted d-block">Deviasi Terakhir</small>
                        @if ($operation)
                            @if ($operation->last_delay_minutes > 0)
                                <span class="badge badge-danger">+{{ $operation->last_delay_minutes }} menit</span>
                            @elseif ($operation->last_delay_minutes < 0)
                                <span class="badge badge-info">{{ $operation->last_delay_minutes }} menit</span>
                            @else
                                <span class="badge badge-success">On Time</span>
                            @endif
                        @else
                            <span class="text-muted">-</span>
                        @endif
                    </div>
                    <div class="col-md-3 text-md-right mt-2 mt-md-0">
                        <a href="{{ route('monitoring.live-board', ['date' => $date]) }}" class="btn btn-kai-orange btn-sm">
                            <i class="fas fa-tv mr-1"></i> Lihat Live Board
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <!-- Tabel Input Realisasi Per Stasiun -->
        <div class="card">
            <div class="card-header">
                <h3 class="card-title font-weight-bold mb-0">
                    <i class="fas fa-list-ol mr-2 text-primary"></i>Jadwal GAPEKA vs Realisasi Aktual
                </h3>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-bordered table-sm mb-0">
                        <thead class="bg-light">
                            <tr>
                                <th width="45" class="text-center">No</th>
                                <th>Stasiun</th>
                                <th class="text-center">Rencana Datang</th>
                                <th class="text-center">Rencana Berangkat</th>
                                <th width="135" class="text-center">Aktual Datang</th>
                                <th width="135" class="text-center">Aktual Berangkat</th>
                                <th width="55" class="text-center">BLB</th>
                                <th>Catatan</th>
                                <th class="text-center">Deviasi</th>
                                <th width="90" class="text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($selectedTrain->schedules as $sch)
                                @php
                                    $real = $realizationsBySchedule->get($sch->id);
                                    $formId = 'real-form-' . $sch->id;
                                    $delay = $real?->departure_delay_minutes ?? $real?->arrival_delay_minutes;
                                @endphp
                                <tr class="{{ $real ? 'table-success' : ($sch->is_pass_through ? 'text-muted' : '') }}" style="{{ $real ? 'background-color: #f2fbf4;' : '' }}">
                                    <td class="text-center align-middle">{{ $sch->stop_order }}</td>
                                    <td class="align-middle">
                                        <strong>{{ $sch->station_name }}</strong>
                                        <span class="badge badge-dark ml-1">{{ $sch->station_code }}</span>
                                        @if ($sch->day_offset > 0)
                                            <span class="badge badge-warning ml-1">H+{{ $sch->day_offset }}</span>
                                        @endif
                                    </td>
                                    <td class="text-center align-middle">
                                        @if ($sch->is_pass_through)
                                            <span class="badge badge-light border">Ls</span>
                                        @else
                                            {{ $sch->arrival_time ? substr($sch->arrival_time, 0, 5) : '-' }}
                                        @endif
                                    </td>
                                    <td class="text-center align-middle">
                                        {{ $sch->departure_time ? substr($sch->departure_time, 0, 5) : '-' }}
                                    </td>
                                    <td class="align-middle">
                                        <input type="time" form="{{ $formId }}" name="actual_arrival_time"
                                            class="form-control form-control-sm"
                                            value="{{ $real?->actual_arrival_at?->format('H:i') }}"
                                            {{ $sch->arrival_time || $sch->is_pass_through ? '' : 'disabled' }}>
                                    </td>
                                    <td class="align-middle">
                                        <input type="time" form="{{ $formId }}" name="actual_departure_time"
                                            class="form-control form-control-sm"
                                            value="{{ $real?->actual_departure_at?->format('H:i') }}"
                                            {{ $sch->departure_time ? '' : 'disabled' }}>
                                    </td>
                                    <td class="text-center align-middle">
                                        <input type="checkbox" form="{{ $formId }}" name="is_blb" value="1"
                                            {{ $real?->status === 'BLB' ? 'checked' : '' }}
                                            title="Berhenti Luar Biasa">
                                    </td>
                                    <td class="align-middle">
                                        <input type="text" form="{{ $formId }}" name="notes"
                                            class="form-control form-control-sm"
                                            value="{{ $real?->notes }}" placeholder="Catatan...">
                                    </td>
                                    <td class="text-center align-middle">
                                        @if ($real)
                                            @if ($real->status === 'BLB')
                                                <span class="badge badge-warning">BLB</span>
                                            @elseif ($delay > 0)
                                                <span class="badge badge-danger">+{{ $delay }} mnt</span>
                                            @elseif ($delay < 0)
                                                <span class="badge badge-info">{{ $delay }} mnt</span>
                                            @else
                                                <span class="badge badge-success">On Time</span>
                                            @endif
                                        @else
                                            <span class="text-muted small">-</span>
                                        @endif
                                    </td>
                                    <td class="text-center align-middle">
                                        <form id="{{ $formId }}" action="{{ route('monitoring.realisasi-ppka.store') }}" method="POST">
                                            @csrf
                                            <input type="hidden" name="train_id" value="{{ $selectedTrain->id }}">
                                            <input type="hidden" name="train_schedule_id" value="{{ $sch->id }}">
                                            <input type="hidden" name="operational_date" value="{{ $date }}">
                                            <button type="submit" class="btn btn-kai-primary btn-xs">
                                                <i class="fas fa-save mr-1"></i> Simpan
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    @endif
@endsection

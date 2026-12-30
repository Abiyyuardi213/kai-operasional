@extends('layouts.app')

@section('title', 'Jadwal KA ' . $train->train_number . ' | PT KAI Operasional')
@section('page_title', 'KA ' . $train->train_number . ' (' . $train->train_name . ') — ' . ($train->relation ?? ''))

@section('content')
    <div class="card mb-3">
        <div class="card-header bg-kai-navy d-flex justify-content-between align-items-center">
            <h3 class="card-title mb-0">
                <i class="fas fa-train mr-2"></i>Daftar Waktu (DW) Perjalanan KA
            </h3>
            <a href="{{ route('master.gapeka', ['gapeka_version_id' => $train->gapeka_version_id]) }}" class="btn btn-light btn-sm ml-auto">
                <i class="fas fa-arrow-left mr-1"></i> Kembali ke Daftar KA
            </a>
        </div>
        <div class="card-body">
            <div class="row mb-3">
                <div class="col-md-3 col-6">
                    <small class="text-muted d-block">Nomor &amp; Nama KA</small>
                    <strong>KA {{ $train->train_number }} — {{ $train->train_name }}</strong>
                </div>
                <div class="col-md-3 col-6">
                    <small class="text-muted d-block">Kategori</small>
                    <span class="badge {{ $train->category === 'BARANG' ? 'badge-warning' : 'badge-primary' }}">{{ $train->categoryLabel() }}</span>
                </div>
                <div class="col-md-3 col-6">
                    <small class="text-muted d-block">Relasi</small>
                    <code>{{ $train->relation ?? '-' }}</code>
                </div>
                <div class="col-md-3 col-6">
                    <small class="text-muted d-block">Versi GAPEKA</small>
                    <span>{{ $train->gapekaVersion->code ?? '-' }}</span>
                </div>
            </div>

            <div class="table-responsive">
                <table class="table table-bordered table-striped table-sm mb-0">
                    <thead class="bg-light">
                        <tr>
                            <th width="50" class="text-center">No</th>
                            <th>Stasiun dan Perhentian</th>
                            <th width="110" class="text-center">V.Maks (Km/J)</th>
                            <th width="110" class="text-center">Datang</th>
                            <th width="110" class="text-center">Berangkat</th>
                            <th>Keterangan / Persilangan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($train->schedules as $row)
                            <tr class="{{ $row->is_pass_through ? 'text-muted' : 'font-weight-bold' }}">
                                <td class="text-center">{{ $row->stop_order }}</td>
                                <td>
                                    @if ($row->station_id)
                                        <a href="{{ route('master.stasiun.show', $row->station_id) }}" class="text-dark">
                                            {{ $row->station_name }}
                                        </a>
                                    @else
                                        {{ $row->station_name }}
                                    @endif
                                    <span class="badge badge-dark ml-1">{{ $row->station_code }}</span>
                                    @if ($row->day_offset > 0)
                                        <span class="badge badge-warning ml-1">H+{{ $row->day_offset }}</span>
                                    @endif
                                </td>
                                <td class="text-center">{{ $row->max_speed_kmh ?? '-' }}</td>
                                <td class="text-center">
                                    @if ($row->is_pass_through)
                                        <span class="badge badge-light border">Ls</span>
                                    @else
                                        {{ $row->arrival_time ?? '-' }}
                                    @endif
                                </td>
                                <td class="text-center">{{ $row->departure_time ?? '-' }}</td>
                                <td>{{ $row->crossing_note ?? '-' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection

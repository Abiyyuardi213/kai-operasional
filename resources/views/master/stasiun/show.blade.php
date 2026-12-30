@extends('layouts.app')

@section('title', 'Detail Stasiun | PT KAI Operasional')
@section('page_title', 'Detail Stasiun: ' . $station->name . ' (' . $station->code . ')')

@section('content')
    <div class="card">
        <div class="card-header bg-kai-navy">
            <h3 class="card-title mb-0"><i class="fas fa-building mr-2"></i>Profil Stasiun</h3>
        </div>
        <div class="card-body">
            <div class="row">
                <div class="col-md-6">
                    <table class="table table-sm table-borderless mb-0">
                        <tr>
                            <th width="160">Kode Stasiun</th>
                            <td>: <span class="badge badge-dark">{{ $station->code }}</span></td>
                        </tr>
                        <tr>
                            <th>Nama Stasiun</th>
                            <td>: <strong>{{ $station->name }}</strong></td>
                        </tr>
                        <tr>
                            <th>Kelas Stasiun</th>
                            <td>: {{ $station->station_class ?? '-' }}</td>
                        </tr>
                        <tr>
                            <th>Daerah Operasi</th>
                            <td>: {{ $station->daop ? $station->daop->code . ' - ' . $station->daop->name : '-' }}</td>
                        </tr>
                        <tr>
                            <th>Lintas Pelayanan</th>
                            <td>: {{ $station->lintas ? $station->lintas->code . ' - ' . $station->lintas->name : '-' }}</td>
                        </tr>
                    </table>
                </div>
                <div class="col-md-6">
                    <table class="table table-sm table-borderless mb-0">
                        <tr>
                            <th width="160">Posisi KM</th>
                            <td>: {{ $station->km_position !== null ? number_format((float) $station->km_position, 3) . ' km' : '-' }}</td>
                        </tr>
                        <tr>
                            <th>Elevasi</th>
                            <td>: {{ $station->elevation_m !== null ? $station->elevation_m . ' m DPL' : '-' }}</td>
                        </tr>
                        <tr>
                            <th>Koordinat (Lat, Lng)</th>
                            <td>:
                                @if ($station->latitude && $station->longitude)
                                    <code>{{ $station->latitude }}, {{ $station->longitude }}</code>
                                @else
                                    -
                                @endif
                            </td>
                        </tr>
                        <tr>
                            <th>Status</th>
                            <td>:
                                <span class="badge {{ $station->is_active ? 'badge-success' : 'badge-secondary' }}">
                                    {{ $station->is_active ? 'Aktif' : 'Nonaktif' }}
                                </span>
                            </td>
                        </tr>
                    </table>
                </div>
            </div>
        </div>
        <div class="card-footer">
            <div class="d-flex justify-content-between align-items-center">
                <a href="{{ route('master.stasiun') }}" class="btn btn-secondary btn-sm">
                    <i class="fas fa-arrow-left mr-1"></i> Kembali
                </a>
                @if (auth()->user()?->role?->hasPermission('master.manage'))
                    <a href="{{ route('master.stasiun.edit', $station) }}" class="btn btn-warning btn-sm">
                        <i class="fas fa-edit mr-1"></i> Edit Stasiun
                    </a>
                @endif
            </div>
        </div>
    </div>
@endsection

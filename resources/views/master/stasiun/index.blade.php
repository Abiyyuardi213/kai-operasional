@extends('layouts.app')

@section('title', 'Master Stasiun | PT KAI Operasional')
@section('page_title', 'Master Stasiun & Perhentian')

@php
    $canManage = auth()->user()?->role?->hasPermission('master.manage') ?? false;
@endphp

@section('content')
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h3 class="card-title font-weight-bold mb-0">
                <i class="fas fa-building mr-2 text-primary"></i>Daftar Stasiun Wilayah Jawa
            </h3>
            @if ($canManage)
                <a href="{{ route('master.stasiun.create') }}" class="btn btn-kai-primary btn-sm ml-auto">
                    <i class="fas fa-plus mr-1"></i> Tambah Stasiun
                </a>
            @endif
        </div>

        <div class="card-body">
            <form method="GET" action="{{ route('master.stasiun') }}" class="mb-3">
                <div class="row align-items-end">
                    <div class="col-md-2 col-sm-6 mb-2">
                        <label for="filterDaop" class="mb-1 small font-weight-bold">Daop</label>
                        <select name="daop_id" id="filterDaop" class="form-control form-control-sm">
                            <option value="">Semua Daop</option>
                            @foreach ($daops as $daop)
                                <option value="{{ $daop->id }}" {{ (string) $daopId === (string) $daop->id ? 'selected' : '' }}>
                                    {{ $daop->code }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3 col-sm-6 mb-2">
                        <label for="filterLintas" class="mb-1 small font-weight-bold">Lintas</label>
                        <select name="lintas_id" id="filterLintas" class="form-control form-control-sm">
                            <option value="">Semua Lintas</option>
                            @foreach ($lintasList as $lintas)
                                <option value="{{ $lintas->id }}" {{ (string) $lintasId === (string) $lintas->id ? 'selected' : '' }}>
                                    {{ $lintas->code }} - {{ $lintas->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-2 col-sm-6 mb-2">
                        <label for="filterStatus" class="mb-1 small font-weight-bold">Status</label>
                        <select name="status" id="filterStatus" class="form-control form-control-sm">
                            <option value="">Semua</option>
                            <option value="1" {{ $status === '1' ? 'selected' : '' }}>Aktif</option>
                            <option value="0" {{ $status === '0' ? 'selected' : '' }}>Nonaktif</option>
                        </select>
                    </div>
                    <div class="col-md-3 col-sm-6 mb-2">
                        <label for="filterQ" class="mb-1 small font-weight-bold">Cari Kode / Nama Stasiun</label>
                        <input type="text" name="q" id="filterQ" class="form-control form-control-sm"
                            value="{{ $q }}" placeholder="contoh: GMR, Gambir, SBI...">
                    </div>
                    <div class="col-md-2 col-sm-12 mb-2 d-flex">
                        <button type="submit" class="btn btn-kai-primary btn-sm mr-1 flex-fill">
                            <i class="fas fa-filter"></i> Filter
                        </button>
                        @if ($daopId !== '' || $lintasId !== '' || $status !== '' || $q !== '')
                            <a href="{{ route('master.stasiun') }}" class="btn btn-secondary btn-sm" title="Reset">
                                <i class="fas fa-undo"></i>
                            </a>
                        @endif
                    </div>
                </div>
            </form>

            <div class="table-responsive">
                <table class="table table-bordered table-striped table-hover mb-0">
                    <thead class="bg-light">
                        <tr>
                            <th width="50" class="text-center">No</th>
                            <th>Kode</th>
                            <th>Nama Stasiun</th>
                            <th>Daop</th>
                            <th>Lintas</th>
                            <th>Kelas</th>
                            <th class="text-right">KM</th>
                            <th class="text-right">Elevasi (m)</th>
                            <th class="text-center">Status</th>
                            <th width="130" class="text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($stations as $index => $station)
                            <tr>
                                <td class="text-center">{{ $index + 1 }}</td>
                                <td><span class="badge badge-dark">{{ $station->code }}</span></td>
                                <td class="font-weight-bold">{{ $station->name }}</td>
                                <td>{{ $station->daop->code ?? '-' }}</td>
                                <td>{{ $station->lintas->name ?? '-' }}</td>
                                <td>{{ $station->station_class ?? '-' }}</td>
                                <td class="text-right">{{ $station->km_position !== null ? number_format((float) $station->km_position, 3) : '-' }}</td>
                                <td class="text-right">{{ $station->elevation_m ?? '-' }}</td>
                                <td class="text-center">
                                    <span class="badge {{ $station->is_active ? 'badge-success' : 'badge-secondary' }}">
                                        {{ $station->is_active ? 'Aktif' : 'Nonaktif' }}
                                    </span>
                                </td>
                                <td class="text-center">
                                    <div class="btn-group btn-group-sm">
                                        <a href="{{ route('master.stasiun.show', $station) }}" class="btn btn-info" title="Detail">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                        @if ($canManage)
                                            <a href="{{ route('master.stasiun.edit', $station) }}" class="btn btn-warning" title="Edit">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                            <button type="button" class="btn btn-danger btn-delete-station"
                                                data-name="{{ $station->name }} ({{ $station->code }})"
                                                data-form="delete-station-{{ $station->id }}"
                                                title="Hapus">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                            <form id="delete-station-{{ $station->id }}" action="{{ route('master.stasiun.destroy', $station) }}" method="POST" class="d-none">
                                                @csrf
                                                @method('DELETE')
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="10" class="text-center text-muted py-4">
                                    Belum ada data stasiun. Anda dapat menambahkannya secara manual atau melalui Import GAPEKA pada tahap berikutnya.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    document.querySelectorAll('.btn-delete-station').forEach(function (button) {
        button.addEventListener('click', function () {
            const name = this.dataset.name;
            const formId = this.dataset.form;

            Swal.fire({
                title: 'Hapus Stasiun?',
                text: 'Data stasiun "' + name + '" akan dihapus permanen.',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#001f3f',
                confirmButtonText: 'Ya, Hapus',
                cancelButtonText: 'Batal'
            }).then((result) => {
                if (result.isConfirmed) {
                    document.getElementById(formId).submit();
                }
            });
        });
    });
</script>
@endpush

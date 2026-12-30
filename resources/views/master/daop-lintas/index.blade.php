@extends('layouts.app')

@section('title', 'Master Daop & Lintas | PT KAI Operasional')
@section('page_title', 'Master Daop & Lintas Pelayanan')

@php
    $canManage = auth()->user()?->role?->hasPermission('master.manage') ?? false;
@endphp

@section('content')
    @if ($errors->any())
        <div class="alert alert-danger">
            <ul class="mb-0 pl-3">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="row">
        <!-- Card Master Daop -->
        <div class="col-lg-5 mb-3">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h3 class="card-title font-weight-bold mb-0">
                        <i class="fas fa-map-marked-alt mr-2 text-primary"></i>Daerah Operasi (Daop)
                    </h3>
                    @if ($canManage)
                        <button type="button" class="btn btn-kai-primary btn-sm ml-auto" data-toggle="modal" data-target="#createDaopModal">
                            <i class="fas fa-plus mr-1"></i> Tambah Daop
                        </button>
                    @endif
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-bordered table-striped table-sm mb-0">
                            <thead class="bg-light">
                                <tr>
                                    <th>Kode</th>
                                    <th>Nama Daop</th>
                                    <th class="text-center">Lintas</th>
                                    <th class="text-center">Stasiun</th>
                                    @if ($canManage)
                                        <th width="90" class="text-center">Aksi</th>
                                    @endif
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($daops as $daop)
                                    <tr>
                                        <td><strong>{{ $daop->code }}</strong></td>
                                        <td>
                                            {{ $daop->name }}
                                            @if (! $daop->is_active)
                                                <span class="badge badge-secondary ml-1">Nonaktif</span>
                                            @endif
                                        </td>
                                        <td class="text-center"><span class="badge badge-info">{{ $daop->lintas_count }}</span></td>
                                        <td class="text-center"><span class="badge badge-light border">{{ $daop->stations_count }}</span></td>
                                        @if ($canManage)
                                            <td class="text-center">
                                                <div class="btn-group btn-group-sm">
                                                    <button type="button" class="btn btn-warning btn-edit-daop"
                                                        data-url="{{ route('master.daop.update', $daop) }}"
                                                        data-code="{{ $daop->code }}"
                                                        data-name="{{ $daop->name }}"
                                                        data-headquarters="{{ $daop->headquarters }}"
                                                        data-description="{{ $daop->description }}"
                                                        data-active="{{ $daop->is_active ? '1' : '0' }}"
                                                        title="Edit">
                                                        <i class="fas fa-edit"></i>
                                                    </button>
                                                    @if ($daop->lintas_count === 0 && $daop->stations_count === 0)
                                                        <button type="button" class="btn btn-danger btn-delete-item"
                                                            data-name="{{ $daop->code }}"
                                                            data-form="delete-daop-{{ $daop->id }}"
                                                            title="Hapus">
                                                            <i class="fas fa-trash"></i>
                                                        </button>
                                                        <form id="delete-daop-{{ $daop->id }}" action="{{ route('master.daop.destroy', $daop) }}" method="POST" class="d-none">
                                                            @csrf
                                                            @method('DELETE')
                                                        </form>
                                                    @endif
                                                </div>
                                            </td>
                                        @endif
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="text-center text-muted py-3">Belum ada data Daop.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- Card Master Lintas -->
        <div class="col-lg-7 mb-3">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h3 class="card-title font-weight-bold mb-0">
                        <i class="fas fa-route mr-2 text-primary"></i>Lintas Pelayanan
                    </h3>
                    @if ($canManage)
                        <button type="button" class="btn btn-kai-orange btn-sm ml-auto" data-toggle="modal" data-target="#createLintasModal">
                            <i class="fas fa-plus mr-1"></i> Tambah Lintas
                        </button>
                    @endif
                </div>
                <div class="card-body">
                    <form method="GET" action="{{ route('master.daop-lintas') }}" class="mb-3">
                        <div class="row align-items-end">
                            <div class="col-md-4 mb-2">
                                <label for="filterDaop" class="mb-1 small font-weight-bold">Filter Daop</label>
                                <select name="daop_id" id="filterDaop" class="form-control form-control-sm">
                                    <option value="">Semua Daop</option>
                                    @foreach ($daops as $daop)
                                        <option value="{{ $daop->id }}" {{ (string) $daopFilter === (string) $daop->id ? 'selected' : '' }}>
                                            {{ $daop->code }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-5 mb-2">
                                <label for="filterQ" class="mb-1 small font-weight-bold">Cari Lintas</label>
                                <input type="text" name="q" id="filterQ" class="form-control form-control-sm"
                                    value="{{ $q }}" placeholder="Kode atau nama lintas...">
                            </div>
                            <div class="col-md-3 mb-2 d-flex">
                                <button type="submit" class="btn btn-kai-primary btn-sm mr-1 flex-fill">
                                    <i class="fas fa-filter"></i> Filter
                                </button>
                                @if ($daopFilter !== '' || $q !== '')
                                    <a href="{{ route('master.daop-lintas') }}" class="btn btn-secondary btn-sm" title="Reset">
                                        <i class="fas fa-undo"></i>
                                    </a>
                                @endif
                            </div>
                        </div>
                    </form>

                    <div class="table-responsive">
                        <table class="table table-bordered table-striped table-sm mb-0">
                            <thead class="bg-light">
                                <tr>
                                    <th>Kode</th>
                                    <th>Nama Lintas</th>
                                    <th>Daop</th>
                                    <th>Tipe Jalur</th>
                                    <th class="text-right">Panjang (KM)</th>
                                    <th class="text-center">Stasiun</th>
                                    @if ($canManage)
                                        <th width="90" class="text-center">Aksi</th>
                                    @endif
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($lintasList as $lintas)
                                    <tr>
                                        <td><code>{{ $lintas->code }}</code></td>
                                        <td class="font-weight-bold">
                                            {{ $lintas->name }}
                                            @if (! $lintas->is_active)
                                                <span class="badge badge-secondary ml-1">Nonaktif</span>
                                            @endif
                                        </td>
                                        <td>{{ $lintas->daop->code ?? '-' }}</td>
                                        <td>{{ $lintas->trackTypeLabel() }}</td>
                                        <td class="text-right">{{ $lintas->length_km ? number_format((float) $lintas->length_km, 2) : '-' }}</td>
                                        <td class="text-center"><span class="badge badge-light border">{{ $lintas->stations_count }}</span></td>
                                        @if ($canManage)
                                            <td class="text-center">
                                                <div class="btn-group btn-group-sm">
                                                    <button type="button" class="btn btn-warning btn-edit-lintas"
                                                        data-url="{{ route('master.lintas.update', $lintas) }}"
                                                        data-daop-id="{{ $lintas->daop_id }}"
                                                        data-code="{{ $lintas->code }}"
                                                        data-name="{{ $lintas->name }}"
                                                        data-track-type="{{ $lintas->track_type }}"
                                                        data-length-km="{{ $lintas->length_km }}"
                                                        data-active="{{ $lintas->is_active ? '1' : '0' }}"
                                                        title="Edit">
                                                        <i class="fas fa-edit"></i>
                                                    </button>
                                                    @if ($lintas->stations_count === 0)
                                                        <button type="button" class="btn btn-danger btn-delete-item"
                                                            data-name="{{ $lintas->name }}"
                                                            data-form="delete-lintas-{{ $lintas->id }}"
                                                            title="Hapus">
                                                            <i class="fas fa-trash"></i>
                                                        </button>
                                                        <form id="delete-lintas-{{ $lintas->id }}" action="{{ route('master.lintas.destroy', $lintas) }}" method="POST" class="d-none">
                                                            @csrf
                                                            @method('DELETE')
                                                        </form>
                                                    @endif
                                                </div>
                                            </td>
                                        @endif
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="7" class="text-center text-muted py-3">Belum ada data lintas pelayanan.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    @if ($canManage)
        <!-- Modal Create Daop -->
        <div class="modal fade" id="createDaopModal" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog">
                <form action="{{ route('master.daop.store') }}" method="POST" class="modal-content">
                    @csrf
                    <div class="modal-header bg-kai-navy">
                        <h5 class="modal-title">Tambah Daop</h5>
                        <button type="button" class="close text-white" data-dismiss="modal"><span>&times;</span></button>
                    </div>
                    <div class="modal-body">
                        <div class="form-group">
                            <label>Kode Daop <span class="text-danger">*</span></label>
                            <input type="text" name="code" class="form-control" placeholder="contoh: DAOP 1" required>
                        </div>
                        <div class="form-group">
                            <label>Nama Daop <span class="text-danger">*</span></label>
                            <input type="text" name="name" class="form-control" placeholder="contoh: Daerah Operasi 1 Jakarta" required>
                        </div>
                        <div class="form-group">
                            <label>Kota Pusat / Kantor</label>
                            <input type="text" name="headquarters" class="form-control" placeholder="contoh: Jakarta">
                        </div>
                        <div class="form-group mb-0">
                            <label>Deskripsi</label>
                            <textarea name="description" class="form-control" rows="2"></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-kai-primary btn-sm">Simpan</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Modal Edit Daop -->
        <div class="modal fade" id="editDaopModal" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog">
                <form id="editDaopForm" method="POST" class="modal-content">
                    @csrf
                    @method('PUT')
                    <div class="modal-header bg-kai-navy">
                        <h5 class="modal-title">Edit Daop</h5>
                        <button type="button" class="close text-white" data-dismiss="modal"><span>&times;</span></button>
                    </div>
                    <div class="modal-body">
                        <div class="form-group">
                            <label>Kode Daop <span class="text-danger">*</span></label>
                            <input type="text" name="code" id="editDaopCode" class="form-control" required>
                        </div>
                        <div class="form-group">
                            <label>Nama Daop <span class="text-danger">*</span></label>
                            <input type="text" name="name" id="editDaopName" class="form-control" required>
                        </div>
                        <div class="form-group">
                            <label>Kota Pusat / Kantor</label>
                            <input type="text" name="headquarters" id="editDaopHq" class="form-control">
                        </div>
                        <div class="form-group">
                            <label>Deskripsi</label>
                            <textarea name="description" id="editDaopDesc" class="form-control" rows="2"></textarea>
                        </div>
                        <div class="custom-control custom-switch">
                            <input type="hidden" name="is_active" value="0">
                            <input type="checkbox" class="custom-control-input" id="editDaopActive" name="is_active" value="1">
                            <label class="custom-control-label" for="editDaopActive">Status Aktif</label>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-kai-orange btn-sm">Perbarui</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Modal Create Lintas -->
        <div class="modal fade" id="createLintasModal" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog">
                <form action="{{ route('master.lintas.store') }}" method="POST" class="modal-content">
                    @csrf
                    <div class="modal-header bg-kai-navy">
                        <h5 class="modal-title">Tambah Lintas Pelayanan</h5>
                        <button type="button" class="close text-white" data-dismiss="modal"><span>&times;</span></button>
                    </div>
                    <div class="modal-body">
                        <div class="form-group">
                            <label>Daop <span class="text-danger">*</span></label>
                            <select name="daop_id" class="form-control" required>
                                <option value="">-- Pilih Daop --</option>
                                @foreach ($daops as $daop)
                                    <option value="{{ $daop->id }}">{{ $daop->code }} - {{ $daop->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Kode Lintas <span class="text-danger">*</span></label>
                            <input type="text" name="code" class="form-control" placeholder="contoh: JAK-CKP" required>
                        </div>
                        <div class="form-group">
                            <label>Nama Lintas <span class="text-danger">*</span></label>
                            <input type="text" name="name" class="form-control" placeholder="contoh: Jakarta Kota - Cikampek" required>
                        </div>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group mb-0">
                                    <label>Tipe Jalur <span class="text-danger">*</span></label>
                                    <select name="track_type" class="form-control" required>
                                        @foreach ($trackTypes as $key => $label)
                                            <option value="{{ $key }}">{{ $label }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group mb-0">
                                    <label>Panjang (KM)</label>
                                    <input type="number" step="0.001" name="length_km" class="form-control" placeholder="84.500">
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-kai-primary btn-sm">Simpan</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Modal Edit Lintas -->
        <div class="modal fade" id="editLintasModal" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog">
                <form id="editLintasForm" method="POST" class="modal-content">
                    @csrf
                    @method('PUT')
                    <div class="modal-header bg-kai-navy">
                        <h5 class="modal-title">Edit Lintas Pelayanan</h5>
                        <button type="button" class="close text-white" data-dismiss="modal"><span>&times;</span></button>
                    </div>
                    <div class="modal-body">
                        <div class="form-group">
                            <label>Daop <span class="text-danger">*</span></label>
                            <select name="daop_id" id="editLintasDaop" class="form-control" required>
                                @foreach ($daops as $daop)
                                    <option value="{{ $daop->id }}">{{ $daop->code }} - {{ $daop->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Kode Lintas <span class="text-danger">*</span></label>
                            <input type="text" name="code" id="editLintasCode" class="form-control" required>
                        </div>
                        <div class="form-group">
                            <label>Nama Lintas <span class="text-danger">*</span></label>
                            <input type="text" name="name" id="editLintasName" class="form-control" required>
                        </div>
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label>Tipe Jalur <span class="text-danger">*</span></label>
                                <select name="track_type" id="editLintasTrack" class="form-control" required>
                                    @foreach ($trackTypes as $key => $label)
                                        <option value="{{ $key }}">{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label>Panjang (KM)</label>
                                <input type="number" step="0.001" name="length_km" id="editLintasKm" class="form-control">
                            </div>
                        </div>
                        <div class="custom-control custom-switch">
                            <input type="hidden" name="is_active" value="0">
                            <input type="checkbox" class="custom-control-input" id="editLintasActive" name="is_active" value="1">
                            <label class="custom-control-label" for="editLintasActive">Status Aktif</label>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-kai-orange btn-sm">Perbarui</button>
                    </div>
                </form>
            </div>
        </div>
    @endif
@endsection

@push('scripts')
<script>
    document.querySelectorAll('.btn-edit-daop').forEach(function (btn) {
        btn.addEventListener('click', function () {
            document.getElementById('editDaopForm').action = this.dataset.url;
            document.getElementById('editDaopCode').value = this.dataset.code;
            document.getElementById('editDaopName').value = this.dataset.name;
            document.getElementById('editDaopHq').value = this.dataset.headquarters || '';
            document.getElementById('editDaopDesc').value = this.dataset.description || '';
            document.getElementById('editDaopActive').checked = this.dataset.active === '1';
            $('#editDaopModal').modal('show');
        });
    });

    document.querySelectorAll('.btn-edit-lintas').forEach(function (btn) {
        btn.addEventListener('click', function () {
            document.getElementById('editLintasForm').action = this.dataset.url;
            document.getElementById('editLintasDaop').value = this.dataset.daopId;
            document.getElementById('editLintasCode').value = this.dataset.code;
            document.getElementById('editLintasName').value = this.dataset.name;
            document.getElementById('editLintasTrack').value = this.dataset.trackType;
            document.getElementById('editLintasKm').value = this.dataset.lengthKm || '';
            document.getElementById('editLintasActive').checked = this.dataset.active === '1';
            $('#editLintasModal').modal('show');
        });
    });

    document.querySelectorAll('.btn-delete-item').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const name = this.dataset.name;
            const formId = this.dataset.form;

            Swal.fire({
                title: 'Hapus Data?',
                text: 'Data "' + name + '" akan dihapus permanen.',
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

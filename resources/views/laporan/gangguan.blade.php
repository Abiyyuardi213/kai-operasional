@extends('layouts.app')

@section('title', 'Andil Keterlambatan & Gangguan | PT KAI Operasional')
@section('page_title', 'Log Gangguan & Andil Keterlambatan')

@php
    $canManage = auth()->user()?->role?->hasPermission('gangguan.manage') ?? false;
@endphp

@section('content')
    <!-- Andil Keterlambatan per Kategori -->
    <div class="row">
        @foreach ($delayByCategory as $key => $stat)
            <div class="col-lg-3 col-6">
                <div class="small-box {{ $key === 'PRASARANA' ? 'bg-kai-navy' : ($key === 'SARANA' ? 'bg-kai-orange' : ($key === 'OPERASIONAL' ? 'bg-info' : 'bg-secondary')) }}">
                    <div class="inner">
                        <h3>{{ $stat['minutes'] }} <small style="font-size: 1rem;">mnt</small></h3>
                        <p>{{ $stat['label'] }} ({{ $stat['count'] }} kejadian)</p>
                    </div>
                    <div class="icon"><i class="fas fa-exclamation-circle"></i></div>
                </div>
            </div>
        @endforeach
    </div>

    <!-- Tabel Log Gangguan -->
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h3 class="card-title font-weight-bold mb-0">
                <i class="fas fa-exclamation-triangle mr-2 text-warning"></i>Daftar Catatan Gangguan
            </h3>
            @if ($canManage)
                <button type="button" class="btn btn-kai-primary btn-sm ml-auto" data-toggle="modal" data-target="#createIncidentModal">
                    <i class="fas fa-plus mr-1"></i> Catat Gangguan
                </button>
            @endif
        </div>

        <div class="card-body">
            @if ($errors->any())
                <div class="alert alert-danger">{{ $errors->first() }}</div>
            @endif

            <form method="GET" action="{{ route('laporan.gangguan') }}" class="mb-3">
                <div class="row align-items-end">
                    <div class="col-md-2 col-sm-6 mb-2">
                        <label class="mb-1 small font-weight-bold">Dari Tanggal</label>
                        <input type="date" name="date_from" class="form-control form-control-sm" value="{{ $dateFrom }}">
                    </div>
                    <div class="col-md-2 col-sm-6 mb-2">
                        <label class="mb-1 small font-weight-bold">Sampai Tanggal</label>
                        <input type="date" name="date_to" class="form-control form-control-sm" value="{{ $dateTo }}">
                    </div>
                    <div class="col-md-2 col-sm-6 mb-2">
                        <label class="mb-1 small font-weight-bold">Kategori Andil</label>
                        <select name="category" class="form-control form-control-sm">
                            <option value="">Semua</option>
                            @foreach ($categories as $key => $label)
                                <option value="{{ $key }}" {{ $category === $key ? 'selected' : '' }}>{{ $key }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-2 col-sm-6 mb-2">
                        <label class="mb-1 small font-weight-bold">Status</label>
                        <select name="status" class="form-control form-control-sm">
                            <option value="">Semua</option>
                            @foreach ($statuses as $key => $label)
                                <option value="{{ $key }}" {{ $status === $key ? 'selected' : '' }}>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-2 col-sm-6 mb-2">
                        <label class="mb-1 small font-weight-bold">Cari KA / Stasiun</label>
                        <input type="text" name="q" class="form-control form-control-sm" value="{{ $q }}" placeholder="Judul, KA, Stasiun...">
                    </div>
                    <div class="col-md-2 col-sm-6 mb-2 d-flex">
                        <button type="submit" class="btn btn-kai-primary btn-sm mr-1 flex-fill">
                            <i class="fas fa-filter"></i> Filter
                        </button>
                        <a href="{{ route('laporan.gangguan') }}" class="btn btn-secondary btn-sm" title="Reset"><i class="fas fa-undo"></i></a>
                    </div>
                </div>
            </form>

            <div class="table-responsive">
                <table class="table table-bordered table-striped table-hover mb-0">
                    <thead class="bg-light">
                        <tr>
                            <th>Tanggal</th>
                            <th>Kereta Api</th>
                            <th>Stasiun</th>
                            <th>Kategori</th>
                            <th>Kejadian / Penyebab</th>
                            <th class="text-center">Andil (Mnt)</th>
                            <th class="text-center">Status</th>
                            @if ($canManage)
                                <th width="110" class="text-center">Aksi</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($incidents as $inc)
                            <tr>
                                <td>{{ $inc->incident_date->format('d/m/Y') }}</td>
                                <td>
                                    <strong>KA {{ $inc->train->train_number }}</strong>
                                    <small class="d-block text-muted">{{ $inc->train->train_name }}</small>
                                </td>
                                <td><span class="badge badge-dark">{{ $inc->station_code ?? '-' }}</span></td>
                                <td><span class="badge badge-info">{{ $inc->category }}</span></td>
                                <td>
                                    <strong>{{ $inc->title }}</strong>
                                    @if ($inc->description)
                                        <small class="d-block text-muted">{{ $inc->description }}</small>
                                    @endif
                                </td>
                                <td class="text-center"><span class="badge badge-danger">+{{ $inc->delay_minutes }} mnt</span></td>
                                <td class="text-center">
                                    <span class="badge {{ $inc->status === 'RESOLVED' ? 'badge-success' : 'badge-warning' }}">
                                        {{ $inc->statusLabel() }}
                                    </span>
                                </td>
                                @if ($canManage)
                                    <td class="text-center">
                                        <div class="btn-group btn-group-sm">
                                            @if ($inc->status !== 'RESOLVED')
                                                <form action="{{ route('laporan.gangguan.resolve', $inc) }}" method="POST" class="d-inline">
                                                    @csrf
                                                    @method('PATCH')
                                                    <button type="submit" class="btn btn-success btn-sm" title="Tandai Selesai">
                                                        <i class="fas fa-check"></i>
                                                    </button>
                                                </form>
                                            @endif
                                            <button type="button" class="btn btn-danger btn-delete-inc"
                                                data-name="{{ $inc->title }}"
                                                data-form="del-inc-{{ $inc->id }}"
                                                title="Hapus">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                            <form id="del-inc-{{ $inc->id }}" action="{{ route('laporan.gangguan.destroy', $inc) }}" method="POST" class="d-none">
                                                @csrf
                                                @method('DELETE')
                                            </form>
                                        </div>
                                    </td>
                                @endif
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="text-center text-muted py-4">Belum ada catatan gangguan pada periode ini.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($incidents->hasPages())
                <div class="mt-3 d-flex justify-content-end">
                    {{ $incidents->links('pagination::bootstrap-4') }}
                </div>
            @endif
        </div>
    </div>

    @if ($canManage)
        <div class="modal fade" id="createIncidentModal" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-lg">
                <form action="{{ route('laporan.gangguan.store') }}" method="POST" class="modal-content">
                    @csrf
                    <div class="modal-header bg-kai-navy">
                        <h5 class="modal-title">Catat Gangguan &amp; Andil Keterlambatan</h5>
                        <button type="button" class="close text-white" data-dismiss="modal"><span>&times;</span></button>
                    </div>
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Kereta Api <span class="text-danger">*</span></label>
                                    <select name="train_id" class="form-control" required>
                                        <option value="">-- Pilih KA --</option>
                                        @foreach ($trains as $tr)
                                            <option value="{{ $tr->id }}">KA {{ $tr->train_number }} - {{ $tr->train_name }} ({{ $tr->relation }})</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label>Tanggal <span class="text-danger">*</span></label>
                                    <input type="date" name="incident_date" class="form-control" value="{{ now()->toDateString() }}" required>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label>Kode Stasiun</label>
                                    <input type="text" name="station_code" class="form-control text-uppercase" placeholder="contoh: CKP" maxlength="10">
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Kategori Andil <span class="text-danger">*</span></label>
                                    <select name="category" class="form-control" required>
                                        @foreach ($categories as $key => $label)
                                            <option value="{{ $key }}">{{ $label }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Andil Keterlambatan (Menit) <span class="text-danger">*</span></label>
                                    <input type="number" name="delay_minutes" class="form-control" min="0" max="1440" value="0" required>
                                </div>
                            </div>
                        </div>

                        <div class="form-group">
                            <label>Judul / Ringkasan Gangguan <span class="text-danger">*</span></label>
                            <input type="text" name="title" class="form-control" placeholder="contoh: Gangguan persinyalan blok Cikampek" required>
                        </div>

                        <div class="form-group mb-0">
                            <label>Keterangan Detail</label>
                            <textarea name="description" class="form-control" rows="2" placeholder="Kronologi singkat dan tindak lanjut..."></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-kai-primary btn-sm">Simpan Catatan</button>
                    </div>
                </form>
            </div>
        </div>
    @endif
@endsection

@push('scripts')
<script>
    document.querySelectorAll('.btn-delete-inc').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const name = this.dataset.name;
            const formId = this.dataset.form;

            Swal.fire({
                title: 'Hapus Catatan?',
                text: 'Catatan "' + name + '" akan dihapus permanen.',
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

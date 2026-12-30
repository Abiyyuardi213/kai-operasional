@extends('layouts.app')

@section('title', 'Master GAPEKA & Jadwal KA | PT KAI Operasional')
@section('page_title', 'Master KA & Jadwal GAPEKA')

@php
    $canImport = auth()->user()?->role?->hasPermission('gapeka.import') ?? false;
    $canManage = auth()->user()?->role?->hasPermission('master.manage') ?? false;
@endphp

@section('content')
    <!-- Versi GAPEKA -->
    <div class="card mb-3">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h3 class="card-title font-weight-bold mb-0">
                <i class="fas fa-code-branch mr-2 text-primary"></i>Versi GAPEKA Tersedia
            </h3>
            @if ($canImport)
                <a href="{{ route('master.gapeka-import') }}" class="btn btn-kai-orange btn-sm ml-auto">
                    <i class="fas fa-file-import mr-1"></i> Import GAPEKA DJKA
                </a>
            @endif
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-sm table-bordered mb-0">
                    <thead class="bg-light">
                        <tr>
                            <th>Kode Versi</th>
                            <th>Nama GAPEKA</th>
                            <th>Nomor SK</th>
                            <th>Berlaku Mulai</th>
                            <th class="text-center">Jumlah KA</th>
                            <th class="text-center">Status</th>
                            @if ($canManage)
                                <th width="130" class="text-center">Aksi</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($versions as $ver)
                            <tr>
                                <td><code>{{ $ver->code }}</code></td>
                                <td class="font-weight-bold">{{ $ver->name }}</td>
                                <td>{{ $ver->decree_number ?? '-' }}</td>
                                <td>{{ $ver->effective_date ? $ver->effective_date->format('d M Y') : '-' }}</td>
                                <td class="text-center"><span class="badge badge-info">{{ number_format($ver->trains_count) }} KA</span></td>
                                <td class="text-center">
                                    @if ($ver->is_active)
                                        <span class="badge badge-success">Aktif</span>
                                    @else
                                        <span class="badge badge-secondary">Arsip</span>
                                    @endif
                                </td>
                                @if ($canManage)
                                    <td class="text-center">
                                        @if (! $ver->is_active)
                                            <form action="{{ route('master.gapeka.activate', $ver) }}" method="POST" class="d-inline">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" class="btn btn-kai-primary btn-xs">Aktifkan</button>
                                            </form>
                                        @else
                                            <span class="text-muted small">-</span>
                                        @endif
                                    </td>
                                @endif
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="text-center text-muted py-3">
                                    Belum ada versi GAPEKA. Silakan lakukan <strong>Import GAPEKA DJKA</strong> terlebih dahulu.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Daftar Kereta Api -->
    <div class="card">
        <div class="card-header">
            <h3 class="card-title font-weight-bold mb-0">
                <i class="fas fa-train mr-2 text-primary"></i>Daftar Perjalanan Kereta Api
            </h3>
        </div>
        <div class="card-body">
            <form method="GET" action="{{ route('master.gapeka') }}" class="mb-3">
                <div class="row align-items-end">
                    <div class="col-md-3 col-sm-6 mb-2">
                        <label for="filterVersion" class="mb-1 small font-weight-bold">Versi GAPEKA</label>
                        <select name="gapeka_version_id" id="filterVersion" class="form-control form-control-sm">
                            <option value="">Semua Versi</option>
                            @foreach ($versions as $ver)
                                <option value="{{ $ver->id }}" {{ (string) $versionId === (string) $ver->id ? 'selected' : '' }}>
                                    {{ $ver->code }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3 col-sm-6 mb-2">
                        <label for="filterCategory" class="mb-1 small font-weight-bold">Kategori Layanan</label>
                        <select name="category" id="filterCategory" class="form-control form-control-sm">
                            <option value="">Semua Kategori</option>
                            @foreach ($categories as $key => $label)
                                <option value="{{ $key }}" {{ $category === $key ? 'selected' : '' }}>
                                    {{ $label }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4 col-sm-8 mb-2">
                        <label for="filterQ" class="mb-1 small font-weight-bold">Cari Nomor KA / Nama KA / Relasi</label>
                        <input type="text" name="q" id="filterQ" class="form-control form-control-sm"
                            value="{{ $q }}" placeholder="contoh: 1, Anggrek, SBI - GMR...">
                    </div>
                    <div class="col-md-2 col-sm-4 mb-2 d-flex">
                        <button type="submit" class="btn btn-kai-primary btn-sm mr-1 flex-fill">
                            <i class="fas fa-filter"></i> Filter
                        </button>
                        @if ($category !== '' || $q !== '')
                            <a href="{{ route('master.gapeka', ['gapeka_version_id' => $versionId]) }}" class="btn btn-secondary btn-sm" title="Reset">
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
                            <th width="90">No. KA</th>
                            <th>Nama Kereta Api</th>
                            <th>Kategori</th>
                            <th>Relasi</th>
                            <th class="text-center">Lintas Stasiun</th>
                            <th width="100" class="text-center">Jadwal</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($trains as $train)
                            <tr>
                                <td><span class="badge badge-dark">{{ $train->train_number }}</span></td>
                                <td class="font-weight-bold">{{ $train->train_name }}</td>
                                <td>
                                    <span class="badge {{ $train->category === 'BARANG' ? 'badge-warning' : 'badge-primary' }}">
                                        {{ $train->category }}
                                    </span>
                                </td>
                                <td><code>{{ $train->relation ?? '-' }}</code></td>
                                <td class="text-center"><span class="badge badge-light border">{{ $train->schedules_count }} Stasiun</span></td>
                                <td class="text-center">
                                    <a href="{{ route('master.gapeka.show', $train) }}" class="btn btn-info btn-xs">
                                        <i class="fas fa-clock mr-1"></i> Detail DW
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center text-muted py-4">
                                    Belum ada data perjalanan KA pada filter ini.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($trains->hasPages())
                <div class="mt-3 d-flex justify-content-end">
                    {{ $trains->links('pagination::bootstrap-4') }}
                </div>
            @endif
        </div>
    </div>
@endsection

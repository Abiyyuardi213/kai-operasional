@extends('layouts.app')

@section('title', 'Detail Peran | PT KAI Operasional')
@section('page_title', 'Detail Peran: ' . $role->display_name)

@section('content')
    <div class="row">
        <div class="col-md-5">
            <div class="card">
                <div class="card-header bg-kai-navy">
                    <h3 class="card-title mb-0"><i class="fas fa-user-shield mr-2"></i>Informasi Peran</h3>
                </div>
                <div class="card-body">
                    <table class="table table-sm table-borderless mb-0">
                        <tr>
                            <th width="140">Nama Tampilan</th>
                            <td>: <strong>{{ $role->display_name }}</strong></td>
                        </tr>
                        <tr>
                            <th>Kode Peran</th>
                            <td>: <code>{{ $role->role_name }}</code></td>
                        </tr>
                        <tr>
                            <th>Status</th>
                            <td>:
                                @if ($role->is_active)
                                    <span class="badge badge-success">Aktif</span>
                                @else
                                    <span class="badge badge-secondary">Nonaktif</span>
                                @endif
                            </td>
                        </tr>
                        <tr>
                            <th>Panel Admin</th>
                            <td>: {{ $role->is_admin_panel ? 'Ya' : 'Tidak' }}</td>
                        </tr>
                        <tr>
                            <th>Jumlah Pengguna</th>
                            <td>: {{ $role->users_count }} Pengguna</td>
                        </tr>
                        <tr>
                            <th>Deskripsi</th>
                            <td>: {{ $role->description ?: '-' }}</td>
                        </tr>
                    </table>
                </div>
                <div class="card-footer">
                    <div class="d-flex justify-content-between align-items-center">
                        <a href="{{ route('admin.roles.index') }}" class="btn btn-secondary btn-sm">
                            <i class="fas fa-arrow-left mr-1"></i> Kembali
                        </a>
                        <a href="{{ route('admin.roles.edit', $role) }}" class="btn btn-warning btn-sm">
                            <i class="fas fa-edit mr-1"></i> Edit Peran
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-7">
            <div class="card mb-3">
                <div class="card-header">
                    <h3 class="card-title font-weight-bold mb-0"><i class="fas fa-key mr-2 text-primary"></i>Hak Akses Modul</h3>
                </div>
                <div class="card-body">
                    <div class="row">
                        @foreach ($availablePermissions as $key => $label)
                            <div class="col-md-6 mb-2">
                                @if ($role->hasPermission($key))
                                    <i class="fas fa-check-circle text-success mr-1"></i>
                                @else
                                    <i class="fas fa-times-circle text-muted mr-1"></i>
                                @endif
                                <span class="{{ $role->hasPermission($key) ? 'font-weight-bold' : 'text-muted' }}">
                                    {{ $label }}
                                </span>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-header">
                    <h3 class="card-title font-weight-bold mb-0"><i class="fas fa-users mr-2 text-primary"></i>Pengguna dengan Peran Ini</h3>
                </div>
                <div class="card-body p-0">
                    <table class="table table-sm table-striped mb-0">
                        <thead>
                            <tr>
                                <th>Nama</th>
                                <th>Username</th>
                                <th>Daop</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($role->users as $user)
                                <tr>
                                    <td>{{ $user->name }}</td>
                                    <td><code>{{ $user->username ?? $user->email }}</code></td>
                                    <td>{{ $user->daop_code ?? '-' }}</td>
                                    <td>
                                        <span class="badge {{ $user->is_active ? 'badge-success' : 'badge-secondary' }}">
                                            {{ $user->is_active ? 'Aktif' : 'Nonaktif' }}
                                        </span>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="text-center text-muted py-3">Belum ada pengguna pada peran ini.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@endsection

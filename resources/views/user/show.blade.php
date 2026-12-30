@extends('layouts.app')

@section('title', 'Detail Pengguna | PT KAI Operasional')
@section('page_title', 'Detail Pengguna: ' . $user->name)

@section('content')
    <div class="row">
        <div class="col-md-5">
            <div class="card">
                <div class="card-header bg-kai-navy">
                    <h3 class="card-title mb-0"><i class="fas fa-id-card mr-2"></i>Profil Akun</h3>
                </div>
                <div class="card-body">
                    <table class="table table-sm table-borderless mb-0">
                        <tr>
                            <th width="140">Nama Lengkap</th>
                            <td>: <strong>{{ $user->name }}</strong></td>
                        </tr>
                        <tr>
                            <th>Username / NIPP</th>
                            <td>: <code>{{ $user->username ?? '-' }}</code></td>
                        </tr>
                        <tr>
                            <th>Email</th>
                            <td>: {{ $user->email }}</td>
                        </tr>
                        <tr>
                            <th>Peran</th>
                            <td>:
                                @if ($user->role)
                                    <span class="badge badge-primary">{{ $user->role->display_name }}</span>
                                @else
                                    <span class="badge badge-secondary">Belum diatur</span>
                                @endif
                            </td>
                        </tr>
                        <tr>
                            <th>Wilayah / Daop</th>
                            <td>: {{ $user->daopLabel() }}</td>
                        </tr>
                        <tr>
                            <th>Status Akun</th>
                            <td>:
                                @if ($user->is_active)
                                    <span class="badge badge-success">Aktif</span>
                                @else
                                    <span class="badge badge-secondary">Nonaktif</span>
                                @endif
                            </td>
                        </tr>
                    </table>
                </div>
                <div class="card-footer">
                    <div class="d-flex justify-content-between align-items-center">
                        <a href="{{ route('admin.users.index') }}" class="btn btn-secondary btn-sm">
                            <i class="fas fa-arrow-left mr-1"></i> Kembali
                        </a>
                        <a href="{{ route('admin.users.edit', $user) }}" class="btn btn-warning btn-sm">
                            <i class="fas fa-edit mr-1"></i> Edit Pengguna
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-7">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title font-weight-bold mb-0">
                        <i class="fas fa-key mr-2 text-primary"></i>Hak Akses dari Peran
                    </h3>
                </div>
                <div class="card-body">
                    @if ($user->role)
                        <div class="row">
                            @foreach ($availablePermissions as $key => $label)
                                <div class="col-md-6 mb-2">
                                    @if ($user->role->hasPermission($key))
                                        <i class="fas fa-check-circle text-success mr-1"></i>
                                    @else
                                        <i class="fas fa-times-circle text-muted mr-1"></i>
                                    @endif
                                    <span class="{{ $user->role->hasPermission($key) ? 'font-weight-bold' : 'text-muted' }}">
                                        {{ $label }}
                                    </span>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <p class="text-muted mb-0">Pengguna ini belum memiliki peran yang ditetapkan.</p>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection

@extends('layouts.app')

@section('title', 'Manajemen Peran | PT KAI Operasional')
@section('page_title', 'Manajemen Peran & Hak Akses')

@push('styles')
<style>
    .toggle-status {
        width: 48px;
        height: 24px;
        appearance: none;
        background: #d2d6de;
        border-radius: 12px;
        position: relative;
        cursor: pointer;
        transition: background 0.25s ease;
        vertical-align: middle;
    }

    .toggle-status:checked {
        background: #28a745;
    }

    .toggle-status:disabled {
        opacity: 0.6;
        cursor: not-allowed;
    }

    .toggle-status::before {
        content: "";
        position: absolute;
        top: 3px;
        left: 3px;
        width: 18px;
        height: 18px;
        background: #fff;
        border-radius: 50%;
        transition: transform 0.25s ease;
    }

    .toggle-status:checked::before {
        transform: translateX(24px);
    }
</style>
@endpush

@section('content')
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h3 class="card-title font-weight-bold mb-0">
                <i class="fas fa-user-shield mr-2 text-primary"></i>Daftar Peran Operasional
            </h3>
            <a href="{{ route('admin.roles.create') }}" class="btn btn-kai-primary btn-sm ml-auto">
                <i class="fas fa-plus mr-1"></i> Tambah Peran
            </a>
        </div>

        <div class="card-body">
            @if ($errors->any())
                <div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>
            @endif

            <form method="GET" action="{{ route('admin.roles.index') }}" class="mb-3">
                <div class="row align-items-end">
                    <div class="col-md-3 col-sm-6 mb-2">
                        <label for="filterStatus" class="mb-1 small font-weight-bold">Status Peran</label>
                        <select name="status" id="filterStatus" class="form-control form-control-sm">
                            <option value="">Semua Status</option>
                            <option value="1" {{ $status === '1' ? 'selected' : '' }}>Aktif</option>
                            <option value="0" {{ $status === '0' ? 'selected' : '' }}>Nonaktif</option>
                        </select>
                    </div>
                    <div class="col-md-3 col-sm-6 mb-2">
                        <label for="filterPenggunaan" class="mb-1 small font-weight-bold">Penggunaan Pengguna</label>
                        <select name="penggunaan" id="filterPenggunaan" class="form-control form-control-sm">
                            <option value="">Semua Peran</option>
                            <option value="digunakan" {{ $penggunaan === 'digunakan' ? 'selected' : '' }}>Digunakan Pengguna</option>
                            <option value="belum" {{ $penggunaan === 'belum' ? 'selected' : '' }}>Belum Digunakan</option>
                        </select>
                    </div>
                    <div class="col-md-4 col-sm-8 mb-2">
                        <label for="filterQ" class="mb-1 small font-weight-bold">Cari Peran / Deskripsi</label>
                        <input type="text" name="q" id="filterQ" class="form-control form-control-sm"
                            value="{{ $q }}" placeholder="Contoh: pusat_operasi, PPKA...">
                    </div>
                    <div class="col-md-2 col-sm-4 mb-2 d-flex">
                        <button type="submit" class="btn btn-kai-primary btn-sm mr-1 flex-fill">
                            <i class="fas fa-filter"></i> Filter
                        </button>
                        @if ($status !== '' || $penggunaan !== '' || $q !== '')
                            <a href="{{ route('admin.roles.index') }}" class="btn btn-secondary btn-sm" title="Reset Filter">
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
                            <th>Nama Peran</th>
                            <th>Kode</th>
                            <th>Deskripsi</th>
                            <th class="text-center">Panel Admin</th>
                            <th class="text-center">Hak Akses</th>
                            <th class="text-center">Pengguna</th>
                            <th class="text-center">Status</th>
                            <th width="140" class="text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($roles as $index => $role)
                            <tr>
                                <td class="text-center">{{ $index + 1 }}</td>
                                <td class="font-weight-bold">
                                    {{ $role->display_name }}
                                    @if ($role->isSuperAdmin())
                                        <span class="badge badge-warning ml-1">Sistem</span>
                                    @endif
                                </td>
                                <td><code>{{ $role->role_name }}</code></td>
                                <td>{{ $role->description ?: '-' }}</td>
                                <td class="text-center">
                                    @if ($role->is_admin_panel)
                                        <span class="badge badge-primary">Ya</span>
                                    @else
                                        <span class="badge badge-secondary">Tidak</span>
                                    @endif
                                </td>
                                <td class="text-center">
                                    <span class="badge badge-info">
                                        {{ $role->isSuperAdmin() ? count(\App\Models\Role::AVAILABLE_PERMISSIONS) : count($role->permissions ?? []) }} Modul
                                    </span>
                                </td>
                                <td class="text-center">
                                    <span class="badge badge-light border">{{ $role->users_count }} User</span>
                                </td>
                                <td class="text-center">
                                    <input type="checkbox"
                                        class="toggle-status"
                                        data-url="{{ route('admin.roles.toggle-status', $role) }}"
                                        {{ $role->is_active ? 'checked' : '' }}
                                        {{ $role->isSuperAdmin() || $role->id === auth()->user()->role_id ? 'disabled' : '' }}
                                        aria-label="Toggle status {{ $role->display_name }}">
                                </td>
                                <td class="text-center">
                                    <div class="btn-group btn-group-sm">
                                        <a href="{{ route('admin.roles.show', $role) }}" class="btn btn-info" title="Detail">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                        <a href="{{ route('admin.roles.edit', $role) }}" class="btn btn-warning" title="Edit">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        @if (! $role->isSuperAdmin() && $role->id !== auth()->user()->role_id && $role->users_count === 0)
                                            <button type="button" class="btn btn-danger btn-delete-role"
                                                data-name="{{ $role->display_name }}"
                                                data-form="delete-role-{{ $role->id }}"
                                                title="Hapus">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                            <form id="delete-role-{{ $role->id }}" action="{{ route('admin.roles.destroy', $role) }}" method="POST" class="d-none">
                                                @csrf
                                                @method('DELETE')
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="text-center text-muted py-4">
                                    Tidak ada data peran yang sesuai dengan filter.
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
    document.querySelectorAll('.toggle-status').forEach(function (checkbox) {
        checkbox.addEventListener('change', function () {
            const url = this.dataset.url;
            const checked = this.checked;
            const el = this;

            fetch(url, {
                method: 'PATCH',
                headers: {
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    'Accept': 'application/json',
                    'Content-Type': 'application/json'
                }
            })
            .then(async (res) => {
                const data = await res.json();
                if (!res.ok) {
                    throw new Error(data.message || 'Gagal mengubah status peran.');
                }
                Toast.fire({ icon: 'success', title: data.message });
            })
            .catch((err) => {
                el.checked = !checked;
                Toast.fire({ icon: 'error', title: err.message });
            });
        });
    });

    document.querySelectorAll('.btn-delete-role').forEach(function (button) {
        button.addEventListener('click', function () {
            const roleName = this.dataset.name;
            const formId = this.dataset.form;

            Swal.fire({
                title: 'Hapus Peran?',
                text: 'Peran "' + roleName + '" akan dihapus permanen.',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#0B2E6F',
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

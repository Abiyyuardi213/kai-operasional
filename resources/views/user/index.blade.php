@extends('layouts.app')

@section('title', 'Manajemen Pengguna | PT KAI Operasional')
@section('page_title', 'Manajemen Pengguna Sistem')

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
                <i class="fas fa-users mr-2 text-primary"></i>Daftar Pengguna Operasional
            </h3>
            <a href="{{ route('admin.users.create') }}" class="btn btn-kai-primary btn-sm ml-auto">
                <i class="fas fa-user-plus mr-1"></i> Tambah Pengguna
            </a>
        </div>

        <div class="card-body">
            @if ($errors->any())
                <div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>
            @endif

            <form method="GET" action="{{ route('admin.users.index') }}" class="mb-3">
                <div class="row align-items-end">
                    <div class="col-md-2 col-sm-6 mb-2">
                        <label for="filterRole" class="mb-1 small font-weight-bold">Peran</label>
                        <select name="role_id" id="filterRole" class="form-control form-control-sm">
                            <option value="">Semua Peran</option>
                            @foreach ($roles as $role)
                                <option value="{{ $role->id }}" {{ (string) $roleId === (string) $role->id ? 'selected' : '' }}>
                                    {{ $role->display_name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3 col-sm-6 mb-2">
                        <label for="filterDaop" class="mb-1 small font-weight-bold">Wilayah / Daop</label>
                        <select name="daop_code" id="filterDaop" class="form-control form-control-sm">
                            <option value="">Semua Daop</option>
                            @foreach ($daopOptions as $code => $label)
                                <option value="{{ $code }}" {{ $daopCode === $code ? 'selected' : '' }}>
                                    {{ $code }} - {{ $label }}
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
                        <label for="filterQ" class="mb-1 small font-weight-bold">Cari Nama / Username / Email</label>
                        <input type="text" name="q" id="filterQ" class="form-control form-control-sm"
                            value="{{ $q }}" placeholder="Cari pengguna...">
                    </div>
                    <div class="col-md-2 col-sm-12 mb-2 d-flex">
                        <button type="submit" class="btn btn-kai-primary btn-sm mr-1 flex-fill">
                            <i class="fas fa-filter"></i> Filter
                        </button>
                        @if ($roleId !== '' || $daopCode !== '' || $status !== '' || $q !== '')
                            <a href="{{ route('admin.users.index') }}" class="btn btn-secondary btn-sm" title="Reset Filter">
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
                            <th>Nama Lengkap</th>
                            <th>Username</th>
                            <th>Email</th>
                            <th>Peran</th>
                            <th>Wilayah / Daop</th>
                            <th class="text-center">Status</th>
                            <th width="140" class="text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($users as $index => $user)
                            <tr>
                                <td class="text-center">{{ $index + 1 }}</td>
                                <td class="font-weight-bold">
                                    {{ $user->name }}
                                    @if ($user->id === auth()->id())
                                        <span class="badge badge-info ml-1">Anda</span>
                                    @endif
                                </td>
                                <td><code>{{ $user->username ?? '-' }}</code></td>
                                <td>{{ $user->email }}</td>
                                <td>
                                    @if ($user->role)
                                        <span class="badge badge-primary">{{ $user->role->display_name }}</span>
                                    @else
                                        <span class="badge badge-secondary">Belum diatur</span>
                                    @endif
                                </td>
                                <td>{{ $user->daop_code ?? '-' }}</td>
                                <td class="text-center">
                                    <input type="checkbox"
                                        class="toggle-status"
                                        data-url="{{ route('admin.users.toggle-status', $user) }}"
                                        {{ $user->is_active ? 'checked' : '' }}
                                        {{ $user->id === auth()->id() ? 'disabled' : '' }}
                                        aria-label="Toggle status {{ $user->name }}">
                                </td>
                                <td class="text-center">
                                    <div class="btn-group btn-group-sm">
                                        <a href="{{ route('admin.users.show', $user) }}" class="btn btn-info" title="Detail">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                        <a href="{{ route('admin.users.edit', $user) }}" class="btn btn-warning" title="Edit">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        @if ($user->id !== auth()->id())
                                            <button type="button" class="btn btn-danger btn-delete-user"
                                                data-name="{{ $user->name }}"
                                                data-form="delete-user-{{ $user->id }}"
                                                title="Hapus">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                            <form id="delete-user-{{ $user->id }}" action="{{ route('admin.users.destroy', $user) }}" method="POST" class="d-none">
                                                @csrf
                                                @method('DELETE')
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="text-center text-muted py-4">
                                    Tidak ada data pengguna yang sesuai dengan filter.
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
                    throw new Error(data.message || 'Gagal mengubah status pengguna.');
                }
                Toast.fire({ icon: 'success', title: data.message });
            })
            .catch((err) => {
                el.checked = !checked;
                Toast.fire({ icon: 'error', title: err.message });
            });
        });
    });

    document.querySelectorAll('.btn-delete-user').forEach(function (button) {
        button.addEventListener('click', function () {
            const userName = this.dataset.name;
            const formId = this.dataset.form;

            Swal.fire({
                title: 'Hapus Pengguna?',
                text: 'Akun "' + userName + '" akan dihapus permanen.',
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

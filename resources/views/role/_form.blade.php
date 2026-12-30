@php
    $isEdit = isset($role);
    $isSuperAdmin = $isEdit && $role->isSuperAdmin();
    $selectedPermissions = old('permissions', $isEdit ? ($role->permissions ?? []) : []);
@endphp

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
    <div class="col-md-6">
        <div class="form-group">
            <label for="role_name">Kode Peran <span class="text-danger">*</span></label>
            <input type="text" name="role_name" id="role_name"
                class="form-control @error('role_name') is-invalid @enderror"
                value="{{ old('role_name', $role->role_name ?? '') }}"
                placeholder="contoh: pengendali_daop"
                {{ $isSuperAdmin ? 'readonly' : 'required' }}>
            <small class="form-text text-muted">Gunakan huruf kecil, angka, atau underscore/strip (tanpa spasi).</small>
        </div>
    </div>

    <div class="col-md-6">
        <div class="form-group">
            <label for="display_name">Nama Tampilan <span class="text-danger">*</span></label>
            <input type="text" name="display_name" id="display_name"
                class="form-control @error('display_name') is-invalid @enderror"
                value="{{ old('display_name', $role->display_name ?? '') }}"
                placeholder="contoh: Pengendali Daop" required>
        </div>
    </div>
</div>

<div class="form-group">
    <label for="description">Deskripsi Peran</label>
    <textarea name="description" id="description" rows="2"
        class="form-control @error('description') is-invalid @enderror"
        placeholder="Jelaskan tanggung jawab peran ini dalam operasional KA...">{{ old('description', $role->description ?? '') }}</textarea>
</div>

<div class="row mb-3">
    <div class="col-md-6">
        <div class="custom-control custom-switch">
            <input type="hidden" name="is_admin_panel" value="0">
            <input type="checkbox" class="custom-control-input" id="is_admin_panel" name="is_admin_panel" value="1"
                {{ old('is_admin_panel', $role->is_admin_panel ?? false) ? 'checked' : '' }}
                {{ $isSuperAdmin ? 'disabled' : '' }}>
            @if ($isSuperAdmin)
                <input type="hidden" name="is_admin_panel" value="1">
            @endif
            <label class="custom-control-label font-weight-bold" for="is_admin_panel">
                Akses Menu Administrasi
            </label>
            <small class="d-block text-muted">Mengizinkan peran ini mengakses menu Manajemen Pengguna &amp; Peran.</small>
        </div>
    </div>

    <div class="col-md-6">
        <div class="custom-control custom-switch">
            <input type="hidden" name="is_active" value="0">
            <input type="checkbox" class="custom-control-input" id="is_active" name="is_active" value="1"
                {{ old('is_active', $role->is_active ?? true) ? 'checked' : '' }}
                {{ $isSuperAdmin ? 'disabled' : '' }}>
            @if ($isSuperAdmin)
                <input type="hidden" name="is_active" value="1">
            @endif
            <label class="custom-control-label font-weight-bold" for="is_active">
                Status Peran Aktif
            </label>
            <small class="d-block text-muted">Nonaktifkan jika peran tidak digunakan sementara.</small>
        </div>
    </div>
</div>

<div class="form-group">
    <label class="d-block font-weight-bold mb-2">Hak Akses Modul Operasional</label>
    <div class="row">
        @foreach ($availablePermissions as $key => $label)
            <div class="col-md-6 mb-2">
                <div class="custom-control custom-checkbox">
                    <input type="checkbox" class="custom-control-input"
                        id="perm_{{ str_replace('.', '_', $key) }}"
                        name="permissions[]"
                        value="{{ $key }}"
                        {{ $isSuperAdmin || in_array($key, $selectedPermissions, true) ? 'checked' : '' }}
                        {{ $isSuperAdmin ? 'disabled' : '' }}>
                    <label class="custom-control-label" for="perm_{{ str_replace('.', '_', $key) }}">
                        {{ $label }}
                        <small class="text-muted d-block"><code>{{ $key }}</code></small>
                    </label>
                </div>
            </div>
        @endforeach
    </div>
</div>

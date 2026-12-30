@php
    $isEdit = isset($user);
    $isSelf = $isEdit && $user->id === auth()->id();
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
            <label for="name">Nama Lengkap <span class="text-danger">*</span></label>
            <input type="text" name="name" id="name"
                class="form-control @error('name') is-invalid @enderror"
                value="{{ old('name', $user->name ?? '') }}"
                placeholder="Nama lengkap petugas" required>
        </div>
    </div>

    <div class="col-md-6">
        <div class="form-group">
            <label for="username">Username / NIPP <span class="text-danger">*</span></label>
            <input type="text" name="username" id="username"
                class="form-control @error('username') is-invalid @enderror"
                value="{{ old('username', $user->username ?? '') }}"
                placeholder="contoh: ppka_gmr" required>
            <small class="form-text text-muted">Digunakan untuk login (huruf kecil, angka, strip, atau underscore).</small>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-6">
        <div class="form-group">
            <label for="email">Email <span class="text-danger">*</span></label>
            <input type="email" name="email" id="email"
                class="form-control @error('email') is-invalid @enderror"
                value="{{ old('email', $user->email ?? '') }}"
                placeholder="contoh: petugas@kai.id" required>
        </div>
    </div>

    <div class="col-md-3">
        <div class="form-group">
            <label for="role_id">Peran <span class="text-danger">*</span></label>
            <select name="role_id" id="role_id" class="form-control @error('role_id') is-invalid @enderror" required>
                <option value="">-- Pilih Peran --</option>
                @foreach ($roles as $role)
                    <option value="{{ $role->id }}" {{ (string) old('role_id', $user->role_id ?? '') === (string) $role->id ? 'selected' : '' }}>
                        {{ $role->display_name }}
                    </option>
                @endforeach
            </select>
        </div>
    </div>

    <div class="col-md-3">
        <div class="form-group">
            <label for="daop_code">Wilayah / Daop</label>
            <select name="daop_code" id="daop_code" class="form-control @error('daop_code') is-invalid @enderror">
                <option value="">-- Tidak Spesifik --</option>
                @foreach ($daopOptions as $code => $label)
                    <option value="{{ $code }}" {{ old('daop_code', $user->daop_code ?? '') === $code ? 'selected' : '' }}>
                        {{ $code }} - {{ $label }}
                    </option>
                @endforeach
            </select>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-6">
        <div class="form-group">
            <label for="password">
                {{ $isEdit ? 'Password Baru (Opsional)' : 'Password' }}
                @if (! $isEdit) <span class="text-danger">*</span> @endif
            </label>
            <input type="password" name="password" id="password"
                class="form-control @error('password') is-invalid @enderror"
                placeholder="{{ $isEdit ? 'Kosongkan jika tidak ingin mengubah password' : 'Minimal 8 karakter' }}"
                {{ $isEdit ? '' : 'required' }}>
        </div>
    </div>

    <div class="col-md-6">
        <div class="form-group">
            <label for="password_confirmation">
                Konfirmasi Password
                @if (! $isEdit) <span class="text-danger">*</span> @endif
            </label>
            <input type="password" name="password_confirmation" id="password_confirmation"
                class="form-control"
                placeholder="Ulangi password"
                {{ $isEdit ? '' : 'required' }}>
        </div>
    </div>
</div>

<div class="form-group mb-0">
    <div class="custom-control custom-switch">
        <input type="hidden" name="is_active" value="0">
        <input type="checkbox" class="custom-control-input" id="is_active" name="is_active" value="1"
            {{ old('is_active', $user->is_active ?? true) ? 'checked' : '' }}
            {{ $isSelf ? 'disabled' : '' }}>
        @if ($isSelf)
            <input type="hidden" name="is_active" value="1">
        @endif
        <label class="custom-control-label font-weight-bold" for="is_active">
            Status Akun Aktif
        </label>
        <small class="d-block text-muted">Pengguna nonaktif tidak dapat login ke dalam sistem.</small>
    </div>
</div>

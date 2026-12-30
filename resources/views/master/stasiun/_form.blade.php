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
    <div class="col-md-3">
        <div class="form-group">
            <label for="code">Kode Stasiun <span class="text-danger">*</span></label>
            <input type="text" name="code" id="code"
                class="form-control text-uppercase @error('code') is-invalid @enderror"
                value="{{ old('code', $station->code ?? '') }}"
                placeholder="contoh: GMR" maxlength="10" required>
            <small class="form-text text-muted">Singkatan resmi DJKA/KAI (mis. GMR, SBI, BD).</small>
        </div>
    </div>

    <div class="col-md-5">
        <div class="form-group">
            <label for="name">Nama Stasiun <span class="text-danger">*</span></label>
            <input type="text" name="name" id="name"
                class="form-control @error('name') is-invalid @enderror"
                value="{{ old('name', $station->name ?? '') }}"
                placeholder="contoh: Gambir" required>
        </div>
    </div>

    <div class="col-md-4">
        <div class="form-group">
            <label for="station_class">Kelas Stasiun</label>
            <select name="station_class" id="station_class" class="form-control @error('station_class') is-invalid @enderror">
                <option value="">-- Pilih Kelas --</option>
                @foreach ($stationClasses as $key => $label)
                    <option value="{{ $key }}" {{ old('station_class', $station->station_class ?? '') === $key ? 'selected' : '' }}>
                        {{ $label }}
                    </option>
                @endforeach
            </select>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-6">
        <div class="form-group">
            <label for="daop_id">Daerah Operasi (Daop)</label>
            <select name="daop_id" id="daop_id" class="form-control @error('daop_id') is-invalid @enderror">
                <option value="">-- Pilih Daop --</option>
                @foreach ($daops as $daop)
                    <option value="{{ $daop->id }}" {{ (string) old('daop_id', $station->daop_id ?? '') === (string) $daop->id ? 'selected' : '' }}>
                        {{ $daop->code }} - {{ $daop->name }}
                    </option>
                @endforeach
            </select>
        </div>
    </div>

    <div class="col-md-6">
        <div class="form-group">
            <label for="lintas_id">Lintas Pelayanan</label>
            <select name="lintas_id" id="lintas_id" class="form-control @error('lintas_id') is-invalid @enderror">
                <option value="">-- Pilih Lintas --</option>
                @foreach ($lintasList as $lintas)
                    <option value="{{ $lintas->id }}" {{ (string) old('lintas_id', $station->lintas_id ?? '') === (string) $lintas->id ? 'selected' : '' }}>
                        {{ $lintas->code }} - {{ $lintas->name }} ({{ $lintas->daop->code ?? '-' }})
                    </option>
                @endforeach
            </select>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-3">
        <div class="form-group">
            <label for="km_position">Posisi KM</label>
            <input type="number" step="0.001" name="km_position" id="km_position"
                class="form-control @error('km_position') is-invalid @enderror"
                value="{{ old('km_position', $station->km_position ?? '') }}" placeholder="0.000">
        </div>
    </div>

    <div class="col-md-3">
        <div class="form-group">
            <label for="elevation_m">Elevasi (m DPL)</label>
            <input type="number" name="elevation_m" id="elevation_m"
                class="form-control @error('elevation_m') is-invalid @enderror"
                value="{{ old('elevation_m', $station->elevation_m ?? '') }}" placeholder="16">
        </div>
    </div>

    <div class="col-md-3">
        <div class="form-group">
            <label for="latitude">Latitude (Opsional)</label>
            <input type="number" step="0.0000001" name="latitude" id="latitude"
                class="form-control @error('latitude') is-invalid @enderror"
                value="{{ old('latitude', $station->latitude ?? '') }}" placeholder="-6.1766559">
        </div>
    </div>

    <div class="col-md-3">
        <div class="form-group">
            <label for="longitude">Longitude (Opsional)</label>
            <input type="number" step="0.0000001" name="longitude" id="longitude"
                class="form-control @error('longitude') is-invalid @enderror"
                value="{{ old('longitude', $station->longitude ?? '') }}" placeholder="106.8305838">
        </div>
    </div>
</div>

<div class="form-group mb-0">
    <div class="custom-control custom-switch">
        <input type="hidden" name="is_active" value="0">
        <input type="checkbox" class="custom-control-input" id="is_active" name="is_active" value="1"
            {{ old('is_active', $station->is_active ?? true) ? 'checked' : '' }}>
        <label class="custom-control-label font-weight-bold" for="is_active">Status Stasiun Aktif</label>
    </div>
</div>

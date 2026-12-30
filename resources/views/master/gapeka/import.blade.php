@extends('layouts.app')

@section('title', 'Import GAPEKA DJKA | PT KAI Operasional')
@section('page_title', 'Import Data GAPEKA DJKA (PDF)')

@section('content')
    <div class="row">
        <div class="col-lg-7">
            <div class="card">
                <div class="card-header bg-kai-navy">
                    <h3 class="card-title mb-0"><i class="fas fa-file-import mr-2"></i>Form Import Dokumen GAPEKA</h3>
                </div>
                <form action="{{ route('master.gapeka-import.store') }}" method="POST" enctype="multipart/form-data">
                    @csrf
                    <div class="card-body">
                        @if ($errors->any())
                            <div class="alert alert-danger">
                                <ul class="mb-0 pl-3">
                                    @foreach ($errors->all() as $error)
                                        <li>{{ $error }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif

                        <div class="form-group">
                            <label class="font-weight-bold d-block">Sumber Dokumen PDF <span class="text-danger">*</span></label>
                            @if ($hasDefaultPdf)
                                <div class="custom-control custom-radio mb-2">
                                    <input class="custom-control-input" type="radio" id="sourceDefault" name="source_type" value="default_pdf"
                                        {{ old('source_type', 'default_pdf') === 'default_pdf' ? 'checked' : '' }}>
                                    <label for="sourceDefault" class="custom-control-label">
                                        Gunakan file bawaan <code>public/pdf/gapeka2026.pdf</code> ({{ $defaultPdfSizeMb }} MB)
                                    </label>
                                </div>
                            @endif
                            <div class="custom-control custom-radio">
                                <input class="custom-control-input" type="radio" id="sourceUpload" name="source_type" value="upload"
                                    {{ old('source_type', $hasDefaultPdf ? 'default_pdf' : 'upload') === 'upload' ? 'checked' : '' }}>
                                <label for="sourceUpload" class="custom-control-label">
                                    Unggah file PDF GAPEKA baru
                                </label>
                            </div>
                        </div>

                        <div class="form-group" id="uploadGroup" style="{{ old('source_type', $hasDefaultPdf ? 'default_pdf' : 'upload') === 'upload' ? '' : 'display:none;' }}">
                            <label for="pdf_file">File PDF GAPEKA (maks. 100 MB)</label>
                            <input type="file" name="pdf_file" id="pdf_file" class="form-control-file" accept=".pdf">
                        </div>

                        <div class="row">
                            <div class="col-md-5">
                                <div class="form-group">
                                    <label for="code">Kode Versi <span class="text-danger">*</span></label>
                                    <input type="text" name="code" id="code" class="form-control"
                                        value="{{ old('code', 'GAPEKA-2026-JAWA') }}" required>
                                </div>
                            </div>
                            <div class="col-md-7">
                                <div class="form-group">
                                    <label for="name">Nama Versi GAPEKA <span class="text-danger">*</span></label>
                                    <input type="text" name="name" id="name" class="form-control"
                                        value="{{ old('name', 'GAPEKA 2026 Wilayah Jawa') }}" required>
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-7">
                                <div class="form-group">
                                    <label for="decree_number">Nomor Keputusan (SK)</label>
                                    <input type="text" name="decree_number" id="decree_number" class="form-control"
                                        value="{{ old('decree_number', 'KP-DJKA 116 Tahun 2026') }}">
                                </div>
                            </div>
                            <div class="col-md-5">
                                <div class="form-group">
                                    <label for="effective_date">Tanggal Berlaku</label>
                                    <input type="date" name="effective_date" id="effective_date" class="form-control"
                                        value="{{ old('effective_date', '2026-12-01') }}">
                                </div>
                            </div>
                        </div>

                        <div class="custom-control custom-switch">
                            <input type="hidden" name="is_active" value="0">
                            <input type="checkbox" class="custom-control-input" id="is_active" name="is_active" value="1"
                                {{ old('is_active', true) ? 'checked' : '' }}>
                            <label class="custom-control-label font-weight-bold" for="is_active">
                                Jadikan sebagai Versi GAPEKA Aktif
                            </label>
                        </div>
                    </div>
                    <div class="card-footer">
                        <div class="d-flex justify-content-between align-items-center">
                            <a href="{{ route('master.gapeka') }}" class="btn btn-secondary btn-sm">
                                <i class="fas fa-arrow-left mr-1"></i> Kembali
                            </a>
                            <button type="submit" class="btn btn-kai-orange btn-sm" id="btnSubmitImport">
                                <i class="fas fa-cogs mr-1"></i> Proses Parsing &amp; Import
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <div class="col-lg-5">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title font-weight-bold mb-0">
                        <i class="fas fa-info-circle mr-2 text-primary"></i>Informasi Parser GAPEKA
                    </h3>
                </div>
                <div class="card-body">
                    <ul class="pl-3 mb-0">
                        <li class="mb-2">Parser otomatis mengekstrak <strong>Daftar Waktu (DW)</strong> KA Penumpang Intercity dan KA Barang beserta kecepatan maksimum, jam datang/berangkat, status <code>Ls</code>, perpindahan hari (<code>H+1</code>), dan catatan persilangan.</li>
                        <li class="mb-2">Stasiun baru yang ditemukan di dokumen akan otomatis didaftarkan ke <strong>Master Stasiun</strong>.</li>
                        <li>Proses parsing file <code>gapeka2026.pdf</code> (1.887 halaman) memakan waktu sekitar 15–30 detik. Mohon tunggu hingga proses selesai setelah menekan tombol import.</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    document.querySelectorAll('input[name="source_type"]').forEach(function (radio) {
        radio.addEventListener('change', function () {
            document.getElementById('uploadGroup').style.display = this.value === 'upload' ? 'block' : 'none';
        });
    });

    document.querySelector('form').addEventListener('submit', function () {
        const btn = document.getElementById('btnSubmitImport');
        btn.disabled = true;
        btn.innerHTML = '<i class="fas fa-spinner fa-spin mr-1"></i> Sedang Memproses...';
    });
</script>
@endpush

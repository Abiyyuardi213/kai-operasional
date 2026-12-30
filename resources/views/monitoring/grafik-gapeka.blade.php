@extends('layouts.app')

@section('title', 'Grafik GAPEKA (Plan vs Actual) | PT KAI Operasional')
@section('page_title', 'Grafik GAPEKA (Rencana vs Realisasi)')

@section('content')
    <div class="card mb-3">
        <div class="card-header bg-kai-navy">
            <h3 class="card-title mb-0"><i class="fas fa-filter mr-2"></i>Pilih Tanggal &amp; Perjalanan KA</h3>
        </div>
        <div class="card-body">
            <form method="GET" action="{{ route('monitoring.grafik-gapeka') }}">
                <div class="row align-items-end">
                    <div class="col-md-2 col-sm-6 mb-2">
                        <label for="date" class="mb-1 small font-weight-bold">Tanggal Operasi</label>
                        <input type="date" name="date" id="date" class="form-control form-control-sm" value="{{ $date }}">
                    </div>
                    <div class="col-md-3 col-sm-6 mb-2">
                        <label for="train_q" class="mb-1 small font-weight-bold">Cari No. / Nama KA</label>
                        <input type="text" name="train_q" id="train_q" class="form-control form-control-sm"
                            value="{{ $trainSearch }}" placeholder="contoh: 1, Anggrek...">
                    </div>
                    <div class="col-md-5 col-sm-8 mb-2">
                        <label for="train_id" class="mb-1 small font-weight-bold">Pilih Perjalanan KA</label>
                        <select name="train_id" id="train_id" class="form-control form-control-sm">
                            @forelse ($trains as $tr)
                                <option value="{{ $tr->id }}" {{ $selectedTrain && $selectedTrain->id === $tr->id ? 'selected' : '' }}>
                                    KA {{ $tr->train_number }} — {{ $tr->train_name }} ({{ $tr->relation }})
                                </option>
                            @empty
                                <option value="">-- Tidak ada KA ditemukan --</option>
                            @endforelse
                        </select>
                    </div>
                    <div class="col-md-2 col-sm-4 mb-2">
                        <button type="submit" class="btn btn-kai-primary btn-sm btn-block">
                            <i class="fas fa-chart-line mr-1"></i> Tampilkan Grafik
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    @if ($selectedTrain)
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h3 class="card-title font-weight-bold mb-0">
                    <i class="fas fa-project-diagram mr-2 text-primary"></i>
                    Diagram Waktu–Stasiun: KA {{ $selectedTrain->train_number }} ({{ $selectedTrain->train_name }}) — {{ $selectedTrain->relation }}
                </h3>
                <a href="{{ route('monitoring.realisasi-ppka', ['date' => $date, 'train_id' => $selectedTrain->id]) }}" class="btn btn-kai-orange btn-sm ml-auto">
                    <i class="fas fa-edit mr-1"></i> Input Realisasi
                </a>
            </div>
            <div class="card-body">
                <div style="position: relative; height: 520px; width: 100%;">
                    <canvas id="gapekaChart"></canvas>
                </div>
            </div>
        </div>
    @endif
@endsection

@push('scripts')
@if ($selectedTrain)
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<script>
    (function () {
        const labels = @json($chartPoints['labels']);
        const planMinutes = @json($chartPoints['plan']);
        const actualMinutes = @json($chartPoints['actual']);

        function formatMinutes(totalMin) {
            if (totalMin === null || totalMin === undefined) return '-';
            const mins = Math.round(totalMin);
            const day = Math.floor(mins / 1440);
            const rem = ((mins % 1440) + 1440) % 1440;
            const h = String(Math.floor(rem / 60)).padStart(2, '0');
            const m = String(rem % 60).padStart(2, '0');
            return (day > 0 ? 'H+' + day + ' ' : '') + h + ':' + m;
        }

        const planPoints = labels.map((lbl, idx) => planMinutes[idx] !== null ? { x: planMinutes[idx], y: lbl } : null).filter(Boolean);
        const actualPoints = labels.map((lbl, idx) => actualMinutes[idx] !== null ? { x: actualMinutes[idx], y: lbl } : null).filter(Boolean);

        new Chart(document.getElementById('gapekaChart'), {
            type: 'line',
            data: {
                datasets: [
                    {
                        label: 'Rencana GAPEKA (DJKA)',
                        data: planPoints,
                        borderColor: '#001f3f',
                        backgroundColor: '#001f3f',
                        borderWidth: 2,
                        borderDash: [6, 4],
                        pointRadius: 3,
                        tension: 0
                    },
                    {
                        label: 'Realisasi Aktual',
                        data: actualPoints,
                        borderColor: '#f37021',
                        backgroundColor: '#f37021',
                        borderWidth: 3,
                        pointRadius: 4,
                        tension: 0
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: { mode: 'nearest', intersect: false },
                scales: {
                    x: {
                        type: 'linear',
                        title: { display: true, text: 'Waktu Perjalanan' },
                        ticks: {
                            stepSize: 60,
                            callback: (val) => formatMinutes(val)
                        }
                    },
                    y: {
                        type: 'category',
                        labels: labels,
                        title: { display: true, text: 'Urutan Stasiun Lintas' }
                    }
                },
                plugins: {
                    tooltip: {
                        callbacks: {
                            label: (ctx) => ctx.dataset.label + ': ' + formatMinutes(ctx.parsed.x) + ' (' + ctx.parsed.y + ')'
                        }
                    }
                }
            }
        });
    })();
</script>
@endif
@endpush

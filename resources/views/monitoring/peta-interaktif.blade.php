@extends('layouts.app')

@section('title', 'Peta Interaktif Jalur & Pergerakan KA | PT KAI Operasional')
@section('page_title', 'Peta Interaktif Jalur Rel & Pergerakan KA (GAPEKA 2026)')

@push('styles')
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" crossorigin="">
<style>
    #kaiRailMap {
        height: 600px;
        width: 100%;
        border-radius: 4px;
        z-index: 1;
        background: #dce8f5;
    }

    .train-marker-badge {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        padding: 2px 6px;
        border-radius: 10px;
        color: #fff;
        font-size: 10px;
        font-weight: 700;
        white-space: nowrap;
        border: 1.5px solid #fff;
        box-shadow: 0 1px 4px rgba(0, 0, 0, 0.45);
    }

    .map-legend {
        display: flex;
        flex-wrap: wrap;
        gap: 14px;
        font-size: 0.82rem;
        align-items: center;
    }

    .legend-dot {
        display: inline-block;
        width: 12px;
        height: 12px;
        border-radius: 50%;
        margin-right: 4px;
        vertical-align: middle;
    }
</style>
@endpush

@section('content')
    <!-- Panel Kontrol Simulasi & Filter -->
    <div class="card mb-3">
        <div class="card-header bg-kai-navy d-flex justify-content-between align-items-center">
            <h3 class="card-title mb-0">
                <i class="fas fa-map-marked-alt mr-2"></i>Kontrol Peta &amp; Simulasi GAPEKA
            </h3>
            <span class="badge badge-warning ml-auto" id="activeTrainCounter" style="font-size: 0.85rem;">
                Memuat...
            </span>
        </div>
        <div class="card-body py-3">
            <div class="row align-items-end">
                <div class="col-md-2 col-sm-6 mb-2">
                    <label for="mapDate" class="mb-1 small font-weight-bold">Tanggal Operasi</label>
                    <input type="date" id="mapDate" class="form-control form-control-sm" value="{{ now()->toDateString() }}">
                </div>
                <div class="col-md-2 col-sm-6 mb-2">
                    <label for="mapTime" class="mb-1 small font-weight-bold">Waktu Pantau</label>
                    <input type="time" id="mapTime" step="1" class="form-control form-control-sm" value="{{ now()->format('H:i:s') }}">
                </div>
                <div class="col-md-2 col-sm-6 mb-2">
                    <label for="mapCategory" class="mb-1 small font-weight-bold">Kategori</label>
                    <select id="mapCategory" class="form-control form-control-sm">
                        <option value="">Semua Kategori</option>
                        @foreach ($categories as $key => $label)
                            <option value="{{ $key }}">{{ $key }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2 col-sm-6 mb-2">
                    <label for="mapQuery" class="mb-1 small font-weight-bold">Cari KA</label>
                    <input type="text" id="mapQuery" class="form-control form-control-sm" placeholder="No. / Nama KA...">
                </div>
                <div class="col-md-4 col-sm-12 mb-2 d-flex flex-wrap" style="gap: 6px;">
                    <button type="button" id="btnPlayPause" class="btn btn-kai-orange btn-sm">
                        <i class="fas fa-play mr-1"></i> Simulasi
                    </button>
                    <select id="simSpeed" class="form-control form-control-sm" style="width: auto;">
                        <option value="1">1 mnt/dtk</option>
                        <option value="5" selected>5 mnt/dtk</option>
                        <option value="15">15 mnt/dtk</option>
                    </select>
                    <button type="button" id="btnLiveNow" class="btn btn-kai-primary btn-sm">
                        <i class="fas fa-sync-alt mr-1"></i> Live
                    </button>
                </div>
            </div>

            <!-- Time Slider -->
            <div class="mt-2">
                <input type="range" id="timeSlider" class="custom-range" min="0" max="1439" step="1"
                    value="{{ now()->hour * 60 + now()->minute }}">
                <div class="d-flex justify-content-between text-muted" style="font-size: 0.75rem;">
                    <span>00:00</span>
                    <span>06:00</span>
                    <span>12:00</span>
                    <span>18:00</span>
                    <span>23:59</span>
                </div>
            </div>
        </div>
    </div>

    <!-- Peta Leaflet -->
    <div class="card">
        <div class="card-header d-flex flex-wrap justify-content-between align-items-center" style="gap: 10px;">
            <div class="map-legend">
                <span><span class="legend-dot" style="background:#28a745;"></span>KA Penumpang (On Time)</span>
                <span><span class="legend-dot" style="background:#f37021;"></span>KA Barang (On Time)</span>
                <span><span class="legend-dot" style="background:#dc3545;"></span>KA Terlambat</span>
                <span><span class="legend-dot" style="background:#001f3f;"></span>Jalur Rel &amp; Stasiun</span>
            </div>
            <div class="d-flex align-items-center ml-auto" style="gap: 12px;">
                <div class="custom-control custom-checkbox">
                    <input type="checkbox" class="custom-control-input" id="toggleTracks">
                    <label class="custom-control-label small" for="toggleTracks">Overlay Jalur GeoJSON</label>
                </div>
                <div class="custom-control custom-checkbox">
                    <input type="checkbox" class="custom-control-input" id="toggleStations" checked>
                    <label class="custom-control-label small" for="toggleStations">Stasiun ({{ $stations->count() }})</label>
                </div>
            </div>
        </div>
        <div class="card-body p-2">
            <div id="kaiRailMap"></div>
        </div>
    </div>
@endsection

@push('scripts')
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" crossorigin=""></script>
<script>
    (function () {
        const map = L.map('kaiRailMap', { preferCanvas: true }).setView([-7.25, 109.8], 7);

        L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/Canvas/World_Light_Gray_Base/MapServer/tile/{z}/{y}/{x}', {
            attribution: 'Tiles &copy; Esri &mdash; Esri, DeLorme, NAVTEQ',
            maxZoom: 16
        }).addTo(map);

        L.tileLayer('https://{s}.tiles.openrailwaymap.org/standard/{z}/{x}/{y}.png', {
            attribution: 'Map data &copy; OpenStreetMap contributors, Style: <a href="https://www.openrailwaymap.org/">OpenRailwayMap</a>',
            maxZoom: 19
        }).addTo(map);

        const trackLayer = L.layerGroup();
        const stationLayer = L.layerGroup().addTo(map);
        const trainLayer = L.layerGroup().addTo(map);

        let railLoaded = false;
        function loadRailGeojson() {
            if (railLoaded) return;
            railLoaded = true;
            @if ($hasRailGeojson)
            fetch('{{ asset('geojson/rail_java.geojson') }}')
                .then(r => r.json())
                .then(geojson => {
                    L.geoJSON(geojson, {
                        style: {
                            color: '#001f3f',
                            weight: 2,
                            opacity: 0.65
                        }
                    }).addTo(trackLayer);
                })
                .catch(err => console.error('GeoJSON load error:', err));
            @endif
        }

        // 2. Render Stations
        const stations = @json($stations);
        stations.forEach(st => {
            const marker = L.circleMarker([parseFloat(st.latitude), parseFloat(st.longitude)], {
                radius: 3.5,
                color: '#001f3f',
                fillColor: '#ffffff',
                fillOpacity: 1,
                weight: 1.5
            });
            marker.bindPopup(
                '<strong>' + st.name + ' (' + st.code + ')</strong><br>' +
                '<small>Kelas: ' + (st.station_class || '-') + '</small><br>' +
                '<a href="/master/stasiun/' + st.id + '" class="btn btn-xs btn-primary mt-1">Profil Stasiun</a>'
            );
            marker.addTo(stationLayer);
        });

        document.getElementById('toggleTracks').addEventListener('change', function () {
            if (this.checked) {
                loadRailGeojson();
                map.addLayer(trackLayer);
            } else {
                map.removeLayer(trackLayer);
            }
        });

        document.getElementById('toggleStations').addEventListener('change', function () {
            if (this.checked) map.addLayer(stationLayer); else map.removeLayer(stationLayer);
        });

        // 3. Fetch & Render Active Trains
        const dateInput = document.getElementById('mapDate');
        const timeInput = document.getElementById('mapTime');
        const catSelect = document.getElementById('mapCategory');
        const queryInput = document.getElementById('mapQuery');
        const slider = document.getElementById('timeSlider');
        const counterBadge = document.getElementById('activeTrainCounter');
        const btnPlayPause = document.getElementById('btnPlayPause');

        const trainMarkers = new Map();
        let simTimer = null;
        let liveTimer = null;
        let isFetching = false;
        let mode = 'LIVE'; // 'LIVE' | 'SIMULATION' | 'MANUAL'

        function minutesToTimeStr(mins) {
            const m = ((mins % 1440) + 1440) % 1440;
            const hh = String(Math.floor(m / 60)).padStart(2, '0');
            const mm = String(m % 60).padStart(2, '0');
            return hh + ':' + mm + ':00';
        }

        function currentLiveTimeStr() {
            const now = new Date();
            const hh = String(now.getHours()).padStart(2, '0');
            const mm = String(now.getMinutes()).padStart(2, '0');
            const ss = String(now.getSeconds()).padStart(2, '0');
            return hh + ':' + mm + ':' + ss;
        }

        function stopAllTimers() {
            if (simTimer) {
                clearInterval(simTimer);
                simTimer = null;
            }
            if (liveTimer) {
                clearInterval(liveTimer);
                liveTimer = null;
            }
            btnPlayPause.innerHTML = '<i class="fas fa-play mr-1"></i> Simulasi';
        }

        function startLiveMode() {
            stopAllTimers();
            mode = 'LIVE';
            const now = new Date();
            dateInput.value = now.toISOString().slice(0, 10);
            slider.value = now.getHours() * 60 + now.getMinutes();
            timeInput.value = currentLiveTimeStr();
            fetchTrains();

            liveTimer = setInterval(() => {
                const n = new Date();
                slider.value = n.getHours() * 60 + n.getMinutes();
                timeInput.value = currentLiveTimeStr();
                fetchTrains();
            }, 5000);
        }

        function buildMarkerHtml(tr) {
            let bg = '#28a745';
            if (tr.delay_minutes > 0) {
                bg = '#dc3545';
            } else if (tr.category === 'BARANG') {
                bg = '#f37021';
            }
            return {
                bg: bg,
                html: '<div class="train-marker-badge" style="background:' + bg + ';">KA ' + tr.train_number + '</div>'
            };
        }

        function buildTooltipHtml(tr) {
            return '<div style="font-size:12px; line-height:1.35;">' +
                '<strong>KA ' + tr.train_number + ' — ' + tr.train_name + '</strong><br>' +
                'Berangkat: <strong>' + tr.depart_time + '</strong> (' + tr.from_code + ')<br>' +
                'Tiba: <strong>' + tr.arrive_time + '</strong> (' + tr.to_code + ')' +
                '</div>';
        }

        function buildPopupHtml(tr) {
            const delayText = tr.delay_minutes > 0
                ? '<span class="text-danger font-weight-bold">Terlambat +' + tr.delay_minutes + ' mnt</span>'
                : '<span class="text-success font-weight-bold">On Time</span>';

            return '<div style="min-width:210px;">' +
                '<strong>KA ' + tr.train_number + ' — ' + tr.train_name + '</strong><br>' +
                '<small class="text-muted">' + tr.category + ' | Relasi: ' + (tr.relation || '-') + '</small><hr class="my-1">' +
                '<div><strong>Petak:</strong> ' + tr.from_name + ' (' + tr.from_code + ') &rarr; ' + tr.to_name + ' (' + tr.to_code + ')</div>' +
                '<div><strong>Jadwal:</strong> ' + tr.depart_time + ' - ' + tr.arrive_time + ' (' + tr.progress_pct + '%)</div>' +
                '<div><strong>V.Maks:</strong> ' + (tr.max_speed || '-') + ' Km/Jam | ' + delayText + '</div>' +
                '<div class="mt-2 d-flex" style="gap:4px;">' +
                '<a href="/master/gapeka/trains/' + tr.id + '" class="btn btn-xs btn-info">Detail DW</a>' +
                '<a href="/monitoring/realisasi-ppka?date=' + dateInput.value + '&train_id=' + tr.id + '" class="btn btn-xs btn-warning">Realisasi</a>' +
                '</div></div>';
        }

        function fetchTrains() {
            if (isFetching) return;
            isFetching = true;

            const params = new URLSearchParams({
                date: dateInput.value,
                time: timeInput.value,
                category: catSelect.value,
                q: queryInput.value
            });

            fetch('{{ route('monitoring.peta-interaktif.trains') }}?' + params.toString(), {
                headers: { 'Accept': 'application/json' }
            })
            .then(r => r.json())
            .then(data => {
                counterBadge.textContent = data.total_active + ' KA Berjalan (' + data.time + ' • ' + mode + ')';

                const activeIds = new Set();

                data.trains.forEach(tr => {
                    activeIds.add(tr.id);
                    const style = buildMarkerHtml(tr);
                    const tooltipHtml = buildTooltipHtml(tr);
                    const popupHtml = buildPopupHtml(tr);

                    if (trainMarkers.has(tr.id)) {
                        const existing = trainMarkers.get(tr.id);
                        existing.setLatLng([tr.lat, tr.lng]);
                        existing.setTooltipContent(tooltipHtml);
                        existing.setPopupContent(popupHtml);
                    } else {
                        const icon = L.divIcon({
                            className: '',
                            html: style.html,
                            iconSize: [54, 20],
                            iconAnchor: [27, 10]
                        });
                        const marker = L.marker([tr.lat, tr.lng], { icon: icon })
                            .bindTooltip(tooltipHtml, { direction: 'top', offset: [0, -10], opacity: 0.96 })
                            .bindPopup(popupHtml)
                            .addTo(trainLayer);
                        trainMarkers.set(tr.id, marker);
                    }
                });

                for (const [id, marker] of trainMarkers.entries()) {
                    if (!activeIds.has(id)) {
                        trainLayer.removeLayer(marker);
                        trainMarkers.delete(id);
                    }
                }
            })
            .catch(err => console.error('Trains fetch error:', err))
            .finally(() => { isFetching = false; });
        }

        // Event Listeners
        [dateInput, catSelect].forEach(el => el.addEventListener('change', function () {
            if (el === dateInput) {
                stopAllTimers();
                mode = 'MANUAL';
            }
            fetchTrains();
        }));

        queryInput.addEventListener('input', function () {
            clearTimeout(window._qDeb);
            window._qDeb = setTimeout(fetchTrains, 300);
        });

        timeInput.addEventListener('change', function () {
            stopAllTimers();
            mode = 'MANUAL';
            const parts = this.value.split(':');
            if (parts.length >= 2) {
                slider.value = parseInt(parts[0], 10) * 60 + parseInt(parts[1], 10);
            }
            fetchTrains();
        });

        slider.addEventListener('input', function () {
            stopAllTimers();
            mode = 'MANUAL';
            timeInput.value = minutesToTimeStr(parseInt(this.value, 10));
        });
        slider.addEventListener('change', fetchTrains);

        document.getElementById('btnLiveNow').addEventListener('click', startLiveMode);

        btnPlayPause.addEventListener('click', function () {
            if (simTimer) {
                stopAllTimers();
                mode = 'MANUAL';
                fetchTrains();
            } else {
                stopAllTimers();
                mode = 'SIMULATION';
                this.innerHTML = '<i class="fas fa-pause mr-1"></i> Jeda';
                simTimer = setInterval(() => {
                    const step = parseInt(document.getElementById('simSpeed').value, 10);
                    const next = (parseInt(slider.value, 10) + step) % 1440;
                    slider.value = next;
                    timeInput.value = minutesToTimeStr(next);
                    fetchTrains();
                }, 1000);
            }
        });

        // Start in Live auto-updating mode on page load
        startLiveMode();
    })();
</script>
@endpush

<?php

namespace App\Http\Controllers;

use App\Models\GapekaVersion;
use App\Models\Station;
use App\Models\Train;
use App\Models\TrainOperation;
use App\Models\TrainSchedule;
use App\Services\TrainTrackingService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class MonitoringController extends Controller
{
    /**
     * Display the Live Running Board for daily train operations.
     */
    public function liveBoard(Request $request): View
    {
        abort_unless($request->user()?->role?->hasPermission('monitoring.view'), 403);

        $date = $request->query('date', now()->toDateString());
        $category = $request->query('category', '');
        $statusFilter = $request->query('status', '');
        $q = trim((string) $request->query('q', ''));

        $baseQuery = TrainOperation::with('train')
            ->whereDate('operational_date', $date);

        $summaryOps = (clone $baseQuery)->get();
        $totalOperations = $summaryOps->count();
        $runningCount = $summaryOps->where('status', 'RUNNING')->count();
        $completedCount = $summaryOps->where('status', 'COMPLETED')->count();
        $delayedCount = $summaryOps->where('last_delay_minutes', '>', 0)->count();
        $onTimeCount = $summaryOps->where('last_delay_minutes', '<=', 0)->count();

        if ($category !== '') {
            $baseQuery->whereHas('train', fn ($t) => $t->where('category', $category));
        }

        if ($statusFilter === 'DELAYED') {
            $baseQuery->where('last_delay_minutes', '>', 0);
        } elseif ($statusFilter === 'ON_TIME') {
            $baseQuery->where('last_delay_minutes', '<=', 0);
        } elseif ($statusFilter !== '') {
            $baseQuery->where('status', $statusFilter);
        }

        if ($q !== '') {
            $baseQuery->where(function ($sub) use ($q) {
                $sub->where('last_station_code', 'like', '%'.$q.'%')
                    ->orWhere('last_station_name', 'like', '%'.$q.'%')
                    ->orWhereHas('train', function ($t) use ($q) {
                        $t->where('train_number', 'like', '%'.$q.'%')
                            ->orWhere('train_name', 'like', '%'.$q.'%')
                            ->orWhere('relation', 'like', '%'.$q.'%');
                    });
            });
        }

        $operations = $baseQuery->orderByDesc('updated_at')->paginate(25)->withQueryString();
        $categories = Train::CATEGORIES;

        return view('monitoring.live-board', compact(
            'operations',
            'date',
            'category',
            'statusFilter',
            'q',
            'categories',
            'totalOperations',
            'runningCount',
            'completedCount',
            'delayedCount',
            'onTimeCount'
        ));
    }

    /**
     * Display the PPKA realization input interface for a selected train and date.
     */
    public function realisasiPpka(Request $request): View
    {
        abort_unless($request->user()?->role?->hasPermission('realisasi.input'), 403);

        $date = $request->query('date', now()->toDateString());
        $trainId = $request->query('train_id', '');
        $trainSearch = trim((string) $request->query('train_q', ''));

        $activeVersion = GapekaVersion::where('is_active', true)->first()
            ?? GapekaVersion::latest()->first();

        $trainsQuery = Train::query();
        if ($activeVersion) {
            $trainsQuery->where('gapeka_version_id', $activeVersion->id);
        }
        if ($trainSearch !== '') {
            $trainsQuery->where(function ($sub) use ($trainSearch) {
                $sub->where('train_number', 'like', '%'.$trainSearch.'%')
                    ->orWhere('train_name', 'like', '%'.$trainSearch.'%');
            });
        }

        $trains = $trainsQuery
            ->orderByRaw('LENGTH(train_number), train_number')
            ->limit(100)
            ->get();

        $selectedTrain = null;
        $operation = null;
        $realizationsBySchedule = collect();

        if ($trainId !== '') {
            $selectedTrain = Train::with('schedules')->find($trainId);
        } elseif ($trains->isNotEmpty()) {
            $selectedTrain = Train::with('schedules')->find($trains->first()->id);
        }

        if ($selectedTrain) {
            $operation = TrainOperation::with('realizations')
                ->where('train_id', $selectedTrain->id)
                ->whereDate('operational_date', $date)
                ->first();

            if ($operation) {
                $realizationsBySchedule = $operation->realizations->keyBy('train_schedule_id');
            }
        }

        return view('monitoring.realisasi-ppka', compact(
            'date',
            'trainSearch',
            'trains',
            'selectedTrain',
            'operation',
            'realizationsBySchedule',
            'activeVersion'
        ));
    }

    /**
     * Store or update a station realization record from PPKA.
     */
    public function storeRealization(Request $request, TrainTrackingService $tracking): RedirectResponse
    {
        abort_unless($request->user()?->role?->hasPermission('realisasi.input'), 403);

        $validated = $request->validate([
            'train_id' => ['required', Rule::exists('trains', 'id')],
            'train_schedule_id' => ['required', Rule::exists('train_schedules', 'id')],
            'operational_date' => ['required', 'date'],
            'actual_arrival_time' => ['nullable', 'regex:/^\d{2}:\d{2}(:\d{2})?$/'],
            'actual_departure_time' => ['nullable', 'regex:/^\d{2}:\d{2}(:\d{2})?$/'],
            'is_blb' => ['sometimes', 'boolean'],
            'notes' => ['nullable', 'string', 'max:255'],
        ], [
            'actual_arrival_time.regex' => 'Format jam datang aktual harus HH:MM atau HH:MM:SS.',
            'actual_departure_time.regex' => 'Format jam berangkat aktual harus HH:MM atau HH:MM:SS.',
        ]);

        if (empty($validated['actual_arrival_time']) && empty($validated['actual_departure_time'])) {
            return back()->with('error', 'Isi minimal Jam Datang Aktual atau Jam Berangkat Aktual.');
        }

        $train = Train::findOrFail($validated['train_id']);
        $schedule = TrainSchedule::where('train_id', $train->id)
            ->findOrFail($validated['train_schedule_id']);

        $realization = $tracking->recordRealization(
            $train,
            $schedule,
            $validated['operational_date'],
            [
                'actual_arrival_time' => $validated['actual_arrival_time'] ?? null,
                'actual_departure_time' => $validated['actual_departure_time'] ?? null,
                'is_blb' => $request->boolean('is_blb'),
                'notes' => $validated['notes'] ?? null,
            ],
            $request->user()
        );

        $delay = $realization->departure_delay_minutes ?? $realization->arrival_delay_minutes ?? 0;
        $statusText = $delay > 0 ? "Terlambat +{$delay} menit" : ($delay < 0 ? "Lebih awal {$delay} menit" : 'On Time');

        return redirect()
            ->route('monitoring.realisasi-ppka', [
                'date' => $validated['operational_date'],
                'train_id' => $train->id,
            ])
            ->with('success', "Realisasi {$schedule->station_name} ({$schedule->station_code}) tersimpan: {$statusText}.");
    }

    /**
     * Display interactive GAPEKA Time-Distance chart (Plan vs Actual) for a selected train.
     */
    public function grafikGapeka(Request $request, TrainTrackingService $tracking): View
    {
        abort_unless($request->user()?->role?->hasPermission('monitoring.view'), 403);

        $date = $request->query('date', now()->toDateString());
        $trainId = $request->query('train_id', '');
        $trainSearch = trim((string) $request->query('train_q', ''));

        $activeVersion = GapekaVersion::where('is_active', true)->first()
            ?? GapekaVersion::latest()->first();

        $trainsQuery = Train::query();
        if ($activeVersion) {
            $trainsQuery->where('gapeka_version_id', $activeVersion->id);
        }
        if ($trainSearch !== '') {
            $trainsQuery->where(function ($sub) use ($trainSearch) {
                $sub->where('train_number', 'like', '%'.$trainSearch.'%')
                    ->orWhere('train_name', 'like', '%'.$trainSearch.'%');
            });
        }

        $trains = $trainsQuery
            ->orderByRaw('LENGTH(train_number), train_number')
            ->limit(100)
            ->get();

        $selectedTrain = $trainId !== ''
            ? Train::with('schedules')->find($trainId)
            : ($trains->isNotEmpty() ? Train::with('schedules')->find($trains->first()->id) : null);

        $chartPoints = [
            'labels' => [],
            'plan' => [],
            'actual' => [],
        ];

        if ($selectedTrain) {
            $operation = TrainOperation::with('realizations')
                ->where('train_id', $selectedTrain->id)
                ->whereDate('operational_date', $date)
                ->first();

            $realizations = $operation
                ? $operation->realizations->keyBy('train_schedule_id')
                : collect();

            $baseMidnight = Carbon::parse($date)->startOfDay();

            foreach ($selectedTrain->schedules as $sch) {
                $label = $sch->stop_order.'. '.$sch->station_code;
                $chartPoints['labels'][] = $label;

                $planTime = $sch->departure_time ?? $sch->arrival_time;
                $planTs = $tracking->plannedTimestamp($date, $planTime, $sch->day_offset);
                $chartPoints['plan'][] = $planTs
                    ? round($baseMidnight->diffInSeconds($planTs, false) / 60, 1)
                    : null;

                $real = $realizations->get($sch->id);
                $actualTs = $real?->actual_departure_at ?? $real?->actual_arrival_at;
                $chartPoints['actual'][] = $actualTs
                    ? round($baseMidnight->diffInSeconds($actualTs, false) / 60, 1)
                    : null;
            }
        }

        return view('monitoring.grafik-gapeka', compact(
            'date',
            'trainSearch',
            'trains',
            'selectedTrain',
            'chartPoints'
        ));
    }

    /**
     * Display interactive Leaflet map with Java rail network and GAPEKA train movement.
     */
    public function petaInteraktif(Request $request): View
    {
        abort_unless($request->user()?->role?->hasPermission('monitoring.view'), 403);

        $stations = Station::where('is_active', true)
            ->whereNotNull('latitude')
            ->whereNotNull('longitude')
            ->get(['id', 'code', 'name', 'latitude', 'longitude', 'station_class']);

        $categories = Train::CATEGORIES;
        $hasRailGeojson = is_file(public_path('geojson/rail_java.geojson'));

        return view('monitoring.peta-interaktif', compact('stations', 'categories', 'hasRailGeojson'));
    }

    /**
     * Return interpolated active train positions at a given date & time based on GAPEKA & realizations.
     */
    public function petaTrainsApi(Request $request): JsonResponse
    {
        abort_unless($request->user()?->role?->hasPermission('monitoring.view'), 403);

        $date = $request->query('date', now()->toDateString());
        $time = $request->query('time', now()->format('H:i:s'));
        $category = $request->query('category', '');
        $q = trim((string) $request->query('q', ''));

        if (! preg_match('/^\d{2}:\d{2}(:\d{2})?$/', $time)) {
            $time = now()->format('H:i:s');
        }

        $targetTs = Carbon::parse($date.' '.$time);
        $baseMidnight = Carbon::parse($date)->startOfDay();
        $targetSec = $baseMidnight->diffInSeconds($targetTs, false);

        $activeVersion = GapekaVersion::where('is_active', true)->first()
            ?? GapekaVersion::latest()->first();

        if (! $activeVersion) {
            return response()->json(['trains' => [], 'total_active' => 0, 'time' => $targetTs->format('H:i:s')]);
        }

        $pathsFile = storage_path('app/private/station_pair_paths.json');
        $pathsMtime = is_file($pathsFile) ? (int) filemtime($pathsFile) : 0;

        $cacheKey = sprintf(
            'peta_segments_v2_%d_t%d_s%d_p%d',
            $activeVersion->id,
            Train::where('gapeka_version_id', $activeVersion->id)->count(),
            Station::whereNotNull('latitude')->count(),
            $pathsMtime
        );

        $cachedData = Cache::remember($cacheKey, 1800, function () use ($activeVersion, $pathsFile): array {
            $stationCoords = Station::whereNotNull('latitude')
                ->whereNotNull('longitude')
                ->get(['code', 'latitude', 'longitude'])
                ->keyBy('code');

            $rawPairPaths = is_file($pathsFile)
                ? (json_decode((string) file_get_contents($pathsFile), true) ?? [])
                : [];

            // Precompute cumulative distances once per unique station pair (~430 pairs)
            $pairPaths = [];
            foreach ($rawPairPaths as $pk => $pts) {
                if (is_array($pts) && count($pts) >= 2) {
                    [$cumDist, $totalDist] = $this->buildPolylineDistances($pts);
                    $pairPaths[$pk] = [
                        'pts' => $pts,
                        'cumDist' => $cumDist,
                        'totalDist' => $totalDist,
                    ];
                }
            }

            $trains = Train::where('gapeka_version_id', $activeVersion->id)
                ->where('is_active', true)
                ->get(['id', 'train_number', 'train_name', 'category', 'relation'])
                ->keyBy('id');

            $trainIds = $trains->keys()->all();
            if (empty($trainIds)) {
                return ['trains' => [], 'segments' => [], 'pairPaths' => []];
            }

            $schedulesByTrain = DB::table('train_schedules')
                ->whereIn('train_id', $trainIds)
                ->orderBy('train_id')
                ->orderBy('stop_order')
                ->get(['train_id', 'station_code', 'station_name', 'arrival_time', 'departure_time', 'day_offset', 'max_speed_kmh'])
                ->groupBy('train_id');

            $segmentsByTrain = [];
            foreach ($schedulesByTrain as $trainId => $stops) {
                $count = $stops->count();
                if ($count < 2) {
                    continue;
                }

                $segs = [];
                for ($i = 0; $i < $count - 1; $i++) {
                    $a = $stops[$i];
                    $b = $stops[$i + 1];

                    $coordA = $stationCoords->get($a->station_code);
                    $coordB = $stationCoords->get($b->station_code);
                    if (! $coordA || ! $coordB) {
                        continue;
                    }

                    $timeA = $a->departure_time ?? $a->arrival_time;
                    $timeB = $b->arrival_time ?? $b->departure_time;
                    if (! $timeA || ! $timeB) {
                        continue;
                    }

                    $secA = $this->timeToDaySeconds($timeA, (int) $a->day_offset);
                    $secB = $this->timeToDaySeconds($timeB, (int) $b->day_offset);
                    if ($secB <= $secA) {
                        continue;
                    }

                    $fwdKey = $a->station_code.'-'.$b->station_code;
                    $revKey = $b->station_code.'-'.$a->station_code;
                    $pk = isset($pairPaths[$fwdKey]) ? $fwdKey : (isset($pairPaths[$revKey]) ? $revKey : null);
                    $isRev = $pk !== null && $pk === $revKey;

                    $segs[] = [
                        'secA' => $secA,
                        'secB' => $secB,
                        'pk' => $pk,
                        'rev' => $isRev,
                        'latA' => (float) $coordA->latitude,
                        'lngA' => (float) $coordA->longitude,
                        'latB' => (float) $coordB->latitude,
                        'lngB' => (float) $coordB->longitude,
                        'from_code' => $a->station_code,
                        'from_name' => $a->station_name,
                        'to_code' => $b->station_code,
                        'to_name' => $b->station_name,
                        'depart_time' => substr($timeA, 0, 5),
                        'arrive_time' => substr($timeB, 0, 5),
                        'max_speed' => $b->max_speed_kmh,
                    ];
                }

                if (! empty($segs)) {
                    $segmentsByTrain[$trainId] = $segs;
                }
            }

            return [
                'trains' => $trains->map(fn ($t) => [
                    'id' => $t->id,
                    'train_number' => $t->train_number,
                    'train_name' => $t->train_name,
                    'category' => $t->category,
                    'relation' => $t->relation,
                ])->all(),
                'segments' => $segmentsByTrain,
                'pairPaths' => $pairPaths,
            ];
        });

        $operations = TrainOperation::whereDate('operational_date', $date)
            ->get(['train_id', 'status', 'last_delay_minutes'])
            ->keyBy('train_id');

        $qLower = strtolower($q);
        $activeMarkers = [];

        foreach ($cachedData['trains'] as $trainId => $train) {
            if ($category !== '' && $train['category'] !== $category) {
                continue;
            }

            if ($qLower !== '') {
                $haystack = strtolower($train['train_number'].' '.$train['train_name'].' '.($train['relation'] ?? ''));
                if (! str_contains($haystack, $qLower)) {
                    continue;
                }
            }

            $op = $operations->get($trainId);
            if ($op && $op->status === 'CANCELLED') {
                continue;
            }

            $delayMinutes = $op ? (int) $op->last_delay_minutes : 0;
            $delaySec = $delayMinutes * 60;
            $segs = $cachedData['segments'][$trainId] ?? null;
            if (! $segs) {
                continue;
            }

            foreach ($segs as $seg) {
                $start = $seg['secA'] + $delaySec;
                $end = $seg['secB'] + $delaySec;

                if ($targetSec >= $start && $targetSec <= $end) {
                    $span = $end - $start;
                    $progress = $span > 0 ? (($targetSec - $start) / $span) : 0.0;

                    if ($seg['pk'] !== null && isset($cachedData['pairPaths'][$seg['pk']])) {
                        $pathInfo = $cachedData['pairPaths'][$seg['pk']];
                        $effectiveProgress = $seg['rev'] ? (1.0 - $progress) : $progress;
                        [$lat, $lng] = $this->interpolateAlongPolyline(
                            $pathInfo['pts'],
                            $pathInfo['cumDist'],
                            $pathInfo['totalDist'],
                            $effectiveProgress
                        );
                    } else {
                        $lat = $seg['latA'] + (($seg['latB'] - $seg['latA']) * $progress);
                        $lng = $seg['lngA'] + (($seg['lngB'] - $seg['lngA']) * $progress);
                    }

                    $activeMarkers[] = [
                        'id' => $train['id'],
                        'train_number' => $train['train_number'],
                        'train_name' => $train['train_name'],
                        'category' => $train['category'],
                        'relation' => $train['relation'],
                        'lat' => round($lat, 6),
                        'lng' => round($lng, 6),
                        'from_code' => $seg['from_code'],
                        'from_name' => $seg['from_name'],
                        'to_code' => $seg['to_code'],
                        'to_name' => $seg['to_name'],
                        'depart_time' => $seg['depart_time'],
                        'arrive_time' => $seg['arrive_time'],
                        'max_speed' => $seg['max_speed'],
                        'delay_minutes' => $delayMinutes,
                        'progress_pct' => (int) round($progress * 100),
                    ];
                    break;
                }
            }
        }

        return response()->json([
            'trains' => $activeMarkers,
            'total_active' => count($activeMarkers),
            'time' => $targetTs->format('H:i:s'),
        ]);
    }

    private function timeToDaySeconds(string $timeStr, int $dayOffset): int
    {
        $parts = explode(':', $timeStr);
        $h = (int) ($parts[0] ?? 0);
        $m = (int) ($parts[1] ?? 0);
        $s = (int) ($parts[2] ?? 0);

        return ($dayOffset * 86400) + ($h * 3600) + ($m * 60) + $s;
    }

    /**
     * Build cumulative Euclidean distances along a polyline for fast interpolation.
     *
     * @param  array<int, array{0: float, 1: float}>  $pts
     * @return array{0: array<int, float>, 1: float}
     */
    private function buildPolylineDistances(array $pts): array
    {
        $cum = [0.0];
        $total = 0.0;
        $count = count($pts);

        for ($i = 0; $i < $count - 1; $i++) {
            $dLat = $pts[$i + 1][0] - $pts[$i][0];
            $dLng = $pts[$i + 1][1] - $pts[$i][1];
            $total += hypot($dLat, $dLng);
            $cum[] = $total;
        }

        return [$cum, $total];
    }

    /**
     * Interpolate [lat, lng] at normalized progress (0.0 - 1.0) along a polyline.
     *
     * @param  array<int, array{0: float, 1: float}>  $pts
     * @param  array<int, float>  $cumDist
     * @return array{0: float, 1: float}
     */
    private function interpolateAlongPolyline(array $pts, array $cumDist, float $totalDist, float $progress): array
    {
        if ($totalDist <= 0 || count($pts) < 2) {
            return [$pts[0][0], $pts[0][1]];
        }

        $targetDist = $totalDist * max(0.0, min(1.0, $progress));
        $count = count($pts);

        for ($i = 0; $i < $count - 1; $i++) {
            if ($targetDist <= $cumDist[$i + 1] || $i === $count - 2) {
                $segLen = $cumDist[$i + 1] - $cumDist[$i];
                $localProgress = $segLen > 0 ? (($targetDist - $cumDist[$i]) / $segLen) : 0.0;
                $lat = $pts[$i][0] + (($pts[$i + 1][0] - $pts[$i][0]) * $localProgress);
                $lng = $pts[$i][1] + (($pts[$i + 1][1] - $pts[$i][1]) * $localProgress);

                return [$lat, $lng];
            }
        }

        return [$pts[$count - 1][0], $pts[$count - 1][1]];
    }
}

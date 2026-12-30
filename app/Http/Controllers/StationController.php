<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreStationRequest;
use App\Http\Requests\UpdateStationRequest;
use App\Models\Daop;
use App\Models\Lintas;
use App\Models\Station;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StationController extends Controller
{
    public function index(Request $request): View
    {
        abort_unless($request->user()?->role?->hasPermission('master.view'), 403);

        $daopId = $request->query('daop_id', '');
        $lintasId = $request->query('lintas_id', '');
        $status = $request->query('status', '');
        $q = trim((string) $request->query('q', ''));

        $query = Station::with(['daop', 'lintas']);

        if ($daopId !== '') {
            $query->where('daop_id', $daopId);
        }

        if ($lintasId !== '') {
            $query->where('lintas_id', $lintasId);
        }

        if ($status === '1') {
            $query->where('is_active', true);
        } elseif ($status === '0') {
            $query->where('is_active', false);
        }

        if ($q !== '') {
            $query->where(function ($sub) use ($q) {
                $sub->where('code', 'like', '%'.$q.'%')
                    ->orWhere('name', 'like', '%'.$q.'%');
            });
        }

        $stations = $query->orderBy('code')->get();
        $daops = Daop::orderBy('code')->get();
        $lintasList = Lintas::orderBy('name')->get();

        return view('master.stasiun.index', compact(
            'stations',
            'daops',
            'lintasList',
            'daopId',
            'lintasId',
            'status',
            'q'
        ));
    }

    public function create(Request $request): View
    {
        abort_unless($request->user()?->role?->hasPermission('master.manage'), 403);

        $daops = Daop::where('is_active', true)->orderBy('code')->get();
        $lintasList = Lintas::with('daop')->where('is_active', true)->orderBy('name')->get();
        $stationClasses = Station::STATION_CLASSES;

        return view('master.stasiun.create', compact('daops', 'lintasList', 'stationClasses'));
    }

    public function store(StoreStationRequest $request): RedirectResponse
    {
        Station::create([
            'code' => $request->validated('code'),
            'name' => $request->validated('name'),
            'daop_id' => $request->validated('daop_id') ?: null,
            'lintas_id' => $request->validated('lintas_id') ?: null,
            'km_position' => $request->validated('km_position'),
            'elevation_m' => $request->validated('elevation_m'),
            'station_class' => $request->validated('station_class') ?: null,
            'latitude' => $request->validated('latitude'),
            'longitude' => $request->validated('longitude'),
            'is_active' => $request->boolean('is_active', true),
        ]);

        return redirect()
            ->route('master.stasiun')
            ->with('success', 'Data Stasiun berhasil ditambahkan.');
    }

    public function show(Request $request, Station $station): View
    {
        abort_unless($request->user()?->role?->hasPermission('master.view'), 403);

        $station->load(['daop', 'lintas']);

        return view('master.stasiun.show', compact('station'));
    }

    public function edit(Request $request, Station $station): View
    {
        abort_unless($request->user()?->role?->hasPermission('master.manage'), 403);

        $daops = Daop::orderBy('code')->get();
        $lintasList = Lintas::with('daop')->orderBy('name')->get();
        $stationClasses = Station::STATION_CLASSES;

        return view('master.stasiun.edit', compact('station', 'daops', 'lintasList', 'stationClasses'));
    }

    public function update(UpdateStationRequest $request, Station $station): RedirectResponse
    {
        $station->update([
            'code' => $request->validated('code'),
            'name' => $request->validated('name'),
            'daop_id' => $request->validated('daop_id') ?: null,
            'lintas_id' => $request->validated('lintas_id') ?: null,
            'km_position' => $request->validated('km_position'),
            'elevation_m' => $request->validated('elevation_m'),
            'station_class' => $request->validated('station_class') ?: null,
            'latitude' => $request->validated('latitude'),
            'longitude' => $request->validated('longitude'),
            'is_active' => $request->boolean('is_active'),
        ]);

        return redirect()
            ->route('master.stasiun')
            ->with('success', 'Data Stasiun berhasil diperbarui.');
    }

    public function destroy(Request $request, Station $station): RedirectResponse
    {
        abort_unless($request->user()?->role?->hasPermission('master.manage'), 403);

        $station->delete();

        return redirect()
            ->route('master.stasiun')
            ->with('success', 'Data Stasiun berhasil dihapus.');
    }
}

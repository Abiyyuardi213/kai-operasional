<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreDaopRequest;
use App\Http\Requests\StoreLintasRequest;
use App\Http\Requests\UpdateDaopRequest;
use App\Http\Requests\UpdateLintasRequest;
use App\Models\Daop;
use App\Models\Lintas;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DaopLintasController extends Controller
{
    /**
     * Display Daop and Lintas master data.
     */
    public function index(Request $request): View
    {
        abort_unless($request->user()?->role?->hasPermission('master.view'), 403);

        $daopFilter = $request->query('daop_id', '');
        $q = trim((string) $request->query('q', ''));

        $daops = Daop::withCount(['lintas', 'stations'])->orderBy('code')->get();

        $lintasQuery = Lintas::with('daop')->withCount('stations');

        if ($daopFilter !== '') {
            $lintasQuery->where('daop_id', $daopFilter);
        }

        if ($q !== '') {
            $lintasQuery->where(function ($sub) use ($q) {
                $sub->where('code', 'like', '%'.$q.'%')
                    ->orWhere('name', 'like', '%'.$q.'%');
            });
        }

        $lintasList = $lintasQuery->orderBy('daop_id')->orderBy('code')->get();
        $trackTypes = Lintas::TRACK_TYPES;

        return view('master.daop-lintas.index', compact(
            'daops',
            'lintasList',
            'trackTypes',
            'daopFilter',
            'q'
        ));
    }

    public function storeDaop(StoreDaopRequest $request): RedirectResponse
    {
        Daop::create([
            'code' => $request->validated('code'),
            'name' => $request->validated('name'),
            'headquarters' => $request->validated('headquarters'),
            'description' => $request->validated('description'),
            'is_active' => $request->boolean('is_active', true),
        ]);

        return redirect()
            ->route('master.daop-lintas')
            ->with('success', 'Data Daop berhasil ditambahkan.');
    }

    public function updateDaop(UpdateDaopRequest $request, Daop $daop): RedirectResponse
    {
        $daop->update([
            'code' => $request->validated('code'),
            'name' => $request->validated('name'),
            'headquarters' => $request->validated('headquarters'),
            'description' => $request->validated('description'),
            'is_active' => $request->boolean('is_active'),
        ]);

        return redirect()
            ->route('master.daop-lintas')
            ->with('success', 'Data Daop berhasil diperbarui.');
    }

    public function destroyDaop(Request $request, Daop $daop): RedirectResponse
    {
        abort_unless($request->user()?->role?->hasPermission('master.manage'), 403);

        if ($daop->lintas()->exists() || $daop->stations()->exists()) {
            return back()->with('error', 'Daop tidak dapat dihapus karena masih memiliki Lintas atau Stasiun.');
        }

        $daop->delete();

        return redirect()
            ->route('master.daop-lintas')
            ->with('success', 'Data Daop berhasil dihapus.');
    }

    public function storeLintas(StoreLintasRequest $request): RedirectResponse
    {
        Lintas::create([
            'daop_id' => $request->validated('daop_id'),
            'code' => $request->validated('code'),
            'name' => $request->validated('name'),
            'track_type' => $request->validated('track_type'),
            'length_km' => $request->validated('length_km'),
            'is_active' => $request->boolean('is_active', true),
        ]);

        return redirect()
            ->route('master.daop-lintas')
            ->with('success', 'Data Lintas berhasil ditambahkan.');
    }

    public function updateLintas(UpdateLintasRequest $request, Lintas $lintas): RedirectResponse
    {
        $lintas->update([
            'daop_id' => $request->validated('daop_id'),
            'code' => $request->validated('code'),
            'name' => $request->validated('name'),
            'track_type' => $request->validated('track_type'),
            'length_km' => $request->validated('length_km'),
            'is_active' => $request->boolean('is_active'),
        ]);

        return redirect()
            ->route('master.daop-lintas')
            ->with('success', 'Data Lintas berhasil diperbarui.');
    }

    public function destroyLintas(Request $request, Lintas $lintas): RedirectResponse
    {
        abort_unless($request->user()?->role?->hasPermission('master.manage'), 403);

        if ($lintas->stations()->exists()) {
            return back()->with('error', 'Lintas tidak dapat dihapus karena masih memiliki Stasiun.');
        }

        $lintas->delete();

        return redirect()
            ->route('master.daop-lintas')
            ->with('success', 'Data Lintas berhasil dihapus.');
    }
}

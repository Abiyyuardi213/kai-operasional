<?php

namespace App\Http\Controllers;

use App\Models\GapekaVersion;
use App\Models\Train;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class GapekaController extends Controller
{
    public function index(Request $request): View
    {
        abort_unless($request->user()?->role?->hasPermission('master.view'), 403);

        $versions = GapekaVersion::withCount('trains')->orderByDesc('is_active')->orderByDesc('effective_date')->get();
        $activeVersion = $versions->firstWhere('is_active', true) ?? $versions->first();

        $versionId = $request->query('gapeka_version_id', $activeVersion?->id ? (string) $activeVersion->id : '');
        $category = $request->query('category', '');
        $q = trim((string) $request->query('q', ''));

        $trainsQuery = Train::with('gapekaVersion')->withCount('schedules');

        if ($versionId !== '') {
            $trainsQuery->where('gapeka_version_id', $versionId);
        }

        if ($category !== '') {
            $trainsQuery->where('category', $category);
        }

        if ($q !== '') {
            $trainsQuery->where(function ($sub) use ($q) {
                $sub->where('train_number', 'like', '%'.$q.'%')
                    ->orWhere('train_name', 'like', '%'.$q.'%')
                    ->orWhere('relation', 'like', '%'.$q.'%');
            });
        }

        $trains = $trainsQuery
            ->orderByRaw('LENGTH(train_number), train_number')
            ->paginate(25)
            ->withQueryString();

        $categories = Train::CATEGORIES;

        return view('master.gapeka.index', compact(
            'versions',
            'trains',
            'categories',
            'versionId',
            'category',
            'q'
        ));
    }

    public function show(Request $request, Train $train): View
    {
        abort_unless($request->user()?->role?->hasPermission('master.view'), 403);

        $train->load(['gapekaVersion', 'schedules.station']);

        return view('master.gapeka.show', compact('train'));
    }

    public function activateVersion(Request $request, GapekaVersion $version): RedirectResponse
    {
        abort_unless($request->user()?->role?->hasPermission('master.manage'), 403);

        GapekaVersion::query()->update(['is_active' => false]);
        $version->update(['is_active' => true]);

        return redirect()
            ->route('master.gapeka', ['gapeka_version_id' => $version->id])
            ->with('success', 'Versi GAPEKA "'.$version->name.'" berhasil diaktifkan.');
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\GapekaVersion;
use App\Models\Train;
use App\Models\TrainIncident;
use App\Models\TrainOperation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    /**
     * Display train incidents & delay contribution (Andil Keterlambatan).
     */
    public function incidents(Request $request): View
    {
        $userRole = $request->user()?->role;
        abort_unless($userRole && ($userRole->hasPermission('laporan.view') || $userRole->hasPermission('gangguan.manage')), 403);

        $dateFrom = $request->query('date_from', now()->startOfMonth()->toDateString());
        $dateTo = $request->query('date_to', now()->toDateString());
        $category = $request->query('category', '');
        $status = $request->query('status', '');
        $q = trim((string) $request->query('q', ''));

        $query = TrainIncident::with(['train', 'reporter'])
            ->whereDate('incident_date', '>=', $dateFrom)
            ->whereDate('incident_date', '<=', $dateTo);

        if ($category !== '') {
            $query->where('category', $category);
        }

        if ($status !== '') {
            $query->where('status', $status);
        }

        if ($q !== '') {
            $query->where(function ($sub) use ($q) {
                $sub->where('title', 'like', '%'.$q.'%')
                    ->orWhere('station_code', 'like', '%'.$q.'%')
                    ->orWhereHas('train', function ($t) use ($q) {
                        $t->where('train_number', 'like', '%'.$q.'%')
                            ->orWhere('train_name', 'like', '%'.$q.'%');
                    });
            });
        }

        $allFiltered = (clone $query)->get();
        $delayByCategory = [];
        foreach (TrainIncident::CATEGORIES as $key => $label) {
            $delayByCategory[$key] = [
                'label' => $label,
                'count' => $allFiltered->where('category', $key)->count(),
                'minutes' => $allFiltered->where('category', $key)->sum('delay_minutes'),
            ];
        }

        $incidents = $query->orderByDesc('incident_date')->orderByDesc('id')->paginate(20)->withQueryString();

        $activeVersion = GapekaVersion::where('is_active', true)->first() ?? GapekaVersion::latest()->first();
        $trains = Train::when($activeVersion, fn ($t) => $t->where('gapeka_version_id', $activeVersion->id))
            ->orderByRaw('LENGTH(train_number), train_number')
            ->limit(150)
            ->get();

        $categories = TrainIncident::CATEGORIES;
        $statuses = TrainIncident::STATUSES;

        return view('laporan.gangguan', compact(
            'incidents',
            'delayByCategory',
            'trains',
            'categories',
            'statuses',
            'dateFrom',
            'dateTo',
            'category',
            'status',
            'q'
        ));
    }

    /**
     * Store a new train incident / delay cause.
     */
    public function storeIncident(Request $request): RedirectResponse
    {
        abort_unless($request->user()?->role?->hasPermission('gangguan.manage'), 403);

        $validated = $request->validate([
            'train_id' => ['required', Rule::exists('trains', 'id')],
            'incident_date' => ['required', 'date'],
            'station_code' => ['nullable', 'string', 'max:10'],
            'category' => ['required', Rule::in(array_keys(TrainIncident::CATEGORIES))],
            'delay_minutes' => ['required', 'integer', 'min:0', 'max:1440'],
            'title' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:1000'],
        ]);

        $operation = TrainOperation::where('train_id', $validated['train_id'])
            ->whereDate('operational_date', $validated['incident_date'])
            ->first();

        TrainIncident::create([
            'train_operation_id' => $operation?->id,
            'train_id' => $validated['train_id'],
            'incident_date' => $validated['incident_date'],
            'station_code' => $validated['station_code'] ? strtoupper(trim($validated['station_code'])) : null,
            'category' => $validated['category'],
            'delay_minutes' => $validated['delay_minutes'],
            'title' => $validated['title'],
            'description' => $validated['description'] ?? null,
            'status' => 'OPEN',
            'reported_by' => $request->user()?->id,
        ]);

        return redirect()
            ->route('laporan.gangguan', ['date_from' => $validated['incident_date'], 'date_to' => $validated['incident_date']])
            ->with('success', 'Catatan gangguan dan andil keterlambatan berhasil disimpan.');
    }

    /**
     * Mark an incident as resolved.
     */
    public function resolveIncident(Request $request, TrainIncident $incident): RedirectResponse
    {
        abort_unless($request->user()?->role?->hasPermission('gangguan.manage'), 403);

        $incident->update(['status' => 'RESOLVED']);

        return back()->with('success', 'Status gangguan ditandai selesai.');
    }

    /**
     * Delete an incident record.
     */
    public function destroyIncident(Request $request, TrainIncident $incident): RedirectResponse
    {
        abort_unless($request->user()?->role?->hasPermission('gangguan.manage'), 403);

        $incident->delete();

        return back()->with('success', 'Catatan gangguan berhasil dihapus.');
    }

    /**
     * Display On Time Performance (OTP) report.
     */
    public function otp(Request $request): View
    {
        abort_unless($request->user()?->role?->hasPermission('laporan.view'), 403);

        $dateFrom = $request->query('date_from', now()->subDays(7)->toDateString());
        $dateTo = $request->query('date_to', now()->toDateString());
        $category = $request->query('category', '');

        $query = TrainOperation::with('train')
            ->whereDate('operational_date', '>=', $dateFrom)
            ->whereDate('operational_date', '<=', $dateTo);

        if ($category !== '') {
            $query->whereHas('train', fn ($t) => $t->where('category', $category));
        }

        $allRuns = (clone $query)->get();
        $totalRuns = $allRuns->count();
        $onTimeRuns = $allRuns->where('last_delay_minutes', '<=', 0)->count();
        $delayedRuns = $allRuns->where('last_delay_minutes', '>', 0)->count();
        $otpRate = $totalRuns > 0 ? round(($onTimeRuns / $totalRuns) * 100, 1) : 0.0;
        $avgDelay = $delayedRuns > 0
            ? round($allRuns->where('last_delay_minutes', '>', 0)->avg('last_delay_minutes'), 1)
            : 0.0;

        $operations = $query->orderByDesc('operational_date')->orderByDesc('updated_at')->paginate(25)->withQueryString();
        $categories = Train::CATEGORIES;

        return view('laporan.otp', compact(
            'operations',
            'totalRuns',
            'onTimeRuns',
            'delayedRuns',
            'otpRate',
            'avgDelay',
            'dateFrom',
            'dateTo',
            'category',
            'categories'
        ));
    }

    /**
     * Export filtered OTP report to CSV.
     */
    public function exportOtpCsv(Request $request): StreamedResponse
    {
        abort_unless($request->user()?->role?->hasPermission('laporan.view'), 403);

        $dateFrom = $request->query('date_from', now()->subDays(7)->toDateString());
        $dateTo = $request->query('date_to', now()->toDateString());
        $category = $request->query('category', '');

        $query = TrainOperation::with('train')
            ->whereDate('operational_date', '>=', $dateFrom)
            ->whereDate('operational_date', '<=', $dateTo);

        if ($category !== '') {
            $query->whereHas('train', fn ($t) => $t->where('category', $category));
        }

        $rows = $query->orderBy('operational_date')->orderBy('train_id')->get();
        $filename = 'laporan-otp-kai-'.$dateFrom.'-sd-'.$dateTo.'.csv';

        return response()->streamDownload(function () use ($rows): void {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['Tanggal', 'No KA', 'Nama KA', 'Kategori', 'Relasi', 'Status', 'Stasiun Terakhir', 'Deviasi (Menit)']);

            foreach ($rows as $op) {
                fputcsv($out, [
                    $op->operational_date->format('Y-m-d'),
                    $op->train->train_number ?? '-',
                    $op->train->train_name ?? '-',
                    $op->train->category ?? '-',
                    $op->train->relation ?? '-',
                    $op->statusLabel(),
                    $op->last_station_code ?? '-',
                    $op->last_delay_minutes,
                ]);
            }

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}

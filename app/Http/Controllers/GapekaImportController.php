<?php

namespace App\Http\Controllers;

use App\Models\GapekaVersion;
use App\Services\GapekaImportService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Throwable;

class GapekaImportController extends Controller
{
    public function index(Request $request): View
    {
        abort_unless($request->user()?->role?->hasPermission('gapeka.import'), 403);

        $defaultPdfPath = public_path('pdf/gapeka2026.pdf');
        $hasDefaultPdf = is_file($defaultPdfPath);
        $defaultPdfSizeMb = $hasDefaultPdf ? round(filesize($defaultPdfPath) / 1048576, 2) : 0;
        $versions = GapekaVersion::withCount('trains')->latest()->get();

        return view('master.gapeka.import', compact('hasDefaultPdf', 'defaultPdfSizeMb', 'versions'));
    }

    public function store(Request $request, GapekaImportService $importer): RedirectResponse
    {
        abort_unless($request->user()?->role?->hasPermission('gapeka.import'), 403);

        $validated = $request->validate([
            'source_type' => ['required', 'in:default_pdf,upload'],
            'pdf_file' => ['required_if:source_type,upload', 'nullable', 'file', 'mimes:pdf', 'max:102400'],
            'code' => ['required', 'string', 'max:50'],
            'name' => ['required', 'string', 'max:255'],
            'decree_number' => ['nullable', 'string', 'max:100'],
            'effective_date' => ['nullable', 'date'],
            'is_active' => ['sometimes', 'boolean'],
        ], [
            'pdf_file.required_if' => 'Pilih file PDF GAPEKA untuk diunggah.',
            'code.required' => 'Kode versi GAPEKA wajib diisi.',
            'name.required' => 'Nama versi GAPEKA wajib diisi.',
        ]);

        $uploadedTempPath = null;
        if ($validated['source_type'] === 'default_pdf') {
            $pdfPath = public_path('pdf/gapeka2026.pdf');
        } else {
            $stored = $request->file('pdf_file')->store('gapeka_uploads', 'local');
            $pdfPath = storage_path('app/private/'.$stored);
            $uploadedTempPath = $pdfPath;
        }

        try {
            @set_time_limit(300);

            $result = $importer->parseAndImportPdf($pdfPath, [
                'code' => strtoupper(trim($validated['code'])),
                'name' => trim($validated['name']),
                'decree_number' => $validated['decree_number'] ?? null,
                'effective_date' => $validated['effective_date'] ?? null,
                'is_active' => $request->boolean('is_active', true),
            ]);

            $msg = sprintf(
                'Import GAPEKA berhasil: %d KA dan %d jadwal stasiun (%d stasiun baru ditambahkan).',
                $result['trains_imported'],
                $result['schedules_imported'],
                $result['stations_created']
            );

            return redirect()
                ->route('master.gapeka', ['gapeka_version_id' => $result['version']->id])
                ->with('success', $msg);
        } catch (Throwable $e) {
            return back()
                ->withInput()
                ->with('error', 'Import GAPEKA gagal: '.$e->getMessage());
        } finally {
            if ($uploadedTempPath && is_file($uploadedTempPath)) {
                @unlink($uploadedTempPath);
            }
        }
    }
}

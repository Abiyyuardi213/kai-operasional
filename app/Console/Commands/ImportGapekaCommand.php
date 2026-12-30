<?php

namespace App\Console\Commands;

use App\Services\GapekaImportService;
use Illuminate\Console\Command;

class ImportGapekaCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'gapeka:import
                            {pdf? : Path ke file PDF GAPEKA (default: public/pdf/gapeka2026.pdf)}
                            {--code=GAPEKA-2026-JAWA : Kode versi GAPEKA}
                            {--name=GAPEKA 2026 Wilayah Jawa : Nama versi GAPEKA}
                            {--decree=KP-DJKA 116 Tahun 2026 : Nomor SK DJKA}
                            {--effective=2026-12-01 : Tanggal berlaku (YYYY-MM-DD)}
                            {--json= : Import langsung dari file JSON hasil parser}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Parse dan import data GAPEKA DJKA (PDF/JSON) ke database';

    public function handle(GapekaImportService $importer): int
    {
        $meta = [
            'code' => strtoupper((string) $this->option('code')),
            'name' => (string) $this->option('name'),
            'decree_number' => (string) $this->option('decree'),
            'effective_date' => (string) $this->option('effective'),
            'is_active' => true,
        ];

        $jsonPath = $this->option('json');
        if ($jsonPath) {
            $this->info("Mengimpor dari JSON: {$jsonPath}");
            $result = $importer->importFromJsonFile((string) $jsonPath, $meta);
        } else {
            $pdfPath = $this->argument('pdf') ?: public_path('pdf/gapeka2026.pdf');
            $this->info("Mem-parsing dan mengimpor PDF: {$pdfPath}");
            $result = $importer->parseAndImportPdf((string) $pdfPath, $meta);
        }

        $this->info(sprintf(
            'Selesai! %d stasiun baru, %d KA, dan %d jadwal stasiun berhasil diimpor (Versi: %s).',
            $result['stations_created'],
            $result['trains_imported'],
            $result['schedules_imported'],
            $result['version']->code
        ));

        return self::SUCCESS;
    }
}

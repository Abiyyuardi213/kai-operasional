<?php

namespace App\Services;

use App\Models\GapekaVersion;
use App\Models\Station;
use App\Models\Train;
use App\Models\TrainSchedule;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Symfony\Component\Process\Process;

class GapekaImportService
{
    /**
     * Parse a DJKA GAPEKA PDF using the Python PyMuPDF parser and import into database.
     *
     * @param  array<string, mixed>  $versionMeta
     * @return array<string, mixed>
     */
    public function parseAndImportPdf(string $pdfPath, array $versionMeta): array
    {
        if (! is_file($pdfPath)) {
            throw new RuntimeException("File PDF tidak ditemukan: {$pdfPath}");
        }

        $scriptPath = base_path('scripts/parse_gapeka.py');
        if (! is_file($scriptPath)) {
            throw new RuntimeException('Script parser scripts/parse_gapeka.py tidak ditemukan.');
        }

        $jsonPath = storage_path('app/private/gapeka_import_'.uniqid().'.json');
        $dir = dirname($jsonPath);
        if (! is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        $process = new Process(['python', $scriptPath, $pdfPath, '-o', $jsonPath]);
        $process->setTimeout(180);
        $process->run();

        if (! $process->isSuccessful()) {
            throw new RuntimeException('Gagal mem-parsing PDF GAPEKA: '.$process->getErrorOutput());
        }

        try {
            return $this->importFromJsonFile($jsonPath, $versionMeta);
        } finally {
            if (is_file($jsonPath)) {
                @unlink($jsonPath);
            }
        }
    }

    /**
     * Import parsed GAPEKA JSON structure into database.
     *
     * @param  array<string, mixed>  $versionMeta
     * @return array<string, mixed>
     */
    public function importFromJsonFile(string $jsonPath, array $versionMeta): array
    {
        if (! is_file($jsonPath)) {
            throw new RuntimeException("File JSON hasil parsing tidak ditemukan: {$jsonPath}");
        }

        $payload = json_decode((string) file_get_contents($jsonPath), true);
        if (! is_array($payload) || ! isset($payload['trains'])) {
            throw new RuntimeException('Format JSON GAPEKA tidak valid.');
        }

        return DB::transaction(function () use ($payload, $versionMeta): array {
            if (! empty($versionMeta['is_active'])) {
                GapekaVersion::query()->update(['is_active' => false]);
            }

            $version = GapekaVersion::updateOrCreate(
                ['code' => $versionMeta['code']],
                [
                    'name' => $versionMeta['name'],
                    'decree_number' => $versionMeta['decree_number'] ?? ($payload['decree_number'] ?? null),
                    'effective_date' => $versionMeta['effective_date'] ?? ($payload['effective_date'] ?? null),
                    'is_active' => (bool) ($versionMeta['is_active'] ?? true),
                    'notes' => $versionMeta['notes'] ?? null,
                ]
            );

            // Sync stations
            $existingStations = Station::pluck('id', 'code')->all();
            $stationsCreated = 0;

            foreach ($payload['stations'] ?? [] as $st) {
                $code = strtoupper(trim((string) ($st['code'] ?? '')));
                $name = trim((string) ($st['name'] ?? ''));
                if ($code === '' || $name === '') {
                    continue;
                }
                if (! isset($existingStations[$code])) {
                    $created = Station::create([
                        'code' => $code,
                        'name' => $name,
                        'is_active' => true,
                    ]);
                    $existingStations[$code] = $created->id;
                    $stationsCreated++;
                }
            }

            // Upsert trains & batch-insert schedules
            $trainsImported = 0;
            $schedulesImported = 0;
            $now = now();

            foreach ($payload['trains'] as $trainData) {
                $train = Train::updateOrCreate(
                    [
                        'gapeka_version_id' => $version->id,
                        'train_number' => (string) $trainData['train_number'],
                    ],
                    [
                        'train_name' => (string) $trainData['train_name'],
                        'category' => (string) ($trainData['category'] ?? 'INTERCITY'),
                        'service_class' => $trainData['service_class'] ?? null,
                        'origin_code' => $trainData['origin_code'] ?? null,
                        'destination_code' => $trainData['destination_code'] ?? null,
                        'relation' => $trainData['relation'] ?? null,
                        'is_active' => true,
                    ]
                );

                TrainSchedule::where('train_id', $train->id)->delete();

                $rows = [];
                foreach ($trainData['schedules'] ?? [] as $sch) {
                    $stCode = strtoupper((string) $sch['station_code']);
                    $rows[] = [
                        'train_id' => $train->id,
                        'station_id' => $existingStations[$stCode] ?? null,
                        'station_code' => $stCode,
                        'station_name' => (string) $sch['station_name'],
                        'stop_order' => (int) $sch['stop_order'],
                        'max_speed_kmh' => $sch['max_speed_kmh'] ?? null,
                        'arrival_time' => $sch['arrival_time'] ?? null,
                        'departure_time' => $sch['departure_time'] ?? null,
                        'is_pass_through' => (bool) ($sch['is_pass_through'] ?? false),
                        'day_offset' => (int) ($sch['day_offset'] ?? 0),
                        'crossing_note' => $sch['crossing_note'] ?? null,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }

                foreach (array_chunk($rows, 500) as $chunk) {
                    TrainSchedule::insert($chunk);
                }

                $trainsImported++;
                $schedulesImported += count($rows);
            }

            return [
                'version' => $version,
                'stations_created' => $stationsCreated,
                'trains_imported' => $trainsImported,
                'schedules_imported' => $schedulesImported,
            ];
        });
    }
}

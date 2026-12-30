<?php

namespace App\Console\Commands;

use App\Models\Station;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Symfony\Component\Process\Process;

class BuildRailPathsCommand extends Command
{
    protected $signature = 'rail:build-paths';

    protected $description = 'Bangun polyline jalur rel melengkung antar-stasiun dari GeoJSON OpenStreetMap';

    public function handle(): int
    {
        $geojsonPath = public_path('geojson/rail_java.geojson');
        if (! is_file($geojsonPath)) {
            $this->error('File public/geojson/rail_java.geojson tidak ditemukan.');

            return self::FAILURE;
        }

        $stations = Station::whereNotNull('latitude')
            ->whereNotNull('longitude')
            ->get(['code', 'latitude', 'longitude'])
            ->mapWithKeys(fn ($s) => [
                $s->code => [
                    'lat' => (float) $s->latitude,
                    'lng' => (float) $s->longitude,
                ],
            ])
            ->all();

        $schedules = DB::table('train_schedules')
            ->orderBy('train_id')
            ->orderBy('stop_order')
            ->get(['train_id', 'station_code'])
            ->groupBy('train_id');

        $pairsMap = [];
        foreach ($schedules as $stops) {
            for ($i = 0; $i < $stops->count() - 1; $i++) {
                $a = $stops[$i]->station_code;
                $b = $stops[$i + 1]->station_code;
                if (! isset($stations[$a]) || ! isset($stations[$b]) || $a === $b) {
                    continue;
                }
                $canonical = $a < $b ? "{$a}-{$b}" : "{$b}-{$a}";
                if (! isset($pairsMap[$canonical])) {
                    $pairsMap[$canonical] = $a < $b ? [$a, $b] : [$b, $a];
                }
            }
        }

        $inputPath = storage_path('app/private/rail_pairs_input.json');
        $outputPath = storage_path('app/private/station_pair_paths.json');
        file_put_contents($inputPath, json_encode([
            'stations' => $stations,
            'pairs' => array_values($pairsMap),
        ]));

        $this->info('Menghitung jalur rel untuk '.count($pairsMap).' pasang stasiun...');

        $process = new Process([
            'python',
            base_path('scripts/build_rail_paths.py'),
            '--geojson', $geojsonPath,
            '--input', $inputPath,
            '--output', $outputPath,
        ]);
        $process->setTimeout(180);
        $process->run();

        @unlink($inputPath);

        if (! $process->isSuccessful()) {
            $this->error('Gagal membangun jalur rel: '.$process->getErrorOutput());

            return self::FAILURE;
        }

        $this->info('Selesai! '.$process->getOutput());

        return self::SUCCESS;
    }
}

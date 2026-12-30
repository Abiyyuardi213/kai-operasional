<?php

namespace App\Console\Commands;

use App\Models\Station;
use Illuminate\Console\Command;

class SyncStationCoordinatesCommand extends Command
{
    protected $signature = 'stations:sync-coordinates {--json= : Path to OSM stations JSON}';

    protected $description = 'Cocokkan dan simpan koordinat latitude/longitude stasiun dari data OpenStreetMap';

    public function handle(): int
    {
        $jsonPath = $this->option('json') ?: storage_path('app/private/osm_stations_java.json');
        if (! is_file($jsonPath)) {
            $this->error("File tidak ditemukan: {$jsonPath}");

            return self::FAILURE;
        }

        $osmStations = json_decode((string) file_get_contents($jsonPath), true);
        if (! is_array($osmStations)) {
            $this->error('Format JSON stasiun OSM tidak valid.');

            return self::FAILURE;
        }

        $byRef = [];
        $byName = [];

        foreach ($osmStations as $osm) {
            $ref = strtoupper(trim((string) ($osm['ref'] ?? '')));
            $normName = $this->normalizeName((string) ($osm['name'] ?? ''));

            if ($ref !== '' && ! isset($byRef[$ref])) {
                $byRef[$ref] = $osm;
            }
            if ($normName !== '' && ! isset($byName[$normName])) {
                $byName[$normName] = $osm;
            }
        }

        $updated = 0;
        $stations = Station::all();

        foreach ($stations as $station) {
            $code = strtoupper($station->code);
            $norm = $this->normalizeName($station->name);

            $match = $byRef[$code] ?? $byName[$norm] ?? null;

            if (! $match) {
                // Fallback: partial prefix/contains match for slight spelling differences
                foreach ($byName as $osmNorm => $candidate) {
                    if (strlen($norm) >= 4 && ($osmNorm === $norm || str_contains($osmNorm, $norm) || str_contains($norm, $osmNorm))) {
                        $match = $candidate;
                        break;
                    }
                }
            }

            if ($match) {
                $station->update([
                    'latitude' => $match['lat'],
                    'longitude' => $match['lon'],
                ]);
                $updated++;
            }
        }

        $this->info("Berhasil mencocokkan koordinat {$updated} dari {$stations->count()} stasiun.");

        return self::SUCCESS;
    }

    private function normalizeName(string $name): string
    {
        $clean = strtolower(trim($name));
        $clean = preg_replace('/^(stasiun|halte|st\.?)\s+/i', '', $clean) ?? $clean;

        return preg_replace('/[^a-z0-9]/', '', $clean) ?? $clean;
    }
}

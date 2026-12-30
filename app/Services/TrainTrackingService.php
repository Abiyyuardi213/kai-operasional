<?php

namespace App\Services;

use App\Models\Train;
use App\Models\TrainOperation;
use App\Models\TrainRealization;
use App\Models\TrainSchedule;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class TrainTrackingService
{
    /**
     * Build the planned Carbon datetime for a schedule stop on a given operational date.
     */
    public function plannedTimestamp(string $operationalDate, ?string $timeStr, int $dayOffset = 0): ?Carbon
    {
        if (! $timeStr) {
            return null;
        }

        return Carbon::parse($operationalDate)
            ->addDays($dayOffset)
            ->setTimeFromTimeString($timeStr);
    }

    /**
     * Build the actual Carbon datetime from a time input (HH:MM or HH:MM:SS),
     * automatically adjusting cross-midnight wrap-around relative to planned time.
     */
    public function resolveActualTimestamp(string $operationalDate, ?string $actualTime, int $dayOffset, ?Carbon $planned): ?Carbon
    {
        if (! $actualTime) {
            return null;
        }

        $baseDate = $planned?->toDateString() ?? Carbon::parse($operationalDate)->addDays($dayOffset)->toDateString();
        $actual = Carbon::parse($baseDate)->setTimeFromTimeString($actualTime);

        if ($planned) {
            $diffMinutes = $planned->diffInMinutes($actual, false);
            if ($diffMinutes < -720) {
                $actual->addDay();
            } elseif ($diffMinutes > 720) {
                $actual->subDay();
            }
        }

        return $actual;
    }

    /**
     * Calculate signed delay in minutes (positive = late, negative = early, 0 = on time).
     */
    public function calculateDelayMinutes(?Carbon $planned, ?Carbon $actual): ?int
    {
        if (! $planned || ! $actual) {
            return null;
        }

        return (int) round($planned->diffInSeconds($actual, false) / 60);
    }

    /**
     * Determine realization status from delay minutes and BLB flag.
     */
    public function determineStatus(?int $delayMinutes, bool $isBlb = false): string
    {
        if ($isBlb) {
            return 'BLB';
        }

        if ($delayMinutes === null || $delayMinutes === 0) {
            return 'ON_TIME';
        }

        return $delayMinutes > 0 ? 'DELAY' : 'EARLY';
    }

    /**
     * Record or update a station realization for a train's daily operation.
     *
     * @param  array<string, mixed>  $input
     */
    public function recordRealization(
        Train $train,
        TrainSchedule $schedule,
        string $operationalDate,
        array $input,
        ?User $user = null
    ): TrainRealization {
        return DB::transaction(function () use ($train, $schedule, $operationalDate, $input, $user): TrainRealization {
            $operation = TrainOperation::where('train_id', $train->id)
                ->whereDate('operational_date', $operationalDate)
                ->first();

            if (! $operation) {
                $operation = TrainOperation::create([
                    'train_id' => $train->id,
                    'operational_date' => $operationalDate,
                    'status' => 'RUNNING',
                    'last_delay_minutes' => 0,
                ]);
            }

            $plannedArrival = $this->plannedTimestamp($operationalDate, $schedule->arrival_time, $schedule->day_offset);
            $plannedDeparture = $this->plannedTimestamp($operationalDate, $schedule->departure_time, $schedule->day_offset);

            $actualArrival = $this->resolveActualTimestamp(
                $operationalDate,
                $input['actual_arrival_time'] ?? null,
                $schedule->day_offset,
                $plannedArrival ?? $plannedDeparture
            );

            $actualDeparture = $this->resolveActualTimestamp(
                $operationalDate,
                $input['actual_departure_time'] ?? null,
                $schedule->day_offset,
                $plannedDeparture ?? $plannedArrival
            );

            $arrivalDelay = $this->calculateDelayMinutes($plannedArrival, $actualArrival);
            $departureDelay = $this->calculateDelayMinutes($plannedDeparture, $actualDeparture);

            $primaryDelay = $departureDelay ?? $arrivalDelay ?? 0;
            $status = $this->determineStatus($primaryDelay, (bool) ($input['is_blb'] ?? false));

            $realization = TrainRealization::updateOrCreate(
                [
                    'train_operation_id' => $operation->id,
                    'train_schedule_id' => $schedule->id,
                ],
                [
                    'station_id' => $schedule->station_id,
                    'station_code' => $schedule->station_code,
                    'actual_arrival_at' => $actualArrival,
                    'actual_departure_at' => $actualDeparture,
                    'arrival_delay_minutes' => $arrivalDelay,
                    'departure_delay_minutes' => $departureDelay,
                    'status' => $status,
                    'recorded_by' => $user?->id,
                    'notes' => $input['notes'] ?? null,
                ]
            );

            $maxStopOrder = (int) $train->schedules()->max('stop_order');
            $isFinalStop = $schedule->stop_order >= $maxStopOrder && $actualArrival !== null;

            $eventType = $schedule->is_pass_through
                ? 'PASS'
                : ($actualDeparture ? 'DEPARTURE' : 'ARRIVAL');

            $operation->update([
                'status' => $isFinalStop ? 'COMPLETED' : 'RUNNING',
                'last_station_code' => $schedule->station_code,
                'last_station_name' => $schedule->station_name,
                'last_event_type' => $eventType,
                'last_delay_minutes' => $primaryDelay,
            ]);

            return $realization;
        });
    }
}

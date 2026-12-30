<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'train_operation_id',
    'train_schedule_id',
    'station_id',
    'station_code',
    'actual_arrival_at',
    'actual_departure_at',
    'arrival_delay_minutes',
    'departure_delay_minutes',
    'status',
    'recorded_by',
    'notes',
])]
class TrainRealization extends Model
{
    public const STATUSES = [
        'ON_TIME' => 'On Time',
        'DELAY' => 'Terlambat',
        'EARLY' => 'Lebih Awal',
        'BLB' => 'Berhenti Luar Biasa',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'actual_arrival_at' => 'datetime',
            'actual_departure_at' => 'datetime',
            'arrival_delay_minutes' => 'integer',
            'departure_delay_minutes' => 'integer',
        ];
    }

    public function operation(): BelongsTo
    {
        return $this->belongsTo(TrainOperation::class, 'train_operation_id');
    }

    public function schedule(): BelongsTo
    {
        return $this->belongsTo(TrainSchedule::class, 'train_schedule_id');
    }

    public function station(): BelongsTo
    {
        return $this->belongsTo(Station::class);
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}

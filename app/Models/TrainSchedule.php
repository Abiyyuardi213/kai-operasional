<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'train_id',
    'station_id',
    'station_code',
    'station_name',
    'stop_order',
    'max_speed_kmh',
    'arrival_time',
    'departure_time',
    'is_pass_through',
    'day_offset',
    'crossing_note',
])]
class TrainSchedule extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'stop_order' => 'integer',
            'max_speed_kmh' => 'integer',
            'is_pass_through' => 'boolean',
            'day_offset' => 'integer',
        ];
    }

    public function train(): BelongsTo
    {
        return $this->belongsTo(Train::class);
    }

    public function station(): BelongsTo
    {
        return $this->belongsTo(Station::class);
    }
}

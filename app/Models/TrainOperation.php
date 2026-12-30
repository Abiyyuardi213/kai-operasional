<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'train_id',
    'operational_date',
    'status',
    'last_station_code',
    'last_station_name',
    'last_event_type',
    'last_delay_minutes',
    'notes',
])]
class TrainOperation extends Model
{
    public const STATUSES = [
        'SCHEDULED' => 'Terjadwal',
        'RUNNING' => 'Sedang Berjalan',
        'COMPLETED' => 'Tiba Tujuan',
        'CANCELLED' => 'Dibatalkan',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'operational_date' => 'date',
            'last_delay_minutes' => 'integer',
        ];
    }

    public function train(): BelongsTo
    {
        return $this->belongsTo(Train::class);
    }

    public function realizations(): HasMany
    {
        return $this->hasMany(TrainRealization::class);
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? $this->status;
    }
}

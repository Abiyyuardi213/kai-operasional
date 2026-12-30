<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'train_operation_id',
    'train_id',
    'incident_date',
    'station_code',
    'category',
    'delay_minutes',
    'title',
    'description',
    'status',
    'reported_by',
])]
class TrainIncident extends Model
{
    public const CATEGORIES = [
        'PRASARANA' => 'Prasarana (Jalan Rel / Sintel)',
        'SARANA' => 'Sarana (Lokomotif / Kereta)',
        'OPERASIONAL' => 'Operasional / Persilangan',
        'EKSTERNAL' => 'Eksternal / Alam / Temperan',
    ];

    public const STATUSES = [
        'OPEN' => 'Dalam Penanganan',
        'RESOLVED' => 'Selesai',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'incident_date' => 'date',
            'delay_minutes' => 'integer',
        ];
    }

    public function train(): BelongsTo
    {
        return $this->belongsTo(Train::class);
    }

    public function operation(): BelongsTo
    {
        return $this->belongsTo(TrainOperation::class, 'train_operation_id');
    }

    public function reporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reported_by');
    }

    public function categoryLabel(): string
    {
        return self::CATEGORIES[$this->category] ?? $this->category;
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? $this->status;
    }
}

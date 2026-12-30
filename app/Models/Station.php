<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'code',
    'name',
    'daop_id',
    'lintas_id',
    'km_position',
    'elevation_m',
    'station_class',
    'latitude',
    'longitude',
    'is_active',
])]
class Station extends Model
{
    public const STATION_CLASSES = [
        'Besar' => 'Stasiun Besar',
        'Kelas I' => 'Kelas I',
        'Kelas II' => 'Kelas II',
        'Kelas III' => 'Kelas III',
        'Halte' => 'Halte / Perhentian',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'km_position' => 'decimal:3',
            'elevation_m' => 'integer',
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
            'is_active' => 'boolean',
        ];
    }

    public function daop(): BelongsTo
    {
        return $this->belongsTo(Daop::class);
    }

    public function lintas(): BelongsTo
    {
        return $this->belongsTo(Lintas::class);
    }
}

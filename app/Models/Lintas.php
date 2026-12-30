<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['daop_id', 'code', 'name', 'track_type', 'length_km', 'is_active'])]
class Lintas extends Model
{
    public const TRACK_TYPES = [
        'double' => 'Jalur Ganda',
        'single' => 'Jalur Tunggal',
        'mixed' => 'Campuran (Tunggal/Ganda)',
    ];

    protected $table = 'lintas';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'length_km' => 'decimal:3',
            'is_active' => 'boolean',
        ];
    }

    public function daop(): BelongsTo
    {
        return $this->belongsTo(Daop::class);
    }

    public function stations(): HasMany
    {
        return $this->hasMany(Station::class);
    }

    public function trackTypeLabel(): string
    {
        return self::TRACK_TYPES[$this->track_type] ?? $this->track_type;
    }
}

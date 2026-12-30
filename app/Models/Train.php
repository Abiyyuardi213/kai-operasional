<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'gapeka_version_id',
    'train_number',
    'train_name',
    'category',
    'service_class',
    'origin_code',
    'destination_code',
    'relation',
    'is_active',
])]
class Train extends Model
{
    public const CATEGORIES = [
        'INTERCITY' => 'KA Penumpang Intercity',
        'BARANG' => 'KA Barang',
        'LOKAL' => 'KA Lokal / Perkotaan',
        'KOMUTER' => 'KRL / Commuter Line',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function gapekaVersion(): BelongsTo
    {
        return $this->belongsTo(GapekaVersion::class);
    }

    public function schedules(): HasMany
    {
        return $this->hasMany(TrainSchedule::class)->orderBy('stop_order');
    }

    public function categoryLabel(): string
    {
        return self::CATEGORIES[$this->category] ?? $this->category;
    }
}

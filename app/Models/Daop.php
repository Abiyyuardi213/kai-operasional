<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['code', 'name', 'headquarters', 'description', 'is_active'])]
class Daop extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function lintas(): HasMany
    {
        return $this->hasMany(Lintas::class);
    }

    public function stations(): HasMany
    {
        return $this->hasMany(Station::class);
    }
}

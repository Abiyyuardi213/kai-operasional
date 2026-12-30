<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'username', 'email', 'password', 'role_id', 'daop_code', 'is_active'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Operational Daop / Head Office codes for Java network.
     *
     * @var array<string, string>
     */
    public const DAOP_OPTIONS = [
        'PUSAT' => 'Kantor Pusat / Direktorat Operasi',
        'DAOP 1' => 'Daop 1 Jakarta',
        'DAOP 2' => 'Daop 2 Bandung',
        'DAOP 3' => 'Daop 3 Cirebon',
        'DAOP 4' => 'Daop 4 Semarang',
        'DAOP 5' => 'Daop 5 Purwokerto',
        'DAOP 6' => 'Daop 6 Yogyakarta',
        'DAOP 7' => 'Daop 7 Madiun',
        'DAOP 8' => 'Daop 8 Surabaya',
        'DAOP 9' => 'Daop 9 Jember',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    /**
     * Role assigned to the user.
     */
    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }

    /**
     * Human-readable label for the user's Daop code.
     */
    public function daopLabel(): string
    {
        if (! $this->daop_code) {
            return '-';
        }

        return self::DAOP_OPTIONS[$this->daop_code] ?? $this->daop_code;
    }
}

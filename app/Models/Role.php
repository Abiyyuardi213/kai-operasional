<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['role_name', 'display_name', 'description', 'is_admin_panel', 'is_active', 'permissions'])]
class Role extends Model
{
    /**
     * Available operational permissions across system modules.
     *
     * @var array<string, string>
     */
    public const AVAILABLE_PERMISSIONS = [
        'master.view' => 'Lihat Master Data (Daop, Lintas, Stasiun, GAPEKA)',
        'master.manage' => 'Kelola Master Data & Jadwal GAPEKA',
        'gapeka.import' => 'Import Dokumen GAPEKA DJKA',
        'monitoring.view' => 'Lihat Live Board & Grafik GAPEKA',
        'realisasi.input' => 'Input Realisasi Kedatangan/Keberangkatan (PPKA)',
        'gangguan.manage' => 'Catat & Kelola Andil Keterlambatan / Gangguan',
        'laporan.view' => 'Lihat & Ekspor Laporan OTP Operasi',
        'admin.users' => 'Kelola Pengguna Sistem',
        'admin.roles' => 'Kelola Peran & Hak Akses',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_admin_panel' => 'boolean',
            'is_active' => 'boolean',
            'permissions' => 'array',
        ];
    }

    /**
     * Users assigned to this role.
     */
    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    /**
     * Determine whether this role has access to admin panel menus.
     */
    public function isAdminPanelRole(): bool
    {
        return (bool) $this->is_admin_panel;
    }

    /**
     * Determine whether this role is the protected superadmin role.
     */
    public function isSuperAdmin(): bool
    {
        return strtolower($this->role_name) === 'superadmin';
    }

    /**
     * Check if the role grants a specific permission key.
     */
    public function hasPermission(string $permission): bool
    {
        if ($this->isSuperAdmin()) {
            return true;
        }

        return in_array($permission, $this->permissions ?? [], true);
    }
}

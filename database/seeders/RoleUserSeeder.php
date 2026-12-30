<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class RoleUserSeeder extends Seeder
{
    /**
     * Seed default operational roles and initial administrator account.
     */
    public function run(): void
    {
        $roles = [
            [
                'role_name' => 'superadmin',
                'display_name' => 'Super Admin',
                'description' => 'Akses penuh seluruh modul sistem operasional KAI.',
                'is_admin_panel' => true,
                'is_active' => true,
                'permissions' => array_keys(Role::AVAILABLE_PERMISSIONS),
            ],
            [
                'role_name' => 'pusat_operasi',
                'display_name' => 'Pusat Operasi',
                'description' => 'Pengendali dan monitoring operasi KA seluruh Daop Jawa.',
                'is_admin_panel' => true,
                'is_active' => true,
                'permissions' => [
                    'master.view', 'master.manage', 'gapeka.import',
                    'monitoring.view', 'gangguan.manage', 'laporan.view', 'admin.users',
                ],
            ],
            [
                'role_name' => 'pengendali_daop',
                'display_name' => 'Pengendali Daop',
                'description' => 'Pengendali operasi dan keterlambatan pada Daop terkait.',
                'is_admin_panel' => false,
                'is_active' => true,
                'permissions' => ['master.view', 'monitoring.view', 'gangguan.manage', 'laporan.view'],
            ],
            [
                'role_name' => 'ppka',
                'display_name' => 'PPKA Stasiun',
                'description' => 'Input realisasi kedatangan dan keberangkatan KA di stasiun.',
                'is_admin_panel' => false,
                'is_active' => true,
                'permissions' => ['monitoring.view', 'realisasi.input'],
            ],
            [
                'role_name' => 'viewer',
                'display_name' => 'Eksekutif / Viewer',
                'description' => 'Akses baca dashboard monitoring dan laporan OTP.',
                'is_admin_panel' => false,
                'is_active' => true,
                'permissions' => ['master.view', 'monitoring.view', 'laporan.view'],
            ],
        ];

        foreach ($roles as $roleData) {
            Role::updateOrCreate(
                ['role_name' => $roleData['role_name']],
                $roleData
            );
        }

        $superadminRole = Role::where('role_name', 'superadmin')->first();

        User::updateOrCreate(
            ['email' => 'admin@kai.id'],
            [
                'name' => 'Admin Operasi KAI',
                'username' => 'admin',
                'password' => Hash::make('password'),
                'role_id' => $superadminRole?->id,
                'daop_code' => 'PUSAT',
                'is_active' => true,
            ]
        );
    }
}

<?php

namespace Database\Seeders;

use App\Models\Daop;
use Illuminate\Database\Seeder;

class DaopSeeder extends Seeder
{
    /**
     * Seed Java Daerah Operasi (Daop 1 - Daop 9).
     */
    public function run(): void
    {
        $daops = [
            ['code' => 'DAOP 1', 'name' => 'Daerah Operasi 1 Jakarta', 'headquarters' => 'Jakarta'],
            ['code' => 'DAOP 2', 'name' => 'Daerah Operasi 2 Bandung', 'headquarters' => 'Bandung'],
            ['code' => 'DAOP 3', 'name' => 'Daerah Operasi 3 Cirebon', 'headquarters' => 'Cirebon'],
            ['code' => 'DAOP 4', 'name' => 'Daerah Operasi 4 Semarang', 'headquarters' => 'Semarang'],
            ['code' => 'DAOP 5', 'name' => 'Daerah Operasi 5 Purwokerto', 'headquarters' => 'Purwokerto'],
            ['code' => 'DAOP 6', 'name' => 'Daerah Operasi 6 Yogyakarta', 'headquarters' => 'Yogyakarta'],
            ['code' => 'DAOP 7', 'name' => 'Daerah Operasi 7 Madiun', 'headquarters' => 'Madiun'],
            ['code' => 'DAOP 8', 'name' => 'Daerah Operasi 8 Surabaya', 'headquarters' => 'Surabaya'],
            ['code' => 'DAOP 9', 'name' => 'Daerah Operasi 9 Jember', 'headquarters' => 'Jember'],
        ];

        foreach ($daops as $daop) {
            Daop::updateOrCreate(
                ['code' => $daop['code']],
                array_merge($daop, ['is_active' => true])
            );
        }
    }
}

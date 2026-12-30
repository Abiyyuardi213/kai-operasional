<?php

namespace Tests\Feature;

use App\Models\GapekaVersion;
use App\Models\Role;
use App\Models\Train;
use App\Models\User;
use App\Services\GapekaImportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GapekaManagementTest extends TestCase
{
    use RefreshDatabase;

    private function createUserWithPermissions(array $permissions): User
    {
        $role = Role::create([
            'role_name' => 'ops_'.uniqid(),
            'display_name' => 'Petugas Ops',
            'is_admin_panel' => false,
            'is_active' => true,
            'permissions' => $permissions,
        ]);

        return User::factory()->create([
            'role_id' => $role->id,
            'is_active' => true,
        ]);
    }

    public function test_unauthorized_user_cannot_access_gapeka_or_import(): void
    {
        $ppka = $this->createUserWithPermissions(['monitoring.view', 'realisasi.input']);

        $this->actingAs($ppka)->get('/master/gapeka')->assertForbidden();
        $this->actingAs($ppka)->get('/master/gapeka-import')->assertForbidden();
    }

    public function test_gapeka_import_service_imports_json_and_pages_render(): void
    {
        $manager = $this->createUserWithPermissions(['master.view', 'master.manage', 'gapeka.import']);

        $sampleJson = [
            'decree_number' => 'KP-DJKA 116 Tahun 2026',
            'effective_date' => '2026-12-01',
            'stations' => [
                ['code' => 'SBI', 'name' => 'Surabaya Pasarturi'],
                ['code' => 'SMT', 'name' => 'Semarang Tawang'],
                ['code' => 'GMR', 'name' => 'Gambir'],
            ],
            'trains' => [
                [
                    'train_number' => '1',
                    'train_name' => 'Anggrek',
                    'category' => 'INTERCITY',
                    'origin_code' => 'SBI',
                    'destination_code' => 'GMR',
                    'relation' => 'SBI - GMR',
                    'schedules' => [
                        [
                            'stop_order' => 1,
                            'station_code' => 'SBI',
                            'station_name' => 'Surabaya Pasarturi',
                            'max_speed_kmh' => 115,
                            'arrival_time' => null,
                            'departure_time' => '23:30:00',
                            'is_pass_through' => false,
                            'day_offset' => 0,
                            'crossing_note' => null,
                        ],
                        [
                            'stop_order' => 2,
                            'station_code' => 'SMT',
                            'station_name' => 'Semarang Tawang',
                            'max_speed_kmh' => 50,
                            'arrival_time' => '02:15:00',
                            'departure_time' => '02:20:00',
                            'is_pass_through' => false,
                            'day_offset' => 1,
                            'crossing_note' => '// ka 2509',
                        ],
                        [
                            'stop_order' => 3,
                            'station_code' => 'GMR',
                            'station_name' => 'Gambir',
                            'max_speed_kmh' => 100,
                            'arrival_time' => '08:05:00',
                            'departure_time' => null,
                            'is_pass_through' => false,
                            'day_offset' => 1,
                            'crossing_note' => null,
                        ],
                    ],
                ],
            ],
        ];

        $tmpPath = storage_path('app/private/test_gapeka_'.uniqid().'.json');
        file_put_contents($tmpPath, json_encode($sampleJson));

        try {
            $result = app(GapekaImportService::class)->importFromJsonFile($tmpPath, [
                'code' => 'GAPEKA-2026-TEST',
                'name' => 'GAPEKA 2026 Test',
                'is_active' => true,
            ]);

            $this->assertSame(3, $result['stations_created']);
            $this->assertSame(1, $result['trains_imported']);
            $this->assertSame(3, $result['schedules_imported']);
            $this->assertDatabaseHas('stations', ['code' => 'SBI', 'name' => 'Surabaya Pasarturi']);
            $this->assertDatabaseHas('trains', ['train_number' => '1', 'train_name' => 'Anggrek']);
            $this->assertDatabaseHas('train_schedules', ['station_code' => 'SMT', 'day_offset' => 1]);

            $train = Train::where('train_number', '1')->firstOrFail();

            $this->actingAs($manager)
                ->get('/master/gapeka?q=Anggrek')
                ->assertOk()
                ->assertSee('Anggrek')
                ->assertSee('SBI - GMR');

            $this->actingAs($manager)
                ->get('/master/gapeka/trains/'.$train->id)
                ->assertOk()
                ->assertSee('Semarang Tawang')
                ->assertSee('H+1')
                ->assertSee('// ka 2509');

            $this->actingAs($manager)
                ->get('/master/gapeka-import')
                ->assertOk()
                ->assertSee('Form Import Dokumen GAPEKA');
        } finally {
            @unlink($tmpPath);
        }
    }

    public function test_manager_can_activate_another_gapeka_version(): void
    {
        $manager = $this->createUserWithPermissions(['master.view', 'master.manage']);

        $v1 = GapekaVersion::create(['code' => 'V1', 'name' => 'Versi 1', 'is_active' => true]);
        $v2 = GapekaVersion::create(['code' => 'V2', 'name' => 'Versi 2', 'is_active' => false]);

        $this->actingAs($manager)
            ->patch('/master/gapeka/versions/'.$v2->id.'/activate')
            ->assertRedirect('/master/gapeka?gapeka_version_id='.$v2->id);

        $this->assertFalse($v1->fresh()->is_active);
        $this->assertTrue($v2->fresh()->is_active);
    }
}

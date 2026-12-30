<?php

namespace Tests\Feature;

use App\Models\GapekaVersion;
use App\Models\Role;
use App\Models\Station;
use App\Models\Train;
use App\Models\TrainOperation;
use App\Models\TrainSchedule;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InteractiveMapTest extends TestCase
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

    public function test_user_without_monitoring_permission_receives_403(): void
    {
        $noAccess = $this->createUserWithPermissions(['master.view']);

        $this->actingAs($noAccess)->get('/monitoring/peta-interaktif')->assertForbidden();
        $this->actingAs($noAccess)->get('/monitoring/peta-interaktif/trains')->assertForbidden();
    }

    public function test_interactive_map_interpolates_train_position_and_applies_delay(): void
    {
        $viewer = $this->createUserWithPermissions(['monitoring.view']);

        Station::create([
            'code' => 'GMR',
            'name' => 'Gambir',
            'latitude' => -6.0000000,
            'longitude' => 106.0000000,
            'is_active' => true,
        ]);

        Station::create([
            'code' => 'CN',
            'name' => 'Cirebon',
            'latitude' => -7.0000000,
            'longitude' => 108.0000000,
            'is_active' => true,
        ]);

        $version = GapekaVersion::create([
            'code' => 'GAPEKA-2026-JAWA',
            'name' => 'GAPEKA 2026',
            'is_active' => true,
        ]);

        $train = Train::create([
            'gapeka_version_id' => $version->id,
            'train_number' => '10',
            'train_name' => 'Argo Cheribon',
            'category' => 'INTERCITY',
            'origin_code' => 'GMR',
            'destination_code' => 'CN',
            'relation' => 'GMR - CN',
            'is_active' => true,
        ]);

        TrainSchedule::create([
            'train_id' => $train->id,
            'station_code' => 'GMR',
            'station_name' => 'Gambir',
            'stop_order' => 1,
            'departure_time' => '08:00:00',
            'day_offset' => 0,
        ]);

        TrainSchedule::create([
            'train_id' => $train->id,
            'station_code' => 'CN',
            'station_name' => 'Cirebon',
            'stop_order' => 2,
            'arrival_time' => '10:00:00',
            'day_offset' => 0,
            'max_speed_kmh' => 120,
        ]);

        $this->actingAs($viewer)
            ->get('/monitoring/peta-interaktif')
            ->assertOk()
            ->assertSee('kaiRailMap');

        $today = '2026-12-29';

        // At 09:00 (midpoint between 08:00 and 10:00), progress should be 50%: lat=-6.5, lng=107.0
        $this->actingAs($viewer)
            ->getJson('/monitoring/peta-interaktif/trains?date='.$today.'&time=09:00')
            ->assertOk()
            ->assertJsonPath('total_active', 1)
            ->assertJsonPath('trains.0.train_number', '10')
            ->assertJsonPath('trains.0.progress_pct', 50)
            ->assertJsonPath('trains.0.lat', -6.5)
            ->assertJsonPath('trains.0.lng', 107);

        // If train has +30 min delay, at 09:00 it is only 30 min into a 120 min leg => 25%
        TrainOperation::create([
            'train_id' => $train->id,
            'operational_date' => $today,
            'status' => 'RUNNING',
            'last_delay_minutes' => 30,
        ]);

        $this->actingAs($viewer)
            ->getJson('/monitoring/peta-interaktif/trains?date='.$today.'&time=09:00')
            ->assertOk()
            ->assertJsonPath('trains.0.progress_pct', 25)
            ->assertJsonPath('trains.0.delay_minutes', 30);
    }
}

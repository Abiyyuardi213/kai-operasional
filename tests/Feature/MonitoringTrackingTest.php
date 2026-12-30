<?php

namespace Tests\Feature;

use App\Models\GapekaVersion;
use App\Models\Role;
use App\Models\Train;
use App\Models\TrainOperation;
use App\Models\TrainSchedule;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MonitoringTrackingTest extends TestCase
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

    private function createNightTrainWithSchedules(): array
    {
        $version = GapekaVersion::create([
            'code' => 'GAPEKA-2026-JAWA',
            'name' => 'GAPEKA 2026',
            'is_active' => true,
        ]);

        $train = Train::create([
            'gapeka_version_id' => $version->id,
            'train_number' => '75',
            'train_name' => 'Pandialungan Malam',
            'category' => 'INTERCITY',
            'origin_code' => 'GMR',
            'destination_code' => 'CN',
            'relation' => 'GMR - CN',
            'is_active' => true,
        ]);

        $origin = TrainSchedule::create([
            'train_id' => $train->id,
            'station_code' => 'GMR',
            'station_name' => 'Gambir',
            'stop_order' => 1,
            'departure_time' => '23:55:00',
            'day_offset' => 0,
        ]);

        $mid = TrainSchedule::create([
            'train_id' => $train->id,
            'station_code' => 'CKP',
            'station_name' => 'Cikampek',
            'stop_order' => 2,
            'arrival_time' => '00:50:00',
            'departure_time' => '00:55:00',
            'day_offset' => 1,
        ]);

        $dest = TrainSchedule::create([
            'train_id' => $train->id,
            'station_code' => 'CN',
            'station_name' => 'Cirebon',
            'stop_order' => 3,
            'arrival_time' => '02:30:00',
            'day_offset' => 1,
        ]);

        return [$train, $origin, $mid, $dest];
    }

    public function test_permissions_are_enforced_for_monitoring_and_realization(): void
    {
        $viewer = $this->createUserWithPermissions(['monitoring.view']);
        $noAccess = $this->createUserWithPermissions(['master.view']);

        $this->actingAs($noAccess)->get('/monitoring/live-board')->assertForbidden();
        $this->actingAs($viewer)->get('/monitoring/live-board')->assertOk();
        $this->actingAs($viewer)->get('/monitoring/realisasi-ppka')->assertForbidden();
    }

    public function test_ppka_can_record_cross_midnight_realization_and_complete_trip(): void
    {
        $ppka = $this->createUserWithPermissions(['monitoring.view', 'realisasi.input']);
        [$train, $origin, $mid, $dest] = $this->createNightTrainWithSchedules();
        $opDate = now()->toDateString();

        // 1. Origin on-time departure
        $this->actingAs($ppka)
            ->post('/monitoring/realisasi-ppka', [
                'train_id' => $train->id,
                'train_schedule_id' => $origin->id,
                'operational_date' => $opDate,
                'actual_departure_time' => '23:55',
            ])
            ->assertRedirect();

        $operation = TrainOperation::where('train_id', $train->id)
            ->whereDate('operational_date', $opDate)
            ->firstOrFail();

        $this->assertSame('RUNNING', $operation->status);
        $this->assertSame(0, $operation->last_delay_minutes);

        // 2. Cross-midnight H+1 delayed departure (+10 min)
        $this->actingAs($ppka)
            ->post('/monitoring/realisasi-ppka', [
                'train_id' => $train->id,
                'train_schedule_id' => $mid->id,
                'operational_date' => $opDate,
                'actual_arrival_time' => '00:55',
                'actual_departure_time' => '01:05',
            ])
            ->assertRedirect();

        $operation->refresh();
        $this->assertSame('RUNNING', $operation->status);
        $this->assertSame('CKP', $operation->last_station_code);
        $this->assertSame(10, $operation->last_delay_minutes);

        // 3. Live board shows delayed train
        $this->actingAs($ppka)
            ->get('/monitoring/live-board?date='.$opDate.'&status=DELAYED')
            ->assertOk()
            ->assertSee('Pandialungan Malam')
            ->assertSee('+10 mnt');

        // 4. Final destination arrival completes operation
        $this->actingAs($ppka)
            ->post('/monitoring/realisasi-ppka', [
                'train_id' => $train->id,
                'train_schedule_id' => $dest->id,
                'operational_date' => $opDate,
                'actual_arrival_time' => '02:30',
            ])
            ->assertRedirect();

        $operation->refresh();
        $this->assertSame('COMPLETED', $operation->status);
        $this->assertSame('CN', $operation->last_station_code);
        $this->assertSame(0, $operation->last_delay_minutes);

        // 5. Dashboard reflects today's operation
        $this->actingAs($ppka)
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('100%');
    }
}

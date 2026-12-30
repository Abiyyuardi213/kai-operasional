<?php

namespace Tests\Feature;

use App\Models\GapekaVersion;
use App\Models\Role;
use App\Models\Train;
use App\Models\TrainIncident;
use App\Models\TrainOperation;
use App\Models\TrainSchedule;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReportsAndChartTest extends TestCase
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

    public function test_permissions_are_enforced_for_reports(): void
    {
        $ppka = $this->createUserWithPermissions(['monitoring.view', 'realisasi.input']);

        $this->actingAs($ppka)->get('/laporan/gangguan')->assertForbidden();
        $this->actingAs($ppka)->get('/laporan/otp')->assertForbidden();
        $this->actingAs($ppka)->get('/laporan/otp/export')->assertForbidden();
    }

    public function test_grafik_gapeka_and_incident_and_otp_report_work(): void
    {
        $manager = $this->createUserWithPermissions([
            'monitoring.view',
            'gangguan.manage',
            'laporan.view',
        ]);

        $version = GapekaVersion::create([
            'code' => 'GAPEKA-2026-JAWA',
            'name' => 'GAPEKA 2026',
            'is_active' => true,
        ]);

        $train = Train::create([
            'gapeka_version_id' => $version->id,
            'train_number' => '1',
            'train_name' => 'Anggrek',
            'category' => 'INTERCITY',
            'origin_code' => 'SBI',
            'destination_code' => 'GMR',
            'relation' => 'SBI - GMR',
            'is_active' => true,
        ]);

        TrainSchedule::create([
            'train_id' => $train->id,
            'station_code' => 'SBI',
            'station_name' => 'Surabaya Pasarturi',
            'stop_order' => 1,
            'departure_time' => '08:15:00',
            'day_offset' => 0,
        ]);

        $today = now()->toDateString();

        TrainOperation::create([
            'train_id' => $train->id,
            'operational_date' => $today,
            'status' => 'RUNNING',
            'last_station_code' => 'SBI',
            'last_station_name' => 'Surabaya Pasarturi',
            'last_delay_minutes' => 15,
        ]);

        // 1. Grafik GAPEKA renders
        $this->actingAs($manager)
            ->get('/monitoring/grafik-gapeka?date='.$today.'&train_id='.$train->id)
            ->assertOk()
            ->assertSee('Anggrek')
            ->assertSee('gapekaChart');

        // 2. Store, resolve, and delete incident
        $this->actingAs($manager)
            ->post('/laporan/gangguan', [
                'train_id' => $train->id,
                'incident_date' => $today,
                'station_code' => 'sbi',
                'category' => 'PRASARANA',
                'delay_minutes' => 15,
                'title' => 'Gangguan wesel SBI',
            ])
            ->assertRedirect();

        $incident = TrainIncident::firstOrFail();
        $this->assertSame('SBI', $incident->station_code);
        $this->assertSame('OPEN', $incident->status);

        $this->actingAs($manager)
            ->get('/laporan/gangguan?date_from='.$today.'&date_to='.$today)
            ->assertOk()
            ->assertSee('Gangguan wesel SBI')
            ->assertSee('15');

        $this->actingAs($manager)
            ->patch('/laporan/gangguan/'.$incident->id.'/resolve')
            ->assertRedirect();
        $this->assertSame('RESOLVED', $incident->fresh()->status);

        // 3. OTP report & CSV export
        $this->actingAs($manager)
            ->get('/laporan/otp?date_from='.$today.'&date_to='.$today)
            ->assertOk()
            ->assertSee('Anggrek')
            ->assertSee('+15 mnt');

        $csvResponse = $this->actingAs($manager)
            ->get('/laporan/otp/export?date_from='.$today.'&date_to='.$today);

        $csvResponse->assertOk();
        $this->assertStringContainsString('text/csv', (string) $csvResponse->headers->get('Content-Type'));
        $this->assertStringContainsString('Anggrek', $csvResponse->streamedContent());

        // 4. Delete incident
        $this->actingAs($manager)
            ->delete('/laporan/gangguan/'.$incident->id)
            ->assertRedirect();
        $this->assertDatabaseMissing('train_incidents', ['id' => $incident->id]);
    }
}

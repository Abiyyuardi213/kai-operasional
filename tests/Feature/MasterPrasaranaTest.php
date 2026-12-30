<?php

namespace Tests\Feature;

use App\Models\Daop;
use App\Models\Lintas;
use App\Models\Role;
use App\Models\Station;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MasterPrasaranaTest extends TestCase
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

    public function test_user_without_master_view_permission_receives_403(): void
    {
        $ppka = $this->createUserWithPermissions(['monitoring.view', 'realisasi.input']);

        $this->actingAs($ppka)->get('/master/daop-lintas')->assertForbidden();
        $this->actingAs($ppka)->get('/master/stasiun')->assertForbidden();
    }

    public function test_viewer_can_view_master_but_cannot_mutate(): void
    {
        $viewer = $this->createUserWithPermissions(['master.view']);

        $this->actingAs($viewer)->get('/master/daop-lintas')->assertOk();
        $this->actingAs($viewer)->get('/master/stasiun')->assertOk();

        $this->actingAs($viewer)->post('/master/daop', [
            'code' => 'DAOP 1',
            'name' => 'Daerah Operasi 1 Jakarta',
        ])->assertForbidden();
    }

    public function test_manager_can_crud_daop_lintas_and_station(): void
    {
        $manager = $this->createUserWithPermissions(['master.view', 'master.manage']);

        $this->actingAs($manager)->post('/master/daop', [
            'code' => 'daop 1',
            'name' => 'Daerah Operasi 1 Jakarta',
            'headquarters' => 'Jakarta',
            'is_active' => '1',
        ])->assertRedirect('/master/daop-lintas');

        $daop = Daop::where('code', 'DAOP 1')->firstOrFail();

        $this->actingAs($manager)->post('/master/lintas', [
            'daop_id' => $daop->id,
            'code' => 'jak-ckp',
            'name' => 'Jakarta Kota - Cikampek',
            'track_type' => 'double',
            'length_km' => '84.500',
            'is_active' => '1',
        ])->assertRedirect('/master/daop-lintas');

        $lintas = Lintas::where('code', 'JAK-CKP')->firstOrFail();

        $this->actingAs($manager)->post('/master/stasiun', [
            'code' => 'gmr',
            'name' => 'Gambir',
            'daop_id' => $daop->id,
            'lintas_id' => $lintas->id,
            'km_position' => '4.250',
            'elevation_m' => '16',
            'station_class' => 'Besar',
            'is_active' => '1',
        ])->assertRedirect('/master/stasiun');

        $station = Station::where('code', 'GMR')->firstOrFail();

        $this->actingAs($manager)
            ->get('/master/stasiun/'.$station->id)
            ->assertOk()
            ->assertSee('Gambir')
            ->assertSee('DAOP 1');

        $this->actingAs($manager)
            ->put('/master/stasiun/'.$station->id, [
                'code' => 'GMR',
                'name' => 'Gambir Baru',
                'daop_id' => $daop->id,
                'lintas_id' => $lintas->id,
                'is_active' => '1',
            ])
            ->assertRedirect('/master/stasiun');

        $this->assertDatabaseHas('stations', [
            'id' => $station->id,
            'name' => 'Gambir Baru',
        ]);

        // Daop/Lintas cannot be deleted while station exists
        $this->actingAs($manager)->delete('/master/lintas/'.$lintas->id)->assertRedirect();
        $this->assertDatabaseHas('lintas', ['id' => $lintas->id]);

        // Delete station, then lintas, then daop
        $this->actingAs($manager)->delete('/master/stasiun/'.$station->id)->assertRedirect('/master/stasiun');
        $this->actingAs($manager)->delete('/master/lintas/'.$lintas->id)->assertRedirect('/master/daop-lintas');
        $this->actingAs($manager)->delete('/master/daop/'.$daop->id)->assertRedirect('/master/daop-lintas');

        $this->assertDatabaseMissing('stations', ['id' => $station->id]);
        $this->assertDatabaseMissing('lintas', ['id' => $lintas->id]);
        $this->assertDatabaseMissing('daops', ['id' => $daop->id]);
    }
}

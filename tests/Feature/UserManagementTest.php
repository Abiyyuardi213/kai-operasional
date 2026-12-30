<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    private function createAdminAndPpkaRoles(): array
    {
        $adminRole = Role::create([
            'role_name' => 'superadmin',
            'display_name' => 'Super Admin',
            'is_admin_panel' => true,
            'is_active' => true,
            'permissions' => array_keys(Role::AVAILABLE_PERMISSIONS),
        ]);

        $ppkaRole = Role::create([
            'role_name' => 'ppka',
            'display_name' => 'PPKA Stasiun',
            'is_admin_panel' => false,
            'is_active' => true,
            'permissions' => ['monitoring.view', 'realisasi.input'],
        ]);

        $admin = User::factory()->create([
            'username' => 'admin',
            'role_id' => $adminRole->id,
            'daop_code' => 'PUSAT',
            'is_active' => true,
        ]);

        return [$admin, $ppkaRole];
    }

    public function test_non_admin_user_receives_403_for_user_management(): void
    {
        [, $ppkaRole] = $this->createAdminAndPpkaRoles();

        $ppkaUser = User::factory()->create([
            'role_id' => $ppkaRole->id,
            'is_active' => true,
        ]);

        $this->actingAs($ppkaUser)
            ->get('/admin/users')
            ->assertForbidden();
    }

    public function test_admin_can_list_and_filter_users(): void
    {
        [$admin, $ppkaRole] = $this->createAdminAndPpkaRoles();

        User::factory()->create([
            'name' => 'Petugas Gambir',
            'username' => 'ppka_gmr',
            'email' => 'ppka.gmr@kai.id',
            'role_id' => $ppkaRole->id,
            'daop_code' => 'DAOP 1',
            'is_active' => true,
        ]);

        User::factory()->create([
            'name' => 'Petugas Bandung',
            'username' => 'ppka_bd_filter',
            'email' => 'ppka.bd.filter@kai.id',
            'role_id' => $ppkaRole->id,
            'daop_code' => 'DAOP 2',
            'is_active' => true,
        ]);

        $this->actingAs($admin)
            ->get('/admin/users?daop_code=DAOP+1&q=Gambir')
            ->assertOk()
            ->assertSee('Petugas Gambir')
            ->assertDontSee('Petugas Bandung');
    }

    public function test_admin_can_create_show_and_update_user(): void
    {
        [$admin, $ppkaRole] = $this->createAdminAndPpkaRoles();

        $this->actingAs($admin)
            ->post('/admin/users', [
                'name' => 'PPKA Bandung',
                'username' => 'ppka_bd',
                'email' => 'ppka.bd@kai.id',
                'password' => 'rahasia123',
                'password_confirmation' => 'rahasia123',
                'role_id' => $ppkaRole->id,
                'daop_code' => 'DAOP 2',
                'is_active' => '1',
            ])
            ->assertRedirect('/admin/users');

        $created = User::where('username', 'ppka_bd')->firstOrFail();
        $this->assertTrue(Hash::check('rahasia123', $created->password));

        $this->actingAs($admin)
            ->get('/admin/users/'.$created->id)
            ->assertOk()
            ->assertSee('PPKA Bandung')
            ->assertSee('Daop 2 Bandung');

        $this->actingAs($admin)
            ->put('/admin/users/'.$created->id, [
                'name' => 'PPKA Bandung Updated',
                'username' => 'ppka_bd',
                'email' => 'ppka.bd@kai.id',
                'password' => '',
                'password_confirmation' => '',
                'role_id' => $ppkaRole->id,
                'daop_code' => 'DAOP 2',
                'is_active' => '1',
            ])
            ->assertRedirect('/admin/users');

        $this->assertDatabaseHas('users', [
            'id' => $created->id,
            'name' => 'PPKA Bandung Updated',
        ]);
        $this->assertTrue(Hash::check('rahasia123', $created->fresh()->password));
    }

    public function test_admin_can_toggle_and_delete_other_user_but_not_self(): void
    {
        [$admin, $ppkaRole] = $this->createAdminAndPpkaRoles();

        $other = User::factory()->create([
            'username' => 'ppka_yk',
            'role_id' => $ppkaRole->id,
            'is_active' => true,
        ]);

        $this->actingAs($admin)
            ->patchJson('/admin/users/'.$other->id.'/toggle-status')
            ->assertOk()
            ->assertJson(['is_active' => false]);

        $this->assertFalse($other->fresh()->is_active);

        $this->actingAs($admin)
            ->patchJson('/admin/users/'.$admin->id.'/toggle-status')
            ->assertStatus(422);

        $this->actingAs($admin)
            ->delete('/admin/users/'.$admin->id)
            ->assertRedirect();
        $this->assertDatabaseHas('users', ['id' => $admin->id]);

        $this->actingAs($admin)
            ->delete('/admin/users/'.$other->id)
            ->assertRedirect('/admin/users');
        $this->assertDatabaseMissing('users', ['id' => $other->id]);
    }
}

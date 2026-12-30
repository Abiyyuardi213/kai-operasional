<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoleManagementTest extends TestCase
{
    use RefreshDatabase;

    private function createAdminUser(): User
    {
        $role = Role::create([
            'role_name' => 'superadmin',
            'display_name' => 'Super Admin',
            'is_admin_panel' => true,
            'is_active' => true,
            'permissions' => array_keys(Role::AVAILABLE_PERMISSIONS),
        ]);

        return User::factory()->create([
            'role_id' => $role->id,
            'is_active' => true,
        ]);
    }

    public function test_non_admin_user_receives_403_for_role_management(): void
    {
        $ppkaRole = Role::create([
            'role_name' => 'ppka',
            'display_name' => 'PPKA Stasiun',
            'is_admin_panel' => false,
            'is_active' => true,
        ]);

        $ppkaUser = User::factory()->create([
            'role_id' => $ppkaRole->id,
            'is_active' => true,
        ]);

        $this->actingAs($ppkaUser)
            ->get('/admin/roles')
            ->assertForbidden();
    }

    public function test_admin_can_list_and_filter_roles(): void
    {
        $admin = $this->createAdminUser();

        Role::create([
            'role_name' => 'ppka',
            'display_name' => 'PPKA Stasiun',
            'description' => 'Input realisasi stasiun',
            'is_admin_panel' => false,
            'is_active' => true,
        ]);

        Role::create([
            'role_name' => 'arsip_role',
            'display_name' => 'Peran Nonaktif',
            'is_admin_panel' => false,
            'is_active' => false,
        ]);

        $this->actingAs($admin)
            ->get('/admin/roles?status=1&q=PPKA')
            ->assertOk()
            ->assertSee('PPKA Stasiun')
            ->assertDontSee('Peran Nonaktif');
    }

    public function test_admin_can_create_show_and_update_role(): void
    {
        $admin = $this->createAdminUser();

        $this->actingAs($admin)
            ->post('/admin/roles', [
                'role_name' => 'pengendali_daop',
                'display_name' => 'Pengendali Daop',
                'description' => 'Monitoring operasional per Daop',
                'is_admin_panel' => '0',
                'is_active' => '1',
                'permissions' => ['monitoring.view', 'gangguan.manage'],
            ])
            ->assertRedirect('/admin/roles');

        $role = Role::where('role_name', 'pengendali_daop')->firstOrFail();
        $this->assertSame(['monitoring.view', 'gangguan.manage'], $role->permissions);

        $this->actingAs($admin)
            ->get('/admin/roles/'.$role->id)
            ->assertOk()
            ->assertSee('Pengendali Daop');

        $this->actingAs($admin)
            ->put('/admin/roles/'.$role->id, [
                'role_name' => 'pengendali_daop',
                'display_name' => 'Pengendali Operasi Daop',
                'description' => 'Diperbarui',
                'is_admin_panel' => '1',
                'is_active' => '1',
                'permissions' => ['monitoring.view'],
            ])
            ->assertRedirect('/admin/roles');

        $this->assertDatabaseHas('roles', [
            'id' => $role->id,
            'display_name' => 'Pengendali Operasi Daop',
            'is_admin_panel' => 1,
        ]);
    }

    public function test_admin_can_toggle_status_and_cannot_deactivate_superadmin(): void
    {
        $admin = $this->createAdminUser();
        $superadminRole = $admin->role;

        $viewerRole = Role::create([
            'role_name' => 'viewer',
            'display_name' => 'Viewer',
            'is_admin_panel' => false,
            'is_active' => true,
        ]);

        $this->actingAs($admin)
            ->patchJson('/admin/roles/'.$viewerRole->id.'/toggle-status')
            ->assertOk()
            ->assertJson(['is_active' => false]);

        $this->assertFalse($viewerRole->fresh()->is_active);

        $this->actingAs($admin)
            ->patchJson('/admin/roles/'.$superadminRole->id.'/toggle-status')
            ->assertStatus(422);
    }

    public function test_admin_can_delete_unused_role_but_not_role_with_users(): void
    {
        $admin = $this->createAdminUser();

        $unusedRole = Role::create([
            'role_name' => 'temp_role',
            'display_name' => 'Temporary',
            'is_admin_panel' => false,
            'is_active' => true,
        ]);

        $usedRole = Role::create([
            'role_name' => 'ppka',
            'display_name' => 'PPKA',
            'is_admin_panel' => false,
            'is_active' => true,
        ]);
        User::factory()->create(['role_id' => $usedRole->id]);

        $this->actingAs($admin)
            ->delete('/admin/roles/'.$usedRole->id)
            ->assertRedirect();
        $this->assertDatabaseHas('roles', ['id' => $usedRole->id]);

        $this->actingAs($admin)
            ->delete('/admin/roles/'.$unusedRole->id)
            ->assertRedirect('/admin/roles');
        $this->assertDatabaseMissing('roles', ['id' => $unusedRole->id]);
    }
}

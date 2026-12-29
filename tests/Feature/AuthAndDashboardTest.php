<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthAndDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login_from_root_and_dashboard(): void
    {
        $this->get('/')->assertRedirect('/login');
        $this->get('/dashboard')->assertRedirect('/login');
    }

    public function test_user_can_login_with_username_and_access_dashboard(): void
    {
        $role = Role::create([
            'role_name' => 'superadmin',
            'display_name' => 'Super Admin',
            'is_admin_panel' => true,
        ]);

        $user = User::create([
            'name' => 'Admin Operasi KAI',
            'username' => 'admin',
            'email' => 'admin@kai.id',
            'password' => Hash::make('password'),
            'role_id' => $role->id,
            'daop_code' => 'PUSAT',
            'is_active' => true,
        ]);

        $response = $this->post('/login', [
            'login' => 'admin',
            'password' => 'password',
        ]);

        $response->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($user);

        $this->get('/dashboard')
            ->assertOk()
            ->assertSee('Dashboard Operasional KA (GAPEKA 2026)')
            ->assertSee('Master GAPEKA')
            ->assertSee('Monitoring KA');
    }

    public function test_authenticated_user_can_logout(): void
    {
        $user = User::factory()->create(['is_active' => true]);

        $this->actingAs($user)
            ->post('/logout')
            ->assertRedirect('/login');

        $this->assertGuest();
    }
}

<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoleAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_each_role_is_redirected_to_its_dashboard(): void
    {
        foreach ([
            UserRole::Client->value => 'client.dashboard',
            UserRole::Secretary->value => 'secretary.dashboard',
            UserRole::Admin->value => 'admin.dashboard',
        ] as $role => $route) {
            $user = User::factory()->create(['role' => $role]);
            $this->actingAs($user)->get(route('dashboard'))->assertRedirect(route($route));
        }
    }

    public function test_client_cannot_access_staff_areas(): void
    {
        $client = User::factory()->create(['role' => UserRole::Client]);

        $this->actingAs($client)->get(route('secretary.dashboard'))->assertForbidden();
        $this->actingAs($client)->get(route('admin.dashboard'))->assertForbidden();
    }

    public function test_admin_can_access_secretary_and_admin_areas(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);

        $this->actingAs($admin)->get(route('secretary.dashboard'))->assertOk();
        $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk();
    }

    public function test_create_admin_command_creates_a_secure_admin(): void
    {
        $this->artisan('app:create-admin', [
            '--name' => 'Administrateur',
            '--phone' => '770000001',
            '--email' => 'admin@example.com',
            '--password' => 'AdminSecret123',
        ])->assertSuccessful();

        $this->assertDatabaseHas('users', ['phone' => '770000001', 'role' => UserRole::Admin->value, 'is_active' => true]);
    }
}

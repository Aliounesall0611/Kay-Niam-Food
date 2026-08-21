<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Database\Seeders\StaffSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class StaffSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_staff_seeder_creates_admin_and_secretary_accounts(): void
    {
        $this->seed(StaffSeeder::class);

        $admin = User::query()->where('email', 'admin@gmail.com')->firstOrFail();
        $secretary = User::query()->where('email', 'secretaire@gmail.com')->firstOrFail();

        $this->assertSame(UserRole::Admin, $admin->role);
        $this->assertTrue(Hash::check('admin123', $admin->password));
        $this->assertSame(UserRole::Secretary, $secretary->role);
        $this->assertTrue(Hash::check('secretaire123', $secretary->password));
    }

    public function test_public_registration_always_creates_a_client(): void
    {
        $this->post(route('register'), [
            'name' => 'Client public',
            'phone' => '771112233',
            'email' => 'public@example.com',
            'password' => 'client123',
            'password_confirmation' => 'client123',
            'role' => UserRole::Admin->value,
        ])->assertRedirect(route('login'));

        $this->assertGuest();
        $this->assertDatabaseHas('users', [
            'email' => 'public@example.com',
            'role' => UserRole::Client->value,
        ]);
    }
}

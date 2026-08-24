<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use RuntimeException;

class StaffSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->environment('production')) {
            $this->seedProductionAdmin();

            return;
        }

        $staff = [
            [
                'name' => 'Administrateur',
                'phone' => '770000001',
                'email' => 'admin@gmail.com',
                'password' => 'admin123',
                'role' => UserRole::Admin,
            ],
            [
                'name' => 'Secrétaire',
                'phone' => '770000002',
                'email' => 'secretaire@gmail.com',
                'password' => 'secretaire123',
                'role' => UserRole::Secretary,
            ],
        ];

        foreach ($staff as $account) {
            User::query()->updateOrCreate(
                ['email' => $account['email']],
                [
                    'name' => $account['name'],
                    'phone' => $account['phone'],
                    'password' => Hash::make($account['password']),
                    'role' => $account['role'],
                    'is_active' => true,
                ],
            );
        }
    }

    private function seedProductionAdmin(): void
    {
        if (! config('staff.bootstrap.enabled')) {
            $this->command?->info('Seeder administrateur désactivé.');

            return;
        }

        foreach ([[UserRole::Admin, config('staff.bootstrap.admin')], [UserRole::Secretary, config('staff.bootstrap.secretary')]] as [$role, $data]) {
            $this->seedProductionStaff($role, $data);
        }
    }

    private function seedProductionStaff(UserRole $role, mixed $data): void
    {
        $email = is_array($data) ? ($data['email'] ?? null) : null;
        $password = is_array($data) ? ($data['password'] ?? null) : null;

        if (! is_string($email) || $email === '' || ! is_string($password) || $password === '') {
            return;
        }

        if (User::query()->where('email', $email)->exists()) {
            $this->command?->info("Le compte {$email} existe déjà ; son mot de passe reste inchangé.");

            return;
        }

        $validator = Validator::make($data, [
            'name' => ['required', 'string', 'max:160'],
            'phone' => ['required', 'string', 'max:30', Rule::unique('users', 'phone')],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')],
            'password' => ['required', Password::min(12)->letters()->mixedCase()->numbers()->symbols()],
        ]);

        if ($validator->fails()) {
            throw new RuntimeException(
                "Variables STAFF_* invalides ou mot de passe trop faible pour {$email}.",
            );
        }

        $validated = $validator->validated();
        User::query()->create([
            'name' => $validated['name'],
            'phone' => $validated['phone'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'role' => $role,
            'is_active' => true,
        ]);

        $this->command?->info("Le compte {$email} a été créé par le seeder sécurisé.");
    }
}

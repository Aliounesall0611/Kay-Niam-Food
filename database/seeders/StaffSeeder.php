<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use LogicException;

class StaffSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->environment('production')) {
            throw new LogicException(
                'StaffSeeder contient des identifiants par défaut et ne doit pas être exécuté en production.',
            );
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
}

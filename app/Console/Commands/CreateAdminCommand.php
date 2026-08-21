<?php

namespace App\Console\Commands;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

class CreateAdminCommand extends Command
{
    protected $signature = 'app:create-admin
        {--name= : Nom complet}
        {--phone= : Numéro de téléphone unique}
        {--email= : Adresse électronique facultative}
        {--password= : Mot de passe (déconseillé dans l’historique du terminal)}';

    protected $description = 'Crée un compte administrateur Kaay Niam Food de manière sécurisée';

    public function handle(): int
    {
        $name = $this->option('name') ?: $this->ask('Nom complet');
        $phone = $this->option('phone') ?: $this->ask('Numéro de téléphone');
        $email = $this->option('email') ?: $this->ask('Adresse électronique (facultative)');
        $password = $this->option('password') ?: $this->secret('Mot de passe (12 caractères minimum)');
        $confirmation = $this->option('password') ? $password : $this->secret('Confirmer le mot de passe');

        $validator = Validator::make(compact('name', 'phone', 'email', 'password', 'confirmation'), [
            'name' => ['required', 'string', 'max:160'],
            'phone' => ['required', 'string', 'max:30', 'unique:users,phone'],
            'email' => ['nullable', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', Password::min(12)->letters()->mixedCase()->numbers(), 'same:confirmation'],
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        User::query()->create([
            'name' => $name,
            'phone' => $phone,
            'email' => $email ?: null,
            'password' => Hash::make($password),
            'role' => UserRole::Admin,
            'is_active' => true,
        ]);

        $this->info('Le compte administrateur a été créé.');

        return self::SUCCESS;
    }
}

<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Str;

class SecurityCheckCommand extends Command
{
    protected $signature = 'app:security-check';

    protected $description = 'Vérifie les réglages indispensables avant une mise en production';

    public function handle(): int
    {
        $checks = [
            ['Environnement production', app()->isProduction()],
            ['Mode debug désactivé', config('app.debug') === false],
            ['URL HTTPS', Str::startsWith((string) config('app.url'), 'https://')],
            ['Clé applicative définie', filled(config('app.key'))],
            ['Base PostgreSQL', config('database.default') === 'pgsql'],
            ['Cookie de session Secure', config('session.secure') === true],
            ['Cookie de session HttpOnly', config('session.http_only') === true],
            ['Chiffrement des sessions', config('session.encrypt') === true],
            ['Cache persistant', ! in_array(config('cache.default'), ['array', 'null'], true)],
            ['File de travaux asynchrone', config('queue.default') !== 'sync'],
            ['Hôtes autorisés configurés', config('security.trusted_hosts') !== []],
            ['En-têtes de sécurité activés', config('security.headers_enabled') === true],
            ['HTTPS forcé par l’application', config('security.force_https') === true],
            ['Politique CSP activée', config('security.csp_enabled') === true],
            ['SameSite du cookie sûr', in_array(config('session.same_site'), ['lax', 'strict'], true)],
        ];

        $failed = false;
        foreach ($checks as [$label, $passed]) {
            $passed ? $this->components->info($label) : $this->components->error($label);
            $failed = $failed || ! $passed;
        }

        if ($failed) {
            $this->error('Configuration non prête pour la production. Corrigez les points ci-dessus.');

            return self::FAILURE;
        }

        $this->info('Configuration prête pour la production.');

        return self::SUCCESS;
    }
}

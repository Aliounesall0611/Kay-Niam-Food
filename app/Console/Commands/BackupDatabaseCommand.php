<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Symfony\Component\Process\Process;

class BackupDatabaseCommand extends Command
{
    protected $signature = 'app:backup-database';

    protected $description = 'Crée une sauvegarde PostgreSQL au format personnalisé';

    public function handle(): int
    {
        if (config('database.default') !== 'pgsql') {
            $this->error('La sauvegarde est réservée à une connexion PostgreSQL.');

            return self::FAILURE;
        }

        $connection = config('database.connections.pgsql');
        $directory = (string) config('backup.directory');

        File::ensureDirectoryExists($directory, 0700, true);
        $resolvedDirectory = realpath($directory);
        $expectedDirectory = realpath(storage_path('app/backups'));

        if ($resolvedDirectory === false || $expectedDirectory === false || $resolvedDirectory !== $expectedDirectory) {
            $this->error('Le répertoire de sauvegarde configuré est invalide.');

            return self::FAILURE;
        }

        $database = (string) ($connection['database'] ?? '');
        $username = (string) ($connection['username'] ?? '');

        if ($database === '' || $username === '') {
            $this->error('Le nom de la base et son utilisateur doivent être configurés.');

            return self::FAILURE;
        }

        $file = $resolvedDirectory.DIRECTORY_SEPARATOR.'kaay-niam-'.now()->format('Ymd-His').'.dump';
        $process = new Process([
            (string) config('backup.pg_dump_path', 'pg_dump'),
            '--format=custom',
            '--no-owner',
            '--no-privileges',
            '--file='.$file,
            '--host='.(string) ($connection['host'] ?? '127.0.0.1'),
            '--port='.(string) ($connection['port'] ?? '5432'),
            '--username='.$username,
            $database,
        ], null, ['PGPASSWORD' => (string) ($connection['password'] ?? '')], null, max(30, (int) config('backup.timeout', 300)));

        $process->run();

        if (! $process->isSuccessful() || ! File::exists($file) || File::size($file) === 0) {
            if (File::exists($file)) {
                File::delete($file);
            }

            $this->error('La sauvegarde PostgreSQL a échoué. Consultez les journaux du serveur.');

            return self::FAILURE;
        }

        $this->info('Sauvegarde créée : '.$file.' ('.number_format(File::size($file) / 1024, 1, ',', ' ').' Ko)');

        return self::SUCCESS;
    }
}

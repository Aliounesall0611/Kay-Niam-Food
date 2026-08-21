<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

class DeploymentReadinessTest extends TestCase
{
    use RefreshDatabase;

    public function test_liveness_endpoint_is_public_and_generic(): void
    {
        $this->get('/health/live')
            ->assertOk()
            ->assertExactJson(['status' => 'ok'])
            ->assertHeader('X-Content-Type-Options', 'nosniff');
    }

    public function test_readiness_endpoint_checks_the_configured_services(): void
    {
        $this->get('/health/ready')
            ->assertOk()
            ->assertExactJson(['status' => 'ready']);
    }

    public function test_postgresql_backup_refuses_an_unsupported_database(): void
    {
        config(['database.default' => 'sqlite']);

        $this->artisan('app:backup-database')
            ->expectsOutput('La sauvegarde est réservée à une connexion PostgreSQL.')
            ->assertFailed();
    }

    public function test_deployment_templates_are_present(): void
    {
        $this->assertFileExists(base_path('deployment/nginx/kaay-niam.conf.example'));
        $this->assertFileExists(base_path('deployment/systemd/kaay-niam-worker.service.example'));
        $this->assertFileExists(base_path('deployment/cron/kaay-niam-scheduler.example'));
        $this->assertFileExists(base_path('Dockerfile'));
        $this->assertStringContainsString('FROM php:8.4-apache-bookworm', file_get_contents(base_path('Dockerfile')));
        $this->assertFileExists(base_path('render.yaml'));
        $this->assertFileExists(base_path('deployment/render/start.sh'));
        $this->assertSame("Listen 10000\n", file_get_contents(base_path('deployment/render/apache-ports.conf')));
        $this->assertStringContainsString('DocumentRoot /var/www/html/public', file_get_contents(base_path('deployment/render/apache-vhost.conf')));
        $this->assertStringContainsString('/health/live', file_get_contents(base_path('render.yaml')));
        $this->assertStringNotContainsString('DB_PASSWORD=', file_get_contents(base_path('render.yaml')));
        $this->assertArrayHasKey('app:backup-database', Artisan::all());
    }
}

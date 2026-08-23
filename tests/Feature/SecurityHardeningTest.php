<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SecurityHardeningTest extends TestCase
{
    use RefreshDatabase;

    public function test_security_headers_are_added_to_web_responses(): void
    {
        $this->get(route('home'))->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'DENY')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
            ->assertHeader('Cross-Origin-Opener-Policy', 'same-origin')
            ->assertHeader('Cross-Origin-Resource-Policy', 'same-origin');
    }

    public function test_content_security_policy_can_be_enabled(): void
    {
        config(['security.csp_enabled' => true]);

        $response = $this->get(route('home'))->assertOk()->assertHeader('Content-Security-Policy')->assertHeaderMissing('Server');
        $policy = (string) $response->headers->get('Content-Security-Policy');
        $this->assertStringContainsString("script-src 'self'", $policy);
        $this->assertStringNotContainsString("script-src 'self' 'unsafe-inline'", $policy);
    }

    public function test_content_security_policy_allows_storage_host_for_product_images(): void
    {
        config([
            'security.csp_enabled' => true,
            'security.csp_img_sources' => ["'self'", 'data:', 'blob:', 'https://abcdefghijklmnop.supabase.co'],
        ]);

        $policy = (string) $this->get(route('home'))->headers->get('Content-Security-Policy');
        $imgSrc = collect(explode('; ', $policy))->first(fn (string $directive) => str_starts_with($directive, 'img-src'));

        $this->assertNotNull($imgSrc);
        $this->assertStringContainsString("'self'", $imgSrc);
        $this->assertStringContainsString('https://abcdefghijklmnop.supabase.co', $imgSrc);
    }

    public function test_csp_image_sources_are_derived_from_s3_endpoint(): void
    {
        $_SERVER['AWS_ENDPOINT'] = $_ENV['AWS_ENDPOINT'] = 'https://abcdefghijklmnop.supabase.co/storage/v1/s3';

        try {
            $config = require config_path('security.php');

            $this->assertContains('https://abcdefghijklmnop.supabase.co', $config['csp_img_sources']);
        } finally {
            unset($_SERVER['AWS_ENDPOINT'], $_ENV['AWS_ENDPOINT']);
        }
    }

    public function test_login_attempts_are_rate_limited_by_login_and_ip(): void
    {
        for ($attempt = 1; $attempt <= 5; $attempt++) {
            $this->post(route('login'), ['login' => 'intrus@example.com', 'password' => 'incorrect'])->assertSessionHasErrors('login');
        }

        $this->post(route('login'), ['login' => 'intrus@example.com', 'password' => 'incorrect'])->assertTooManyRequests();
    }

    public function test_production_rejects_an_untrusted_host(): void
    {
        $this->app->detectEnvironment(fn (): string => 'production');
        config([
            'security.trusted_hosts' => ['kaay-niam.example'],
            'security.force_https' => true,
            'security.headers_enabled' => true,
            'security.csp_enabled' => true,
            'session.secure' => true,
            'session.encrypt' => true,
        ]);

        $this->withHeader('Host', 'attaquant.example')->get('/')->assertBadRequest();
    }

    public function test_production_fails_closed_when_critical_security_is_disabled(): void
    {
        $this->app->detectEnvironment(fn (): string => 'production');
        $requestHost = parse_url((string) config('app.url'), PHP_URL_HOST) ?: 'localhost';
        config([
            'security.trusted_hosts' => [$requestHost],
            'security.force_https' => false,
            'security.headers_enabled' => true,
            'security.csp_enabled' => true,
            'session.secure' => true,
            'session.encrypt' => true,
        ]);

        $this->get('/')->assertServiceUnavailable();
    }

    public function test_security_audit_fails_closed_for_local_insecure_configuration(): void
    {
        $this->artisan('app:security-check')->assertFailed();
    }
}

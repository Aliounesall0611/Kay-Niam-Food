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

        $this->get(route('home'))->assertOk()
            ->assertHeader('Content-Security-Policy')
            ->assertHeaderMissing('Server');
    }

    public function test_login_attempts_are_rate_limited_by_login_and_ip(): void
    {
        for ($attempt = 1; $attempt <= 5; $attempt++) {
            $this->post(route('login'), ['login' => 'intrus@example.com', 'password' => 'incorrect'])->assertSessionHasErrors('login');
        }

        $this->post(route('login'), ['login' => 'intrus@example.com', 'password' => 'incorrect'])->assertTooManyRequests();
    }

    public function test_security_audit_fails_closed_for_local_insecure_configuration(): void
    {
        $this->artisan('app:security-check')->assertFailed();
    }
}

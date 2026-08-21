<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_authentication_pages_render_the_branded_accessible_experience(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('Heureux de vous revoir.')
            ->assertSee('affiche-menu-et-prix.webp')
            ->assertSee('autocomplete="username"', false)
            ->assertSee('autocomplete="current-password"', false)
            ->assertSee('name="remember"', false)
            ->assertSee('href="'.route('home').'"', false)
            ->assertSee('aria-label="Retour à la page d’accueil"', false)
            ->assertSee('auth-home-link__icon', false);

        $this->get(route('register'))
            ->assertOk()
            ->assertSee('Votre prochaine commande commence ici.')
            ->assertSee('affiche-partage-famille.webp')
            ->assertSee('autocomplete="name"', false)
            ->assertSee('autocomplete="tel"', false)
            ->assertSee('autocomplete="email"', false)
            ->assertSee('autocomplete="new-password"', false);
    }

    public function test_login_validation_error_is_rendered_once_next_to_its_field(): void
    {
        $response = $this->from(route('login'))
            ->post(route('login'), ['login' => 'inconnu@example.com', 'password' => 'incorrect'])
            ->assertRedirect(route('login'));
        $response->assertSessionHasErrors('login');

        $page = $this->get(route('login'))
            ->assertOk()
            ->assertSee('aria-invalid="true"', false)
            ->assertSee('aria-describedby="login-error"', false)
            ->assertDontSee('Vérifiez les informations :');

        $this->assertSame(1, substr_count($page->getContent(), 'class="auth-field__error"'));
    }

    public function test_client_registration_requires_an_explicit_login_after_account_creation(): void
    {
        $response = $this->post(route('register'), [
            'name' => 'Client Test',
            'phone' => '771234567',
            'email' => 'client@example.com',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
        ]);

        $response
            ->assertRedirect(route('login'))
            ->assertSessionHas('status', 'Votre compte a été créé avec succès. Connectez-vous avec vos identifiants.');
        $this->assertGuest();
        $this->assertDatabaseHas('users', ['phone' => '771234567', 'role' => UserRole::Client->value]);

        $this->get(route('client.dashboard'))->assertRedirect(route('login'));

        $this->post(route('login'), [
            'login' => '771234567',
            'password' => 'secret123',
        ])->assertRedirect(route('client.dashboard'));
        $this->assertAuthenticated();
    }

    public function test_user_can_login_with_phone_or_email(): void
    {
        $user = User::factory()->create(['phone' => '779876543', 'email' => 'user@example.com', 'password' => 'secret123']);

        $this->post(route('login'), ['login' => $user->phone, 'password' => 'secret123'])->assertRedirect(route('dashboard'));
        session(['private_test_value' => 'must-be-removed']);
        $this->post(route('logout'))->assertRedirect(route('login'));
        $this->assertGuest();
        $this->assertNull(session('private_test_value'));
        $this->post(route('login'), ['login' => $user->email, 'password' => 'secret123'])->assertRedirect(route('dashboard'));
    }

    public function test_inactive_user_cannot_login(): void
    {
        $user = User::factory()->create(['is_active' => false, 'password' => 'secret123']);

        $this->post(route('login'), ['login' => $user->phone, 'password' => 'secret123'])->assertSessionHasErrors('login');
        $this->assertGuest();
    }

    public function test_profile_and_password_can_be_updated(): void
    {
        $user = User::factory()->create(['password' => 'secret123']);

        $this->actingAs($user)->patch(route('profile.update'), [
            'name' => 'Nom modifié', 'phone' => '781234567', 'email' => 'new@example.com',
        ])->assertSessionHasNoErrors();

        $this->actingAs($user)->put(route('profile.password'), [
            'current_password' => 'secret123', 'password' => 'newsecret123', 'password_confirmation' => 'newsecret123',
        ])->assertSessionHasNoErrors();

        $this->assertTrue(Hash::check('newsecret123', $user->fresh()->password));
    }

    public function test_password_reset_link_can_be_requested(): void
    {
        Notification::fake();
        $user = User::factory()->create(['email' => 'reset@example.com']);

        $this->post(route('password.email'), ['email' => $user->email])
            ->assertSessionHas('status');

        Notification::assertSentTo($user, ResetPassword::class);
    }
}

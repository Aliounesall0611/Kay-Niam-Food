<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InterfaceConsistencyTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_shell_exposes_accessible_navigation_and_main_landmark(): void
    {
        $this->get(route('catalog.index'))
            ->assertOk()
            ->assertSee('Aller au contenu principal')
            ->assertSee('id="main-content"', false)
            ->assertSee('aria-current="page"', false)
            ->assertSee('Kaay Niam Food');
    }

    public function test_client_dashboard_is_a_real_action_hub(): void
    {
        $client = User::factory()->create(['role' => UserRole::Client]);

        $this->actingAs($client)->get(route('client.dashboard'))
            ->assertOk()
            ->assertSee('<h1>', false)
            ->assertSee('Explorer le menu')
            ->assertSee('Mes commandes')
            ->assertSee('Mes notifications')
            ->assertSee('Mes coordonnées')
            ->assertDontSee('seront les prochains modules');
    }

    public function test_role_navigation_marks_the_current_destination(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $secretary = User::factory()->create(['role' => UserRole::Secretary]);

        $this->actingAs($admin)->get(route('admin.categories.index'))
            ->assertOk()
            ->assertSee('aria-current="page"', false);

        $this->actingAs($secretary)->get(route('secretary.orders.index'))
            ->assertOk()
            ->assertSee('aria-current="page"', false);
    }

    public function test_cart_navigation_is_only_visible_to_an_authenticated_client(): void
    {
        $client = User::factory()->create(['role' => UserRole::Client]);
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $secretary = User::factory()->create(['role' => UserRole::Secretary]);

        $this->get(route('home'))->assertOk()->assertDontSee('nav-cart-link');
        $this->get(route('catalog.index'))->assertOk()->assertDontSee('nav-cart-link');

        $this->actingAs($client)->get(route('client.dashboard'))
            ->assertOk()
            ->assertSee('nav-cart-link')
            ->assertSee(route('cart.index'));

        $this->actingAs($admin)->get(route('admin.dashboard'))
            ->assertOk()
            ->assertDontSee('nav-cart-link');

        $this->actingAs($secretary)->get(route('secretary.dashboard'))
            ->assertOk()
            ->assertDontSee('nav-cart-link');
    }

    public function test_application_views_do_not_contain_inline_event_handlers(): void
    {
        $viewFiles = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(resource_path('views')));

        foreach ($viewFiles as $file) {
            if (! $file->isFile() || $file->getExtension() !== 'php' || $file->getFilename() === 'welcome.blade.php') {
                continue;
            }

            $contents = file_get_contents($file->getPathname());

            $this->assertDoesNotMatchRegularExpression('/\son(?:click|submit|change|input|load|error)\s*=/i', $contents, $file->getPathname());
        }
    }

    public function test_mobile_product_media_has_a_visible_responsive_override(): void
    {
        $styles = file_get_contents(resource_path('css/app.css'));
        $hiddenRule = strripos($styles, '.cart-line__media { display: none; }');
        $visibleRule = strripos($styles, '.cart-line__media { display: block;');

        $this->assertNotFalse($visibleRule, 'Une règle mobile doit maintenir les médias produits visibles.');
        $this->assertTrue(
            $hiddenRule === false || $visibleRule > $hiddenRule,
            'La règle visible doit prendre la priorité sur toute ancienne règle masquant les photos.'
        );
        $this->assertStringContainsString('aspect-ratio: 4/3', $styles);
    }
}

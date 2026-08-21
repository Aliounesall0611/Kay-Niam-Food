<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ContactPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_contact_page_presents_official_contact_information(): void
    {
        $response = $this->get(route('contact'));

        $response->assertOk()
            ->assertSee('Parlons')
            ->assertSee('À côté de la salle Diouf Khéweul Fitness, à Bambey')
            ->assertSee('href="tel:+221711020073"', false)
            ->assertSee('href="tel:+221778356343"', false)
            ->assertSee('href="tel:+221762223471"', false)
            ->assertSee('href="tel:+221772617571"', false)
            ->assertDontSee('WhatsApp')
            ->assertDontSee('nav-cart-link');
    }

    public function test_contact_navigation_is_available_to_every_role_without_exposing_staff_cart(): void
    {
        foreach ([UserRole::Client, UserRole::Secretary, UserRole::Admin] as $role) {
            $user = User::factory()->create(['role' => $role]);
            $response = $this->actingAs($user)->get(route('contact'));

            $response->assertOk()->assertSee(route('contact'));

            if ($role === UserRole::Client) {
                $response->assertSee('nav-cart-link')->assertSee('Voir mon panier');
            } else {
                $response->assertDontSee('nav-cart-link')->assertDontSee('Voir mon panier');
            }
        }
    }

    public function test_home_exposes_contact_ticket_and_contact_destination(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Le comptoir vous répond')
            ->assertSee(route('contact'))
            ->assertSee('href="tel:+221711020073"', false)
            ->assertSee('class="home-footer"', false)
            ->assertDontSee('class="app-footer"', false)
            ->assertDontSee('nav-cart-link');
    }
}

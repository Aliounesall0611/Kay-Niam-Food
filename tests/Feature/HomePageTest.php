<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HomePageTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_shows_available_products_grouped_by_active_categories(): void
    {
        $burgers = Category::query()->create(['name' => 'Burgers', 'slug' => 'burgers', 'display_order' => 20, 'is_active' => true]);
        $hidden = Category::query()->create(['name' => 'Cachée', 'slug' => 'cachee', 'display_order' => 10, 'is_active' => false]);
        Product::query()->create(['category_id' => $burgers->id, 'name' => 'Burger maison', 'slug' => 'burger-maison', 'price_xof' => 1500, 'is_available' => true, 'is_featured' => true]);
        Product::query()->create(['category_id' => $burgers->id, 'name' => 'Burger épuisé', 'slug' => 'burger-epuise', 'price_xof' => 1600, 'is_available' => false]);
        Product::query()->create(['category_id' => $hidden->id, 'name' => 'Produit secret', 'slug' => 'produit-secret', 'price_xof' => 1000, 'is_available' => true]);

        $this->get(route('home'))->assertOk()->assertSee('Le goût qui')->assertSee('Burger maison')->assertSee('1 500')->assertDontSee('Burger épuisé')->assertDontSee('Produit secret');
    }

    public function test_home_limits_each_category_preview_to_four_products(): void
    {
        $category = Category::query()->create(['name' => 'Sandwichs', 'slug' => 'sandwichs', 'is_active' => true]);
        foreach (range(1, 5) as $number) {
            Product::query()->create(['category_id' => $category->id, 'name' => "Sandwich numéro {$number}", 'slug' => "sandwich-{$number}", 'price_xof' => 1000 + $number, 'display_order' => $number, 'is_available' => true]);
        }

        $this->get(route('home'))->assertOk()->assertSee('Sandwich numéro 4')->assertDontSee('Sandwich numéro 5');
    }

    public function test_home_has_a_useful_empty_catalog_state(): void
    {
        $this->get(route('home'))->assertOk()->assertSee('Notre équipe prépare le menu du jour')->assertSee(route('catalog.index'));
    }
}

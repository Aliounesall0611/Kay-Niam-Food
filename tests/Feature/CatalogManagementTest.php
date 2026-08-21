<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CatalogManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_catalog_only_shows_available_products_from_active_categories(): void
    {
        $active = Category::query()->create(['name' => 'Burgers', 'slug' => 'burgers', 'is_active' => true]);
        $inactive = Category::query()->create(['name' => 'Cachée', 'slug' => 'cachee', 'is_active' => false]);
        Product::query()->create(['category_id' => $active->id, 'name' => 'Burger visible', 'slug' => 'burger-visible', 'price_xof' => 1500, 'is_available' => true]);
        Product::query()->create(['category_id' => $active->id, 'name' => 'Burger épuisé', 'slug' => 'burger-epuise', 'price_xof' => 1500, 'is_available' => false]);
        Product::query()->create(['category_id' => $inactive->id, 'name' => 'Produit caché', 'slug' => 'produit-cache', 'price_xof' => 1000, 'is_available' => true]);

        $this->get(route('catalog.index'))
            ->assertOk()
            ->assertSee('Burger visible')
            ->assertDontSee('Burger épuisé')
            ->assertDontSee('Produit caché');
    }

    public function test_admin_can_create_category_and_product_with_image(): void
    {
        Storage::fake('public');
        $admin = User::factory()->create(['role' => UserRole::Admin]);

        $this->actingAs($admin)->post(route('admin.categories.store'), [
            'name' => 'Boissons', 'slug' => '', 'display_order' => 50, 'is_active' => 1,
        ])->assertRedirect(route('admin.categories.index'));

        $category = Category::query()->where('slug', 'boissons')->firstOrFail();
        $this->actingAs($admin)->post(route('admin.products.store'), [
            'category_id' => $category->id,
            'name' => 'Jus de bissap',
            'slug' => '',
            'description' => 'Boisson fraîche maison.',
            'price_xof' => 500,
            'display_order' => 10,
            'is_available' => 1,
            'is_featured' => 1,
            'image' => UploadedFile::fake()->image('bissap.jpg', 800, 800),
        ])->assertRedirect(route('admin.products.index'));

        $product = Product::query()->where('slug', 'jus-de-bissap')->firstOrFail();
        Storage::disk('public')->assertExists($product->image_path);
        $this->assertSame(500, $product->price_xof);
        $this->assertTrue($product->is_featured);
    }

    public function test_admin_can_replace_a_product_image_when_slug_is_not_posted(): void
    {
        Storage::fake('public');
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $category = Category::query()->create(['name' => 'Burgers', 'slug' => 'burgers']);
        $oldImage = UploadedFile::fake()->image('ancien.jpg')->store('products', 'public');
        $product = Product::query()->create([
            'category_id' => $category->id,
            'name' => 'Burger',
            'slug' => 'burger',
            'price_xof' => 1500,
            'image_path' => $oldImage,
        ]);

        $this->actingAs($admin)->put(route('admin.products.update', $product), [
            'category_id' => $category->id,
            'name' => 'Burger signature',
            'description' => 'Une nouvelle recette.',
            'price_xof' => 1800,
            'display_order' => 10,
            'is_available' => 1,
            'is_featured' => 1,
            'image' => UploadedFile::fake()->image('nouveau.jpg', 900, 900),
        ])->assertRedirect(route('admin.products.index'));

        $product->refresh();
        $this->assertSame('burger-signature', $product->slug);
        $this->assertNotSame($oldImage, $product->image_path);
        Storage::disk('public')->assertExists($product->image_path);
        Storage::disk('public')->assertMissing($oldImage);
    }

    public function test_admin_can_update_a_category_when_slug_is_not_posted(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $category = Category::query()->create(['name' => 'Boisson', 'slug' => 'boisson']);

        $this->actingAs($admin)->put(route('admin.categories.update', $category), [
            'name' => 'Boissons fraîches',
            'display_order' => 20,
            'is_active' => 1,
        ])->assertRedirect(route('admin.categories.index'));

        $this->assertDatabaseHas('categories', [
            'id' => $category->id,
            'slug' => 'boissons-fraiches',
        ]);
    }

    public function test_client_cannot_manage_catalog(): void
    {
        $client = User::factory()->create(['role' => UserRole::Client]);

        $this->actingAs($client)->get(route('admin.products.index'))->assertForbidden();
        $this->actingAs($client)->post(route('admin.categories.store'), [])->assertForbidden();
    }

    public function test_category_with_products_cannot_be_deleted(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $category = Category::query()->create(['name' => 'Tacos', 'slug' => 'tacos']);
        Product::query()->create(['category_id' => $category->id, 'name' => 'Tacos', 'slug' => 'tacos-simple', 'price_xof' => 2000]);

        $this->actingAs($admin)->delete(route('admin.categories.destroy', $category))
            ->assertSessionHasErrors('category');

        $this->assertDatabaseHas('categories', ['id' => $category->id]);
    }
}

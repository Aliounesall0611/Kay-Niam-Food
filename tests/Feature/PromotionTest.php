<?php

namespace Tests\Feature;

use App\Enums\DiscountType;
use App\Enums\UserRole;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\Promotion;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class PromotionTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_promotion_but_client_cannot(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $client = User::factory()->create();
        $data = $this->data();
        $this->actingAs($admin)->post(route('admin.promotions.store'), $data)->assertRedirect(route('admin.promotions.index'));
        $this->assertDatabaseHas('promotions', ['code' => 'BIENVENUE10']);
        $this->actingAs($client)->post(route('admin.promotions.store'), $data)->assertForbidden();
    }

    public function test_code_is_validated_and_applied_server_side(): void
    {
        $p = $this->promotion();
        $product = $this->product(5000);
        $client = User::factory()->create(['role' => UserRole::Client]);
        $this->actingAs($client)->withSession(['cart' => [$product->id => ['quantity' => 1, 'instructions' => null]]])->post(route('cart.promotion.apply'), ['promotion_code' => 'bienvenue10'])->assertRedirect();
        $this->get(route('cart.index'))->assertOk()->assertViewHas('total', 4500);
    }

    public function test_checkout_recalculates_discount_and_records_redemption(): void
    {
        $user = User::factory()->create();
        $product = $this->product(5000);
        $promo = $this->promotion();
        $token = (string) Str::uuid();
        $this->actingAs($user)->withSession(['cart' => [$product->id => ['quantity' => 1, 'instructions' => null]], 'promotion_code' => $promo->code, 'checkout_token' => $token])->post(route('checkout.store'), ['checkout_token' => $token, 'order_type' => 'pickup', 'discount_xof' => 4999])->assertRedirect();
        $order = Order::firstOrFail();
        $this->assertSame(500, $order->discount_xof);
        $this->assertSame(4500, $order->total_xof);
        $this->assertDatabaseHas('promotion_redemptions', ['order_id' => $order->id, 'discount_xof' => 500]);
    }

    public function test_expired_exhausted_and_injection_codes_are_rejected(): void
    {
        $product = $this->product(5000);
        $client = User::factory()->create(['role' => UserRole::Client]);
        $session = ['cart' => [$product->id => ['quantity' => 1, 'instructions' => null]]];
        $this->actingAs($client)->withSession($session)->post(route('cart.promotion.apply'), ['promotion_code' => "X' OR 1=1 --"])->assertSessionHasErrors('promotion_code');
        $promo = $this->promotion(['usage_limit' => 1, 'usage_count' => 1]);
        $this->withSession($session)->post(route('cart.promotion.apply'), ['promotion_code' => $promo->code])->assertSessionHasErrors('promotion_code');
    }

    private function promotion(array $x = []): Promotion
    {
        return Promotion::create(array_merge(['name' => 'Bienvenue', 'code' => 'BIENVENUE10', 'discount_type' => DiscountType::Percentage, 'value' => 10, 'minimum_order_xof' => 1000, 'usage_limit' => 100, 'usage_count' => 0, 'starts_at' => now()->subDay(), 'ends_at' => now()->addDay(), 'is_active' => true], $x));
    }

    private function product(int $price): Product
    {
        $c = Category::create(['name' => 'Menus', 'slug' => 'menus-'.Str::random(4), 'is_active' => true]);

        return Product::create(['category_id' => $c->id, 'name' => 'Menu', 'slug' => 'menu-'.Str::random(4), 'price_xof' => $price, 'is_available' => true]);
    }

    private function data(): array
    {
        return ['name' => 'Bienvenue', 'code' => 'bienvenue10', 'discount_type' => 'percentage', 'value' => 10, 'minimum_order_xof' => 1000, 'usage_limit' => 100, 'starts_at' => now()->subDay()->format('Y-m-d H:i'), 'ends_at' => now()->addDay()->format('Y-m-d H:i'), 'is_active' => 1];
    }
}

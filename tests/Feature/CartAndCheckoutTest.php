<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\UserRole;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class CartAndCheckoutTest extends TestCase
{
    use RefreshDatabase;

    public function test_cart_is_reserved_for_authenticated_clients(): void
    {
        $product = $this->product();

        $this->post(route('cart.store', $product), ['quantity' => 2, 'instructions' => 'Sans oignon'])
            ->assertRedirect(route('login'));
        $this->get(route('cart.index'))->assertRedirect(route('login'));

        $staff = User::factory()->create(['role' => UserRole::Secretary]);
        $this->actingAs($staff)->get(route('cart.index'))->assertForbidden();

        $client = User::factory()->create(['role' => UserRole::Client]);
        $this->actingAs($client)->post(route('cart.store', $product), ['quantity' => 2, 'instructions' => 'Sans oignon'])
            ->assertRedirect(route('cart.index'));
        $this->get(route('cart.index'))->assertOk()->assertSee($product->name)->assertSee('Sans oignon');
    }

    public function test_unavailable_product_cannot_be_added(): void
    {
        $product = $this->product(['is_available' => false]);
        $client = User::factory()->create(['role' => UserRole::Client]);

        $this->actingAs($client)->post(route('cart.store', $product), ['quantity' => 1])->assertNotFound();
    }

    public function test_client_checkout_creates_server_priced_order_and_initial_history(): void
    {
        $client = User::factory()->create(['role' => UserRole::Client, 'phone' => '771234567']);
        $product = $this->product(['price_xof' => 1500]);
        $token = (string) Str::uuid();

        $response = $this->actingAs($client)
            ->withSession([
                'cart' => [$product->id => ['quantity' => 2, 'instructions' => 'Bien cuit']],
                'checkout_token' => $token,
            ])->post(route('checkout.store'), [
                'checkout_token' => $token,
                'order_type' => 'pickup',
                'customer_notes' => 'Appelez-moi.',
                'total_xof' => 1,
            ]);

        $order = Order::query()->firstOrFail();
        $response->assertRedirect(route('client.orders.show', $order));
        $this->assertSame(3000, $order->total_xof);
        $this->assertSame(OrderStatus::PendingValidation, $order->status);
        $this->assertDatabaseHas('order_items', ['order_id' => $order->id, 'unit_price_xof' => 1500, 'quantity' => 2, 'total_xof' => 3000]);
        $this->assertDatabaseHas('order_status_histories', ['order_id' => $order->id, 'new_status' => OrderStatus::PendingValidation->value]);
    }

    public function test_checkout_token_is_unique_and_prevents_duplicate_orders(): void
    {
        $client = User::factory()->create(['role' => UserRole::Client]);
        $product = $this->product();
        $token = (string) Str::uuid();
        $session = ['cart' => [$product->id => ['quantity' => 1, 'instructions' => null]], 'checkout_token' => $token];
        $payload = ['checkout_token' => $token, 'order_type' => 'pickup'];

        $this->actingAs($client)->withSession($session)->post(route('checkout.store'), $payload)->assertRedirect();
        $this->withSession($session)->post(route('checkout.store'), $payload)->assertRedirect();

        $this->assertSame(1, Order::query()->count());
    }

    public function test_client_can_only_view_own_order_and_cancel_it_before_validation(): void
    {
        $client = User::factory()->create(['role' => UserRole::Client]);
        $other = User::factory()->create(['role' => UserRole::Client]);
        $order = $this->orderFor($client);

        $this->actingAs($other)->get(route('client.orders.show', $order))->assertForbidden();
        $this->actingAs($client)->patch(route('client.orders.cancel', $order))->assertRedirect(route('client.orders.show', $order));

        $this->assertSame(OrderStatus::Cancelled, $order->fresh()->status);
    }

    public function test_validated_order_cannot_be_cancelled(): void
    {
        $client = User::factory()->create(['role' => UserRole::Client]);
        $order = $this->orderFor($client, OrderStatus::Validated);

        $this->actingAs($client)->patch(route('client.orders.cancel', $order))->assertUnprocessable();
        $this->assertSame(OrderStatus::Validated, $order->fresh()->status);
    }

    private function product(array $overrides = []): Product
    {
        $category = Category::query()->create(['name' => 'Burgers '.Str::random(5), 'slug' => Str::lower(Str::random(8)), 'is_active' => true]);

        return Product::query()->create(array_merge([
            'category_id' => $category->id, 'name' => 'Burger Kaay', 'slug' => 'burger-'.Str::lower(Str::random(6)),
            'price_xof' => 1200, 'is_available' => true,
        ], $overrides));
    }

    private function orderFor(User $client, OrderStatus $status = OrderStatus::PendingValidation): Order
    {
        return Order::query()->create([
            'reference' => 'KNF-'.Str::upper(Str::random(10)), 'customer_id' => $client->id,
            'customer_name' => $client->name, 'customer_phone' => $client->phone,
            'order_type' => 'pickup', 'status' => $status, 'payment_status' => 'unpaid',
            'subtotal_xof' => 1000, 'delivery_fee_xof' => 0, 'discount_xof' => 0, 'total_xof' => 1000,
        ]);
    }
}

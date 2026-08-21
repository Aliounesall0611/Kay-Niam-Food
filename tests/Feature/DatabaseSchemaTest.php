<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\OrderType;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\UserRole;
use App\Models\Category;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DatabaseSchemaTest extends TestCase
{
    use RefreshDatabase;

    public function test_order_snapshots_prices_and_relations_are_persisted(): void
    {
        $customer = User::factory()->create(['role' => UserRole::Client]);
        $secretary = User::factory()->create(['role' => UserRole::Secretary]);
        $category = Category::query()->create(['name' => 'Burgers', 'slug' => 'burgers']);
        $product = Product::query()->create([
            'category_id' => $category->id,
            'name' => 'Burger',
            'slug' => 'burger',
            'price_xof' => 1500,
        ]);

        $order = Order::query()->create([
            'reference' => 'KNF-20260819-0001',
            'customer_id' => $customer->id,
            'validated_by' => $secretary->id,
            'customer_name' => $customer->name,
            'customer_phone' => $customer->phone,
            'order_type' => OrderType::Pickup,
            'status' => OrderStatus::Validated,
            'payment_status' => PaymentStatus::Unpaid,
            'subtotal_xof' => 1500,
            'total_xof' => 1500,
            'validated_at' => now(),
        ]);

        $item = $order->items()->create([
            'product_id' => $product->id,
            'product_name' => $product->name,
            'unit_price_xof' => $product->price_xof,
            'quantity' => 1,
            'total_xof' => 1500,
        ]);

        $product->update(['price_xof' => 1800]);

        $this->assertSame(1500, $item->fresh()->unit_price_xof);
        $this->assertTrue($order->customer->is($customer));
        $this->assertTrue($order->validator->is($secretary));
    }

    public function test_payment_provider_reference_is_idempotent(): void
    {
        $customer = User::factory()->create();
        $order = Order::query()->create([
            'reference' => 'KNF-20260819-0002',
            'customer_id' => $customer->id,
            'customer_name' => $customer->name,
            'customer_phone' => $customer->phone,
            'order_type' => OrderType::Pickup,
            'status' => OrderStatus::Validated,
            'payment_status' => PaymentStatus::Pending,
            'subtotal_xof' => 2000,
            'total_xof' => 2000,
        ]);

        Payment::query()->create([
            'order_id' => $order->id,
            'transaction_reference' => 'KNFPAY-0001',
            'method' => PaymentMethod::MobileMoney,
            'status' => PaymentStatus::Paid,
            'amount_xof' => 2000,
            'provider' => 'sandbox',
            'provider_reference' => 'provider-0001',
        ]);

        $this->expectException(UniqueConstraintViolationException::class);

        Payment::query()->create([
            'order_id' => $order->id,
            'transaction_reference' => 'KNFPAY-0002',
            'method' => PaymentMethod::MobileMoney,
            'status' => PaymentStatus::Paid,
            'amount_xof' => 2000,
            'provider' => 'sandbox',
            'provider_reference' => 'provider-0001',
        ]);
    }
}

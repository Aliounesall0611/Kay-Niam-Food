<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\UserRole;
use App\Models\Order;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Tests\TestCase;

class AdminDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_admin_can_access_the_analytics_dashboard(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $client = User::factory()->create(['role' => UserRole::Client]);

        $this->actingAs($client)->get(route('admin.dashboard'))->assertForbidden();
        $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk();
    }

    public function test_dashboard_computes_orders_paid_revenue_average_basket_and_top_products(): void
    {
        Carbon::setTestNow('2026-08-20 12:00:00');
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $client = User::factory()->create(['role' => UserRole::Client]);
        $paidOrder = $this->orderFor($client, 3000, OrderStatus::HandedOver);
        $unpaidOrder = $this->orderFor($client, 1000, OrderStatus::Validated);
        $rejected = $this->orderFor($client, 9000, OrderStatus::Rejected);
        $paidOrder->items()->create(['product_name' => 'Burger Maison', 'unit_price_xof' => 1500, 'quantity' => 2, 'total_xof' => 3000]);
        $unpaidOrder->items()->create(['product_name' => 'Burger Maison', 'unit_price_xof' => 1000, 'quantity' => 1, 'total_xof' => 1000]);
        $rejected->items()->create(['product_name' => 'Produit rejeté', 'unit_price_xof' => 9000, 'quantity' => 1, 'total_xof' => 9000]);
        $this->paymentFor($paidOrder, 3000, PaymentStatus::Paid);
        $this->paymentFor($unpaidOrder, 1000, PaymentStatus::Pending);

        $response = $this->actingAs($admin)->get(route('admin.dashboard', ['period' => '30']));

        $response->assertOk()
            ->assertViewHas('kpis', fn (array $kpis): bool => $kpis['orders'] === 3
                && $kpis['paid_revenue_xof'] === 3000
                && $kpis['average_basket_xof'] === 2000)
            ->assertViewHas('dailySeries', fn ($series): bool => $series->count() === 30)
            ->assertViewHas('topProducts', fn ($products): bool => $products->first()->product_name === 'Burger Maison'
                && (int) $products->first()->quantity === 3);
    }

    public function test_dashboard_filters_reject_injection_payloads_and_excessive_ranges(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);

        $this->actingAs($admin)->get(route('admin.dashboard', ['period' => "30' OR 1=1 --"]))
            ->assertSessionHasErrors('period');

        $this->actingAs($admin)->get(route('admin.dashboard', [
            'period' => 'custom', 'from' => '2020-01-01', 'to' => '2026-08-20',
        ]))->assertSessionHasErrors('to');
    }

    public function test_rejected_and_cancelled_orders_are_excluded_from_sales_indicators(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $client = User::factory()->create();
        $this->orderFor($client, 5000, OrderStatus::Rejected);
        $this->orderFor($client, 7000, OrderStatus::Cancelled);

        $this->actingAs($admin)->get(route('admin.dashboard'))
            ->assertOk()
            ->assertViewHas('kpis', fn (array $kpis): bool => $kpis['average_basket_xof'] === 0);
    }

    private function orderFor(User $client, int $total, OrderStatus $status): Order
    {
        return Order::query()->create([
            'reference' => 'KNF-'.Str::upper(Str::random(10)), 'customer_id' => $client->id,
            'customer_name' => $client->name, 'customer_phone' => $client->phone,
            'order_type' => 'pickup', 'status' => $status, 'payment_status' => 'unpaid',
            'subtotal_xof' => $total, 'delivery_fee_xof' => 0, 'discount_xof' => 0, 'total_xof' => $total,
        ]);
    }

    private function paymentFor(Order $order, int $amount, PaymentStatus $status): Payment
    {
        return Payment::query()->create([
            'order_id' => $order->id, 'transaction_reference' => 'PAY-'.Str::upper(Str::random(12)),
            'method' => PaymentMethod::Cash, 'status' => $status, 'amount_xof' => $amount,
            'paid_at' => $status === PaymentStatus::Paid ? now() : null,
        ]);
    }
}

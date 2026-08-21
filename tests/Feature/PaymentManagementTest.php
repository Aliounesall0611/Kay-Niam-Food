<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\UserRole;
use App\Models\Order;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class PaymentManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_secretary_can_record_exact_cash_payment_with_audit_trail(): void
    {
        $secretary = User::factory()->create(['role' => UserRole::Secretary]);
        $order = $this->orderFor(User::factory()->create(), OrderStatus::Ready, 3500);

        $this->actingAs($secretary)->get(route('secretary.orders.show', $order))->assertOk();
        $token = session("cash_payment_tokens.{$order->id}");

        $this->post(route('secretary.orders.payments.cash', $order), [
            'idempotency_key' => $token,
            'amount_xof' => 1,
            'method' => 'mobile_money',
        ])->assertRedirect(route('secretary.orders.show', $order));

        $payment = Payment::query()->firstOrFail();
        $this->assertSame(3500, $payment->amount_xof);
        $this->assertSame($secretary->id, $payment->recorded_by);
        $this->assertSame(PaymentStatus::Paid, $payment->status);
        $this->assertSame(PaymentStatus::Paid, $order->fresh()->payment_status);
        $this->assertDatabaseHas('activity_logs', ['action' => 'cash_payment.recorded', 'subject_id' => $payment->id, 'user_id' => $secretary->id]);
    }

    public function test_payment_confirmation_is_idempotent_and_cannot_be_replayed(): void
    {
        $secretary = User::factory()->create(['role' => UserRole::Secretary]);
        $order = $this->orderFor(User::factory()->create(), OrderStatus::Validated, 2000);
        $this->actingAs($secretary)->get(route('secretary.orders.show', $order));
        $token = session("cash_payment_tokens.{$order->id}");

        $this->post(route('secretary.orders.payments.cash', $order), ['idempotency_key' => $token])->assertRedirect();
        $this->post(route('secretary.orders.payments.cash', $order), ['idempotency_key' => $token])->assertSessionHasErrors('payment');

        $this->assertDatabaseCount('payments', 1);
    }

    public function test_invalid_order_state_and_forged_token_cannot_be_paid(): void
    {
        $secretary = User::factory()->create(['role' => UserRole::Secretary]);
        $pending = $this->orderFor(User::factory()->create(), OrderStatus::PendingValidation, 1000);

        $this->actingAs($secretary)->post(route('secretary.orders.payments.cash', $pending), ['idempotency_key' => (string) Str::uuid()])
            ->assertSessionHasErrors('payment');

        $this->assertDatabaseCount('payments', 0);
    }

    public function test_client_cannot_record_or_inspect_staff_payments(): void
    {
        $client = User::factory()->create(['role' => UserRole::Client]);
        $order = $this->orderFor($client, OrderStatus::Ready, 1500);

        $this->actingAs($client)->post(route('secretary.orders.payments.cash', $order), ['idempotency_key' => (string) Str::uuid()])->assertForbidden();
        $this->actingAs($client)->get(route('admin.payments.index'))->assertForbidden();
    }

    public function test_admin_payment_filters_reject_sql_injection_payloads(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);

        $this->actingAs($admin)->get(route('admin.payments.index', ['status' => "paid' OR 1=1 --"]))
            ->assertSessionHasErrors('status');
        $this->actingAs($admin)->get(route('admin.payments.index', ['method' => "cash' OR 1=1 --"]))
            ->assertSessionHasErrors('method');
    }

    private function orderFor(User $client, OrderStatus $status, int $total): Order
    {
        return Order::query()->create([
            'reference' => 'KNF-'.Str::upper(Str::random(10)), 'customer_id' => $client->id,
            'customer_name' => $client->name, 'customer_phone' => $client->phone,
            'order_type' => 'pickup', 'status' => $status, 'payment_status' => PaymentStatus::Unpaid,
            'subtotal_xof' => $total, 'delivery_fee_xof' => 0, 'discount_xof' => 0, 'total_xof' => $total,
        ]);
    }
}

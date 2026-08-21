<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\UserRole;
use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class SecretaryOrderManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_secretary_can_list_and_open_orders_but_client_cannot(): void
    {
        $secretary = User::factory()->create(['role' => UserRole::Secretary]);
        $client = User::factory()->create(['role' => UserRole::Client]);
        $order = $this->orderFor($client);

        $this->actingAs($secretary)->get(route('secretary.orders.index'))->assertOk()->assertSee($order->reference);
        $this->actingAs($secretary)->get(route('secretary.orders.show', $order))->assertOk()->assertSee($client->phone);
        $this->actingAs($client)->get(route('secretary.orders.index'))->assertForbidden();
        $this->actingAs($client)->patch(route('secretary.orders.transition', $order), [])->assertForbidden();
    }

    public function test_secretary_can_validate_an_order_with_a_complete_audit_record(): void
    {
        $secretary = User::factory()->create(['role' => UserRole::Secretary]);
        $order = $this->orderFor(User::factory()->create());

        $this->actingAs($secretary)->patch(route('secretary.orders.transition', $order), [
            'status' => OrderStatus::Validated->value,
            'expected_status' => OrderStatus::PendingValidation->value,
            'notes' => 'Client joint et commande confirmée.',
        ])->assertRedirect(route('secretary.orders.show', $order));

        $order->refresh();
        $this->assertSame(OrderStatus::Validated, $order->status);
        $this->assertSame($secretary->id, $order->validated_by);
        $this->assertNotNull($order->validated_at);
        $this->assertDatabaseHas('order_status_histories', [
            'order_id' => $order->id, 'changed_by' => $secretary->id,
            'old_status' => OrderStatus::PendingValidation->value, 'new_status' => OrderStatus::Validated->value,
        ]);
    }

    public function test_invalid_transition_and_stale_form_are_rejected(): void
    {
        $secretary = User::factory()->create(['role' => UserRole::Secretary]);
        $order = $this->orderFor(User::factory()->create());

        $this->actingAs($secretary)->from(route('secretary.orders.show', $order))->patch(route('secretary.orders.transition', $order), [
            'status' => OrderStatus::Ready->value,
            'expected_status' => OrderStatus::PendingValidation->value,
        ])->assertSessionHasErrors('status');

        $order->update(['status' => OrderStatus::Validated]);
        $this->actingAs($secretary)->from(route('secretary.orders.show', $order))->patch(route('secretary.orders.transition', $order), [
            'status' => OrderStatus::CustomerUnreachable->value,
            'expected_status' => OrderStatus::PendingValidation->value,
            'reason' => 'Aucune réponse.',
        ])->assertSessionHasErrors('status');

        $this->assertSame(OrderStatus::Validated, $order->fresh()->status);
    }

    public function test_rejection_and_unreachable_status_require_a_reason(): void
    {
        $secretary = User::factory()->create(['role' => UserRole::Secretary]);
        $order = $this->orderFor(User::factory()->create());

        $this->actingAs($secretary)->patch(route('secretary.orders.transition', $order), [
            'status' => OrderStatus::Rejected->value,
            'expected_status' => OrderStatus::PendingValidation->value,
        ])->assertSessionHasErrors('reason');

        $this->assertSame(OrderStatus::PendingValidation, $order->fresh()->status);
    }

    public function test_search_and_status_filters_are_validated_and_parameterized(): void
    {
        $secretary = User::factory()->create(['role' => UserRole::Secretary]);
        $client = User::factory()->create();
        $order = $this->orderFor($client);

        $this->actingAs($secretary)->get(route('secretary.orders.index', ['search' => "' OR 1=1 --"]))
            ->assertOk()
            ->assertDontSee($order->reference);

        $this->actingAs($secretary)->get(route('secretary.orders.index', ['status' => "pending_validation' OR 1=1 --"]))
            ->assertSessionHasErrors('status');

        $this->assertDatabaseCount('orders', 1);
    }

    public function test_customer_content_is_escaped_in_secretary_views(): void
    {
        $secretary = User::factory()->create(['role' => UserRole::Secretary]);
        $client = User::factory()->create(['name' => '<script>alert(1)</script>']);
        $order = $this->orderFor($client);

        $this->actingAs($secretary)->get(route('secretary.orders.show', $order))
            ->assertOk()
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false);
    }

    private function orderFor(User $client, OrderStatus $status = OrderStatus::PendingValidation): Order
    {
        return Order::query()->create([
            'reference' => 'KNF-'.Str::upper(Str::random(10)), 'customer_id' => $client->id,
            'customer_name' => $client->name, 'customer_phone' => $client->phone,
            'order_type' => 'pickup', 'status' => $status, 'payment_status' => 'unpaid',
            'subtotal_xof' => 2500, 'delivery_fee_xof' => 0, 'discount_xof' => 0, 'total_xof' => 2500,
        ]);
    }
}

<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\UserRole;
use App\Models\Order;
use App\Models\User;
use App\Notifications\OrderStatusChangedNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Tests\TestCase;

class ClientOrderNotificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_order_transition_notifies_only_the_order_customer(): void
    {
        Notification::fake();
        $secretary = User::factory()->create(['role' => UserRole::Secretary]);
        $customer = User::factory()->create(['role' => UserRole::Client]);
        $other = User::factory()->create(['role' => UserRole::Client]);
        $order = $this->orderFor($customer);

        $this->actingAs($secretary)->patch(route('secretary.orders.transition', $order), [
            'status' => OrderStatus::Validated->value,
            'expected_status' => OrderStatus::PendingValidation->value,
        ])->assertRedirect();

        Notification::assertSentTo($customer, OrderStatusChangedNotification::class);
        Notification::assertNotSentTo($other, OrderStatusChangedNotification::class);
    }

    public function test_inactive_customer_does_not_receive_status_notification(): void
    {
        Notification::fake();
        $secretary = User::factory()->create(['role' => UserRole::Secretary]);
        $customer = User::factory()->create(['role' => UserRole::Client, 'is_active' => false]);
        $order = $this->orderFor($customer);

        $this->actingAs($secretary)->patch(route('secretary.orders.transition', $order), [
            'status' => OrderStatus::Validated->value,
            'expected_status' => OrderStatus::PendingValidation->value,
        ])->assertRedirect();

        Notification::assertNotSentTo($customer, OrderStatusChangedNotification::class);
    }

    public function test_client_can_view_and_open_only_own_notifications(): void
    {
        $customer = User::factory()->create(['role' => UserRole::Client]);
        $other = User::factory()->create(['role' => UserRole::Client]);
        $order = $this->orderFor($customer, OrderStatus::Ready);
        $customer->notify(new OrderStatusChangedNotification($order, OrderStatus::Ready));
        $notification = $customer->unreadNotifications()->firstOrFail();

        $this->actingAs($customer)->get(route('client.notifications.index'))->assertOk()->assertSee($order->reference);
        $this->patch(route('client.notifications.open', $notification))->assertRedirect(route('client.orders.show', $order));
        $this->assertNotNull($notification->fresh()->read_at);

        $otherOrder = $this->orderFor($other, OrderStatus::Ready);
        $other->notify(new OrderStatusChangedNotification($otherOrder, OrderStatus::Ready));
        $otherNotification = $other->notifications()->firstOrFail();
        $this->actingAs($customer)->patch(route('client.notifications.open', $otherNotification))->assertNotFound();
    }

    public function test_staff_cannot_access_client_notification_routes(): void
    {
        $secretary = User::factory()->create(['role' => UserRole::Secretary]);

        $this->actingAs($secretary)->get(route('client.notifications.index'))->assertForbidden();
        $this->actingAs($secretary)->get(route('client.notifications.status'))->assertForbidden();
    }

    public function test_client_status_endpoint_does_not_expose_private_order_fields(): void
    {
        $customer = User::factory()->create(['role' => UserRole::Client]);
        $order = $this->orderFor($customer, OrderStatus::Preparing);
        $customer->notify(new OrderStatusChangedNotification($order, OrderStatus::Preparing));

        $this->actingAs($customer)->get(route('client.notifications.status'))
            ->assertOk()
            ->assertJsonPath('unread_count', 1)
            ->assertJsonMissingPath('notifications.0.customer_phone')
            ->assertJsonMissingPath('notifications.0.secretary_notes');
    }

    private function orderFor(User $customer, OrderStatus $status = OrderStatus::PendingValidation): Order
    {
        return Order::query()->create([
            'reference' => 'KNF-'.Str::upper(Str::random(10)), 'customer_id' => $customer->id,
            'customer_name' => $customer->name, 'customer_phone' => $customer->phone,
            'order_type' => 'pickup', 'status' => $status, 'payment_status' => PaymentStatus::Unpaid,
            'subtotal_xof' => 1800, 'delivery_fee_xof' => 0, 'discount_xof' => 0, 'total_xof' => 1800,
        ]);
    }
}

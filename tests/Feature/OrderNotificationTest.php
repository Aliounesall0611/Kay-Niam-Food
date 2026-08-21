<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\UserRole;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Notifications\NewOrderNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Tests\TestCase;

class OrderNotificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_new_checkout_notifies_only_active_staff(): void
    {
        Notification::fake();
        $secretary = User::factory()->create(['role' => UserRole::Secretary, 'is_active' => true]);
        $admin = User::factory()->create(['role' => UserRole::Admin, 'is_active' => true]);
        $inactive = User::factory()->create(['role' => UserRole::Secretary, 'is_active' => false]);
        $client = User::factory()->create(['role' => UserRole::Client]);
        $category = Category::query()->create(['name' => 'Menus', 'slug' => 'menus', 'is_active' => true]);
        $product = Product::query()->create(['category_id' => $category->id, 'name' => 'Menu test', 'slug' => 'menu-test', 'price_xof' => 2000, 'is_available' => true]);
        $token = (string) Str::uuid();

        $this->actingAs($client)->withSession([
            'cart' => [$product->id => ['quantity' => 1, 'instructions' => null]],
            'checkout_token' => $token,
        ])->post(route('checkout.store'), ['checkout_token' => $token, 'order_type' => 'pickup'])->assertRedirect();

        Notification::assertSentTo([$secretary, $admin], NewOrderNotification::class);
        Notification::assertNotSentTo($inactive, NewOrderNotification::class);
        Notification::assertNotSentTo($client, NewOrderNotification::class);
    }

    public function test_staff_can_view_open_and_mark_own_notification_as_read(): void
    {
        $secretary = User::factory()->create(['role' => UserRole::Secretary]);
        $order = $this->orderFor(User::factory()->create());
        $secretary->notify(new NewOrderNotification($order));
        $notification = $secretary->unreadNotifications()->firstOrFail();

        $this->actingAs($secretary)->get(route('staff.notifications.index'))->assertOk()->assertSee($order->reference);
        $this->patch(route('staff.notifications.open', $notification))->assertRedirect(route('secretary.orders.show', $order));

        $this->assertNotNull($notification->fresh()->read_at);
    }

    public function test_staff_cannot_open_another_users_notification(): void
    {
        $first = User::factory()->create(['role' => UserRole::Secretary]);
        $second = User::factory()->create(['role' => UserRole::Secretary]);
        $second->notify(new NewOrderNotification($this->orderFor(User::factory()->create())));
        $notification = $second->notifications()->firstOrFail();

        $this->actingAs($first)->patch(route('staff.notifications.open', $notification))->assertNotFound();
    }

    public function test_client_cannot_access_staff_notifications(): void
    {
        $client = User::factory()->create(['role' => UserRole::Client]);

        $this->actingAs($client)->get(route('staff.notifications.index'))->assertForbidden();
        $this->actingAs($client)->get(route('staff.notifications.status'))->assertForbidden();
    }

    public function test_read_all_and_status_endpoint_only_expose_safe_summary(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $order = $this->orderFor(User::factory()->create());
        $admin->notify(new NewOrderNotification($order));

        $this->actingAs($admin)->get(route('staff.notifications.status'))
            ->assertOk()
            ->assertJsonPath('unread_count', 1)
            ->assertJsonMissingPath('notifications.0.customer_phone');

        $this->patch(route('staff.notifications.read-all'))->assertRedirect();
        $this->assertSame(0, $admin->unreadNotifications()->count());
    }

    private function orderFor(User $client): Order
    {
        return Order::query()->create([
            'reference' => 'KNF-'.Str::upper(Str::random(10)), 'customer_id' => $client->id,
            'customer_name' => $client->name, 'customer_phone' => $client->phone,
            'order_type' => 'pickup', 'status' => OrderStatus::PendingValidation,
            'payment_status' => PaymentStatus::Unpaid, 'subtotal_xof' => 2500,
            'delivery_fee_xof' => 0, 'discount_xof' => 0, 'total_xof' => 2500,
        ]);
    }
}

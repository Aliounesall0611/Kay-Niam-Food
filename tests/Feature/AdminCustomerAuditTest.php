<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\UserRole;
use App\Models\ActivityLog;
use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class AdminCustomerAuditTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_list_clients_but_cannot_target_staff(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $client = User::factory()->create();
        $secretary = User::factory()->create(['role' => UserRole::Secretary]);
        $this->actingAs($admin)->get(route('admin.customers.index'))->assertOk()->assertSee($client->name)->assertDontSee($secretary->email);
        $this->get(route('admin.customers.show', $secretary))->assertNotFound();
    }

    public function test_admin_can_deactivate_client_with_reason_and_audit(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $client = User::factory()->create();
        $this->actingAs($admin)->patch(route('admin.customers.status', $client), ['is_active' => 0, 'expected_active' => 1, 'reason' => 'Demande vérifiée du client.'])->assertRedirect();
        $this->assertFalse($client->fresh()->is_active);
        $this->assertDatabaseHas('activity_logs', ['action' => 'customer.deactivated', 'subject_id' => $client->id, 'user_id' => $admin->id]);
    }

    public function test_reason_stale_updates_and_injection_filters_are_rejected(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $client = User::factory()->create();
        $this->actingAs($admin)->patch(route('admin.customers.status', $client), ['is_active' => 0, 'expected_active' => 1])->assertSessionHasErrors('reason');
        $client->update(['is_active' => false]);
        $this->patch(route('admin.customers.status', $client), ['is_active' => 1, 'expected_active' => 1, 'reason' => 'test'])->assertSessionHasErrors('is_active');
        $this->get(route('admin.activity-logs.index', ['action' => "x' OR 1=1 --"]))->assertSessionHasErrors('action');
    }

    public function test_only_admin_can_read_immutable_audit_log(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $client = User::factory()->create();
        $log = ActivityLog::create(['user_id' => $admin->id, 'action' => 'customer.activated', 'subject_type' => User::class, 'subject_id' => $client->id, 'new_values' => ['is_active' => true], 'ip_address' => '127.0.0.1']);
        $this->actingAs($admin)->get(route('admin.activity-logs.show', $log))->assertOk();
        $this->actingAs($client)->get(route('admin.activity-logs.index'))->assertForbidden();
    }

    public function test_order_transition_is_written_to_security_log(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $customer = User::factory()->create();
        $order = Order::create(['reference' => 'KNF-'.Str::random(8), 'customer_id' => $customer->id, 'customer_name' => $customer->name, 'customer_phone' => $customer->phone, 'order_type' => 'pickup', 'status' => OrderStatus::PendingValidation, 'payment_status' => PaymentStatus::Unpaid, 'subtotal_xof' => 1000, 'total_xof' => 1000]);
        $this->actingAs($admin)->patch(route('secretary.orders.transition', $order), ['status' => 'validated', 'expected_status' => 'pending_validation'])->assertRedirect();
        $this->assertDatabaseHas('activity_logs', ['action' => 'order.status_changed', 'subject_id' => $order->id]);
    }
}

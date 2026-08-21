<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Models\ActivityLog;
use App\Models\Order;
use App\Models\User;
use App\Notifications\OrderStatusChangedNotification;
use Illuminate\Validation\ValidationException;

class OrderWorkflowService
{
    /** @return list<OrderStatus> */
    public function allowedTransitions(OrderStatus $status): array
    {
        return match ($status) {
            OrderStatus::PendingValidation => [OrderStatus::Validated, OrderStatus::CustomerUnreachable, OrderStatus::Rejected],
            OrderStatus::CustomerUnreachable => [OrderStatus::Validated, OrderStatus::Rejected],
            OrderStatus::Validated => [OrderStatus::Preparing],
            OrderStatus::Preparing => [OrderStatus::Ready],
            OrderStatus::Ready => [OrderStatus::HandedOver],
            default => [],
        };
    }

    public function transition(Order $order, OrderStatus $target, User $actor, ?string $reason, ?string $notes, ?string $ipAddress = null): void
    {
        if (! in_array($target, $this->allowedTransitions($order->status), true)) {
            throw ValidationException::withMessages(['status' => 'Ce changement d’état n’est pas autorisé.']);
        }

        $oldStatus = $order->status;
        $attributes = ['status' => $target, 'secretary_notes' => $notes];

        if ($target === OrderStatus::Validated) {
            $attributes['validated_by'] = $actor->id;
            $attributes['validated_at'] = now();
            $attributes['closure_reason'] = null;
        }

        if (in_array($target, [OrderStatus::Rejected, OrderStatus::CustomerUnreachable], true)) {
            $attributes['closure_reason'] = $reason;
        }

        $order->update($attributes);
        $order->statusHistory()->create([
            'changed_by' => $actor->id,
            'old_status' => $oldStatus,
            'new_status' => $target,
            'reason' => $reason,
        ]);
        ActivityLog::create(['user_id' => $actor->id, 'action' => 'order.status_changed', 'subject_type' => Order::class, 'subject_id' => $order->id, 'old_values' => ['status' => $oldStatus->value], 'new_values' => ['status' => $target->value, 'reason' => $reason], 'ip_address' => $ipAddress]);

        $customer = $order->customer()->where('is_active', true)->first();
        $customer?->notify(new OrderStatusChangedNotification($order, $target));
    }
}

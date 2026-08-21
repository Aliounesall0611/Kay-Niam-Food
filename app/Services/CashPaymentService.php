<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\UserRole;
use App\Models\ActivityLog;
use App\Models\Order;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

class CashPaymentService
{
    public function record(Order $order, User $actor, string $idempotencyKey, ?string $ipAddress): Payment
    {
        if (! $actor->is_active || ! in_array($actor->role, [UserRole::Secretary, UserRole::Admin], true)) {
            throw new AccessDeniedHttpException('Action non autorisée.');
        }

        return DB::transaction(function () use ($order, $actor, $idempotencyKey, $ipAddress): Payment {
            $lockedOrder = Order::query()->whereKey($order->id)->lockForUpdate()->firstOrFail();
            $existing = Payment::query()->where('idempotency_key', $idempotencyKey)->first();

            if ($existing) {
                if ($existing->order_id !== $lockedOrder->id) {
                    throw ValidationException::withMessages(['payment' => 'Cette confirmation de paiement est invalide.']);
                }

                return $existing;
            }

            if (! in_array($lockedOrder->status, [OrderStatus::Validated, OrderStatus::Preparing, OrderStatus::Ready, OrderStatus::HandedOver], true)) {
                throw ValidationException::withMessages(['payment' => 'Cette commande ne peut pas être encaissée dans son état actuel.']);
            }

            if ($lockedOrder->payment_status === PaymentStatus::Paid || $lockedOrder->payments()->where('status', PaymentStatus::Paid)->exists()) {
                throw ValidationException::withMessages(['payment' => 'Cette commande est déjà payée.']);
            }

            $payment = $lockedOrder->payments()->create([
                'recorded_by' => $actor->id,
                'transaction_reference' => $this->newReference(),
                'idempotency_key' => $idempotencyKey,
                'method' => PaymentMethod::Cash,
                'status' => PaymentStatus::Paid,
                'amount_xof' => $lockedOrder->total_xof,
                'provider' => 'counter',
                'paid_at' => now(),
            ]);

            $lockedOrder->update(['payment_status' => PaymentStatus::Paid]);

            ActivityLog::query()->create([
                'user_id' => $actor->id,
                'action' => 'cash_payment.recorded',
                'subject_type' => Payment::class,
                'subject_id' => $payment->id,
                'old_values' => ['payment_status' => PaymentStatus::Unpaid->value],
                'new_values' => ['payment_status' => PaymentStatus::Paid->value, 'amount_xof' => $payment->amount_xof, 'method' => PaymentMethod::Cash->value],
                'ip_address' => $ipAddress,
            ]);

            return $payment;
        });
    }

    private function newReference(): string
    {
        do {
            $reference = 'CASH-'.now()->format('Ymd').'-'.Str::upper(Str::random(8));
        } while (Payment::query()->where('transaction_reference', $reference)->exists());

        return $reference;
    }
}

<?php

namespace App\Services;

use App\Enums\DiscountType;
use App\Models\Order;
use App\Models\Promotion;
use App\Models\User;
use Illuminate\Validation\ValidationException;

class PromotionService
{
    public function quote(int $subtotal, ?string $code, bool $lock = false): ?array
    {
        if (! $code) {
            return null;
        }
        $query = Promotion::query()->where('code', strtoupper(trim($code)));
        if ($lock) {
            $query->lockForUpdate();
        }
        $promotion = $query->first();
        if (! $promotion || ! $promotion->is_active || now()->lt($promotion->starts_at) || now()->gt($promotion->ends_at)) {
            throw ValidationException::withMessages(['promotion_code' => 'Ce code promotionnel est invalide ou expiré.']);
        }
        if ($promotion->usage_limit !== null && $promotion->usage_count >= $promotion->usage_limit) {
            throw ValidationException::withMessages(['promotion_code' => 'Ce code promotionnel a atteint sa limite d’utilisation.']);
        }
        if ($subtotal < $promotion->minimum_order_xof) {
            throw ValidationException::withMessages(['promotion_code' => 'Le minimum de commande requis pour ce code n’est pas atteint.']);
        }
        $discount = $promotion->discount_type === DiscountType::Percentage
            ? intdiv($subtotal * $promotion->value, 100) : $promotion->value;
        if ($promotion->maximum_discount_xof !== null) {
            $discount = min($discount, $promotion->maximum_discount_xof);
        }
        $discount = min($subtotal, max(0, $discount));

        return ['promotion' => $promotion, 'code' => $promotion->code, 'discount_xof' => $discount, 'total_xof' => $subtotal - $discount, 'label' => $promotion->name];
    }

    public function redeem(array $quote, Order $order, User $user): void
    {
        $quote['promotion']->redemptions()->create(['order_id' => $order->id, 'user_id' => $user->id, 'code' => $quote['code'], 'discount_xof' => $quote['discount_xof']]);
        $quote['promotion']->increment('usage_count');
    }
}

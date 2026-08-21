<?php

namespace App\Models;

use App\Enums\OrderStatus;
use App\Enums\OrderType;
use App\Enums\PaymentStatus;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    use HasUuids;

    protected $fillable = [
        'reference', 'checkout_token', 'customer_id', 'validated_by', 'customer_name', 'customer_phone',
        'delivery_address', 'order_type', 'status', 'payment_status', 'subtotal_xof',
        'delivery_fee_xof', 'discount_xof', 'total_xof', 'customer_notes',
        'secretary_notes', 'closure_reason', 'validated_at',
    ];

    protected $hidden = ['checkout_token'];

    protected function casts(): array
    {
        return [
            'order_type' => OrderType::class, 'status' => OrderStatus::class,
            'payment_status' => PaymentStatus::class, 'subtotal_xof' => 'integer',
            'delivery_fee_xof' => 'integer', 'discount_xof' => 'integer',
            'total_xof' => 'integer', 'validated_at' => 'immutable_datetime',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'customer_id');
    }

    public function validator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'validated_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function statusHistory(): HasMany
    {
        return $this->hasMany(OrderStatusHistory::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }
}

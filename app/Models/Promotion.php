<?php

namespace App\Models;

use App\Enums\DiscountType;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Promotion extends Model
{
    use HasUuids;

    protected $fillable = ['name', 'code', 'discount_type', 'value', 'minimum_order_xof', 'maximum_discount_xof', 'usage_limit', 'usage_count', 'starts_at', 'ends_at', 'is_active'];

    protected function casts(): array
    {
        return ['discount_type' => DiscountType::class, 'value' => 'integer', 'minimum_order_xof' => 'integer', 'maximum_discount_xof' => 'integer', 'usage_limit' => 'integer', 'usage_count' => 'integer', 'starts_at' => 'immutable_datetime', 'ends_at' => 'immutable_datetime', 'is_active' => 'boolean'];
    }

    public function redemptions(): HasMany
    {
        return $this->hasMany(PromotionRedemption::class);
    }
}

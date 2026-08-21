<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class PromotionRedemption extends Model
{
    use HasUuids;

    protected $fillable = ['promotion_id', 'order_id', 'user_id', 'code', 'discount_xof'];

    protected function casts(): array
    {
        return ['discount_xof' => 'integer'];
    }
}

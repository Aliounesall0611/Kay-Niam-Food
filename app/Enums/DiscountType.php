<?php

namespace App\Enums;

enum DiscountType: string
{
    case FixedAmount = 'fixed_amount';
    case Percentage = 'percentage';
}

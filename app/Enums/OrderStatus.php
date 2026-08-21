<?php

namespace App\Enums;

enum OrderStatus: string
{
    case PendingValidation = 'pending_validation';
    case CustomerUnreachable = 'customer_unreachable';
    case Validated = 'validated';
    case Preparing = 'preparing';
    case Ready = 'ready';
    case HandedOver = 'handed_over';
    case Delivered = 'delivered';
    case Rejected = 'rejected';
    case Cancelled = 'cancelled';
}

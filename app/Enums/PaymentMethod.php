<?php

namespace App\Enums;

enum PaymentMethod: string
{
    case Cash = 'cash';
    case MobileMoney = 'mobile_money';
    case BankCard = 'bank_card';
    case ManualTransfer = 'manual_transfer';
}

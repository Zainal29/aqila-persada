<?php

namespace App\Enums;

enum PaymentMethod: string
{
    case Xendit = 'xendit';
    case ManualTransfer = 'manual_transfer';
}

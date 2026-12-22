<?php

namespace App\Enums;

enum InvoiceStatus: string
{
    case Pending = 'pending';
    case WaitingVerification = 'waiting_verification';
    case Paid = 'paid';
    case Expired = 'expired';
}

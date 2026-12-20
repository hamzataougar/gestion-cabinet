<?php

namespace App\Enums;

enum PaymentMethod: string
{
    case Cash = 'cash';
    case Card = 'card';
    case Cheque = 'cheque';
    case Transfer = 'transfer';
    case Other = 'other';
}

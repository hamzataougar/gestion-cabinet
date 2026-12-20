<?php

namespace App\Enums;

enum CreditTxType: string
{
    case Purchase = 'purchase';
    case Usage = 'usage';
    case Refund = 'refund';
    case Adjustment = 'adjustment';
    case Bonus = 'bonus';
}

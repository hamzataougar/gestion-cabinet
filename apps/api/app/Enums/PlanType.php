<?php

namespace App\Enums;

enum PlanType: string
{
    case License = 'license';
    case AnnualService = 'annual_service';
    case MonthlySubscription = 'monthly_subscription';
    case CreditPack = 'credit_pack';
    case Option = 'option';
}

<?php

namespace App\Enums;

enum HistoryType: string
{
    case Medical = 'medical';
    case Surgical = 'surgical';
    case Family = 'family';
    case Allergy = 'allergy';
    case GynecoObstetric = 'gyneco_obstetric';
    case Lifestyle = 'lifestyle';
}

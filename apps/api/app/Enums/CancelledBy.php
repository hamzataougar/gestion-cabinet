<?php

namespace App\Enums;

enum CancelledBy: string
{
    case Patient = 'patient';
    case Cabinet = 'cabinet';
    case System = 'system';
}

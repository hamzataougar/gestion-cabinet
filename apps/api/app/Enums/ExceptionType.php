<?php

namespace App\Enums;

enum ExceptionType: string
{
    case Holiday = 'holiday';
    case Absence = 'absence';
    case Training = 'training';
    case ExtraOpening = 'extra_opening';
}

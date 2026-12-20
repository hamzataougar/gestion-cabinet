<?php

namespace App\Enums;

enum AppointmentStatus: string
{
    case Pending = 'pending';
    case Confirmed = 'confirmed';
    case Arrived = 'arrived';
    case InConsultation = 'in_consultation';
    case Done = 'done';
    case NoShow = 'no_show';
    case Cancelled = 'cancelled';
}

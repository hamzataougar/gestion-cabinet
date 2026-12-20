<?php

namespace App\Enums;

enum AppointmentSource: string
{
    case Desk = 'desk';
    case Phone = 'phone';
    case Online = 'online';
    case Whatsapp = 'whatsapp';
}

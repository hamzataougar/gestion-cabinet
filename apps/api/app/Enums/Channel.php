<?php

namespace App\Enums;

enum Channel: string
{
    case Whatsapp = 'whatsapp';
    case Sms = 'sms';
    case Email = 'email';
}

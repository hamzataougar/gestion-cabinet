<?php

namespace App\Enums;

enum ConsentType: string
{
    case DataProcessing = 'data_processing';
    case Whatsapp = 'whatsapp';
    case Sms = 'sms';
    case Email = 'email';
}

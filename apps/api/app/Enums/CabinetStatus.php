<?php

namespace App\Enums;

enum CabinetStatus: string
{
    case Trial = 'trial';
    case Active = 'active';
    case Suspended = 'suspended';
    case Archived = 'archived';
}

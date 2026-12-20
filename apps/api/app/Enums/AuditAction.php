<?php

namespace App\Enums;

enum AuditAction: string
{
    case View = 'view';
    case Create = 'create';
    case Update = 'update';
    case Delete = 'delete';
    case Export = 'export';
    case Print = 'print';
    case Login = 'login';
    case LoginFailed = 'login_failed';
}

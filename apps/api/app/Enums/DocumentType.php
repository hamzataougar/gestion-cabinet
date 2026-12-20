<?php

namespace App\Enums;

enum DocumentType: string
{
    case LabResult = 'lab_result';
    case Imaging = 'imaging';
    case Letter = 'letter';
    case Report = 'report';
    case Other = 'other';
}

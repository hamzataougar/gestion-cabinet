<?php

namespace App\Enums;

enum DocTemplateType: string
{
    case Certificate = 'certificate';
    case SickLeave = 'sick_leave';
    case ReferralLetter = 'referral_letter';
    case ImagingRequest = 'imaging_request';
    case LabRequest = 'lab_request';
    case Other = 'other';

    /** Titre imprimé, repris sur la page de vérification et dans l'export. */
    public function label(): string
    {
        return match ($this) {
            self::Certificate => 'Certificat médical',
            self::SickLeave => 'Arrêt de travail',
            self::ReferralLetter => 'Lettre d’orientation',
            self::ImagingRequest => 'Demande d’imagerie',
            self::LabRequest => 'Demande d’analyses',
            self::Other => 'Document médical',
        };
    }
}

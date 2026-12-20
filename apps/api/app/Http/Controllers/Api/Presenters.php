<?php

namespace App\Http\Controllers\Api;

use App\Models\Appointment;
use App\Models\Patient;
use App\Support\Tz;

/** Mise en forme JSON commune. Les identifiants exposés sont les ULID, jamais les id internes. */
class Presenters
{
    public static function patientSummary(?Patient $p): ?array
    {
        if (! $p) {
            return null;
        }

        return [
            'ulid' => $p->ulid, 'file_number' => $p->file_number, 'first_name' => $p->first_name, 'last_name' => $p->last_name,
            'full_name' => $p->first_name.' '.$p->last_name, 'sex' => $p->sex?->value,
            'birth_date' => $p->birth_date?->toDateString(), 'age' => $p->birth_date?->age, 'phone' => $p->phone,
        ];
    }

    public static function appointment(Appointment $a): array
    {
        return [
            'ulid' => $a->ulid,
            'starts_at' => Tz::local($a->starts_at), 'ends_at' => Tz::local($a->ends_at),
            'status' => $a->status->value, 'source' => $a->source->value, 'is_urgent' => $a->is_urgent,
            'type' => $a->appointmentType ? ['id' => $a->appointmentType->id, 'name' => $a->appointmentType->name_fr, 'color' => $a->appointmentType->color] : null,
            'practitioner' => $a->practitioner ? ['ulid' => $a->practitioner->ulid, 'name' => $a->practitioner->fullName(), 'color' => $a->practitioner->agenda_color] : null,
            'patient' => self::patientSummary($a->patient),
            'checked_in_at' => Tz::local($a->checked_in_at), 'patient_message' => $a->patient_message, 'phone_verified' => $a->phone_verified, 'internal_note' => $a->internal_note,
        ];
    }
}

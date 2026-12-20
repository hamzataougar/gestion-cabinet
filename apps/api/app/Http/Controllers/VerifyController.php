<?php

namespace App\Http\Controllers;

use App\Models\GeneratedDocument;
use App\Models\Prescription;

/**
 * Page publique ouverte par le QR code d'une ordonnance ou d'un certificat.
 * Montre l'authenticité sans exposer l'identité complète du patient (initiales seulement).
 */
class VerifyController extends Controller
{
    public function __invoke(string $code)
    {
        $code = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $code));
        $prescription = Prescription::withoutGlobalScopes()->with(['practitioner' => fn ($q) => $q->withoutGlobalScopes(), 'patient' => fn ($q) => $q->withoutGlobalScopes(), 'prescriptionItems', 'cabinet'])
            ->where('verification_code', $code)->first();
        $document = $prescription ? null : GeneratedDocument::withoutGlobalScopes()->with(['practitioner' => fn ($q) => $q->withoutGlobalScopes(), 'patient' => fn ($q) => $q->withoutGlobalScopes(), 'cabinet'])
            ->where('verification_code', $code)->first();
        $record = $prescription ?? $document;

        return response()->view('public.verify', [
            'code' => $code,
            'record' => $record,
            'kind' => $prescription ? 'Ordonnance' : $document?->type->label(),
            'cancelled' => $prescription && $prescription->status->value === 'cancelled',
            'initials' => $record ? mb_substr($record->patient->first_name, 0, 1).'. '.mb_substr($record->patient->last_name, 0, 1).'.' : null,
            'items' => $prescription?->prescriptionItems->sortBy('sort_order') ?? collect(),
        ], $record ? 200 : 404)->header('X-Robots-Tag', 'noindex');
    }
}

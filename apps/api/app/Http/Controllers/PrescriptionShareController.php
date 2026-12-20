<?php

namespace App\Http\Controllers;

use App\Models\Cabinet;
use App\Models\Prescription;
use App\Support\Audit;
use App\Support\CurrentCabinet;
use App\Support\MedicalPdf;

/** PDF de l'ordonnance ouvert par le patient depuis le lien WhatsApp (signé, 7 jours). Chaque ouverture est tracée. */
class PrescriptionShareController extends Controller
{
    public function __invoke(string $code)
    {
        $rx = Prescription::withoutGlobalScopes()->where('verification_code', strtoupper($code))->firstOrFail();
        abort_if($rx->status->value === 'cancelled', 410, 'Cette ordonnance a été annulée par le médecin.');
        app(CurrentCabinet::class)->set(Cabinet::findOrFail($rx->cabinet_id));
        Audit::log('view', $rx, $rx->patient_id, ['via' => 'lien patient']);

        return MedicalPdf::prescription($rx)->stream("ordonnance-{$rx->verification_code}.pdf")
            ->header('X-Robots-Tag', 'noindex')->header('Cache-Control', 'private, no-store');
    }
}

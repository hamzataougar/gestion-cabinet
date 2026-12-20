<?php

namespace App\Support;

use App\Http\Controllers\Api\BrandingController;
use App\Models\Cabinet;
use App\Models\CabinetSetting;
use App\Models\GeneratedDocument;
use App\Models\Invoice;
use App\Models\Practitioner;
use App\Models\Prescription;
use Barryvdh\DomPDF\Facade\Pdf;
use chillerlan\QRCode\Output\QRGdImagePNG;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;

/** PDF des ordonnances, certificats et factures. Format A5 (usage courant au Maroc pour les ordonnances). */
class MedicalPdf
{
    public static function qr(string $url): string
    {
        $options = new QROptions(['outputInterface' => QRGdImagePNG::class, 'scale' => 4, 'outputBase64' => true, 'quietzoneSize' => 1]);

        return (new QRCode($options))->render($url);
    }

    public static function verifyUrl(string $code): string
    {
        return rtrim(config('app.verify_url'), '/').'/'.$code;
    }

    /** Données d'en-tête communes : cabinet, praticien, mise en page personnalisée. */
    private static function header(Cabinet $cabinet, ?Practitioner $practitioner): array
    {
        $settings = CabinetSetting::find($cabinet->id);

        return [
            'cabinet' => $cabinet->loadMissing('city'),
            'practitioner' => $practitioner?->loadMissing('specialty'),
            'layout' => $settings?->prescription_layout ?? [],
            'logo' => BrandingController::dataUri($cabinet->logo_path),
            'signature' => BrandingController::dataUri($practitioner?->signature_path),
            'stamp' => BrandingController::dataUri($practitioner?->stamp_path),
        ];
    }

    public static function prescription(Prescription $r)
    {
        $r->loadMissing(['patient', 'practitioner', 'prescriptionItems', 'cabinet']);

        return Pdf::setOption(['isFontSubsettingEnabled' => true, 'defaultFont' => 'DejaVu Sans'])->loadView('pdf.prescription', self::header($r->cabinet, $r->practitioner) + [
            'prescription' => $r,
            'patient' => $r->patient,
            'items' => $r->prescriptionItems->sortBy('sort_order'),
            'qr' => self::qr(self::verifyUrl($r->verification_code)),
            'verifyUrl' => self::verifyUrl($r->verification_code),
        ])->setPaper('a5');
    }

    public static function document(GeneratedDocument $d)
    {
        $d->loadMissing(['patient', 'practitioner', 'cabinet']);

        return Pdf::setOption(['isFontSubsettingEnabled' => true, 'defaultFont' => 'DejaVu Sans'])->loadView('pdf.document', self::header($d->cabinet, $d->practitioner) + [
            'document' => $d,
            'patient' => $d->patient,
            'title' => $d->type->label(),
            'qr' => self::qr(self::verifyUrl($d->verification_code)),
            'verifyUrl' => self::verifyUrl($d->verification_code),
        ])->setPaper('a5');
    }

    public static function invoice(Invoice $i)
    {
        $i->loadMissing(['patient', 'practitioner', 'invoiceItems', 'payments', 'cabinet', 'insurer']);

        return Pdf::setOption(['isFontSubsettingEnabled' => true, 'defaultFont' => 'DejaVu Sans'])->loadView('pdf.invoice', self::header($i->cabinet, $i->practitioner) + ['invoice' => $i, 'patient' => $i->patient])->setPaper('a4');
    }
}

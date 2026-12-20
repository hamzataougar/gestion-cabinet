<?php

namespace App\Support;

use App\Models\Appointment;
use App\Models\Cabinet;
use App\Models\Consultation;
use App\Models\Document;
use App\Models\GeneratedDocument;
use App\Models\Invoice;
use App\Models\Patient;
use App\Models\Payment;
use App\Models\Prescription;
use Illuminate\Support\Str;
use ZipArchive;

/**
 * Export des données d'un cabinet (ou d'un seul patient) : fichiers CSV lisibles dans Excel + pièces jointes.
 * Le médecin reste propriétaire de ses données : il peut partir avec.
 */
class CabinetExporter
{
    /** Valeurs internes traduites pour un lecteur humain. */
    private const LABELS = [
        'female' => 'Femme', 'male' => 'Homme', 'pending' => 'En attente', 'confirmed' => 'Confirmé', 'arrived' => 'Arrivé', 'in_consultation' => 'En consultation', 'done' => 'Terminé',
        'no_show' => 'Absent', 'cancelled' => 'Annulé', 'draft' => 'Brouillon', 'signed' => 'Signée', 'issued' => 'Émise', 'paid' => 'Payée', 'partially_paid' => 'Payée en partie',
        'desk' => 'Accueil', 'online' => 'Site', 'phone' => 'Téléphone', 'whatsapp' => 'WhatsApp', 'cash' => 'Espèces', 'card' => 'Carte', 'cheque' => 'Chèque', 'transfer' => 'Virement', 'other' => 'Autre',
        'medical' => 'Médical', 'surgical' => 'Chirurgical', 'family' => 'Familial', 'allergy' => 'Allergie', 'gyneco_obstetric' => 'Gynéco-obstétrical', 'lifestyle' => 'Mode de vie', 'treatment' => 'Traitement en cours',
        'certificate' => 'Certificat médical', 'sick_leave' => 'Arrêt de travail', 'referral_letter' => 'Lettre d’orientation', 'imaging_request' => 'Demande d’imagerie', 'lab_request' => 'Demande d’analyses',
    ];

    private ZipArchive $zip;

    /** @var list<string> */
    private array $temp = [];

    /** Écrit l'archive et retourne son chemin temporaire (à supprimer après l'envoi). */
    public function build(Cabinet $cabinet, ?Patient $patient = null, bool $files = true): string
    {
        $path = tempnam(sys_get_temp_dir(), 'export');
        $this->zip = new ZipArchive;
        throw_unless($this->zip->open($path, ZipArchive::OVERWRITE) === true, \RuntimeException::class, 'Archive impossible à créer.');
        $only = fn ($q, string $col = 'patient_id') => $patient ? $q->where($col, $patient->id) : $q;
        $name = fn ($p) => $p ? "$p->first_name $p->last_name" : '';

        $this->csv('patients', ['N° dossier', 'Nom', 'Prénom', 'Nom (arabe)', 'Prénom (arabe)', 'Sexe', 'Naissance', 'CIN', 'Téléphone', 'Téléphone 2', 'E-mail', 'Adresse', 'Ville', 'Profession', 'Groupe sanguin', 'Couverture', 'N° immatriculation', 'Notes', 'Archivé le'],
            $only(Patient::withTrashed()->with(['city', 'patientInsurances.insurer']), 'id'), fn ($p) => [$p->file_number, $p->last_name, $p->first_name, $p->last_name_ar, $p->first_name_ar, self::label($p->sex?->value), $p->birth_date?->toDateString(), $p->cin,
                $p->phone, $p->phone_secondary, $p->email, $p->address, $p->city?->name_fr, $p->profession, $p->blood_group, $p->patientInsurances->first()?->insurer?->name, $p->patientInsurances->first()?->membership_number, $p->notes, self::when($p->deleted_at)]);
        $this->csv('antecedents-et-traitements', ['N° dossier', 'Patient', 'Nature', 'Libellé', 'Précision'],
            $only(Patient::withTrashed()->with(['medicalHistories', 'currentTreatments']), 'id'), fn ($p) => [...$p->medicalHistories->map(fn ($h) => [$p->file_number, $name($p), self::label($h->type->value), $h->label, $h->details]),
                ...$p->currentTreatments->map(fn ($t) => [$p->file_number, $name($p), self::LABELS['treatment'], $t->label, $t->dosage])], many: true);
        $this->csv('rendez-vous', ['Début', 'Fin', 'N° dossier', 'Patient', 'Praticien', 'Motif', 'Statut', 'Origine', 'Note interne'],
            $only(Appointment::with(['patient', 'practitioner', 'appointmentType'])), fn ($a) => [self::when($a->starts_at), self::when($a->ends_at), $a->patient?->file_number, $name($a->patient), $a->practitioner?->fullName(), $a->appointmentType?->name_fr, self::label($a->status->value), self::label($a->source->value), $a->internal_note]);
        $this->csv('consultations', ['Date', 'N° dossier', 'Patient', 'Praticien', 'Motif', 'Histoire', 'Examen', 'Diagnostic', 'Conduite à tenir', 'Statut'],
            $only(Consultation::with(['patient', 'practitioner'])), fn ($c) => [self::when($c->started_at), $c->patient?->file_number, $name($c->patient), $c->practitioner?->fullName(), $c->reason, $c->history, $c->examination, $c->diagnosis, $c->plan, self::label($c->status->value)]);
        $this->csv('ordonnances', ['Date', 'N° dossier', 'Patient', 'Praticien', 'Médicament', 'Posologie', 'Jours', 'Quantité', 'Statut', 'Code'],
            $only(Prescription::with(['patient', 'practitioner', 'prescriptionItems'])), fn ($r) => $r->prescriptionItems->map(fn ($i) => [$r->issued_on->toDateString(), $r->patient?->file_number, $name($r->patient), $r->practitioner?->fullName(), $i->drug_label, $i->dosage, $i->duration_days, $i->quantity, self::label($r->status->value), $r->verification_code])->all(), many: true);
        $this->csv('certificats-et-courriers', ['Date', 'N° dossier', 'Patient', 'Type', 'Texte'],
            $only(GeneratedDocument::with('patient')), fn ($d) => [$d->issued_on->toDateString(), $d->patient?->file_number, $name($d->patient), self::label($d->type->value), $d->content]);
        $this->csv('factures', ['N°', 'Date', 'N° dossier', 'Patient', 'Sous-total', 'Remise', 'Total', 'Réglé', 'Statut'],
            $only(Invoice::with('patient')), fn ($i) => [$i->number, $i->issued_on->toDateString(), $i->patient?->file_number, $name($i->patient), $i->subtotal, $i->discount_amount, $i->total, $i->amount_paid, self::label($i->status->value)]);
        $this->csv('paiements', ['Date', 'Facture', 'Montant', 'Mode', 'Référence'],
            $patient ? Payment::with('invoice')->whereIn('invoice_id', $patient->invoices()->select('id')) : Payment::with('invoice'), fn ($p) => [self::when($p->paid_at), $p->invoice?->number, $p->amount, self::label($p->method->value), $p->reference]);

        if ($files) {
            foreach ($only(Document::with('patient'))->lazyById(50) as $d) {
                if (($contents = EncryptedFile::get($d->disk, $d->path)) !== null) {
                    $tmp = $this->tempFile();
                    file_put_contents($tmp, $contents);
                    $ext = ['application/pdf' => 'pdf', 'image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'][$d->mime_type] ?? 'bin';
                    $this->zip->addFile($tmp, 'pieces-jointes/'.($d->patient?->file_number ?? 'sans-dossier').'/'.$d->document_date?->toDateString().'-'.Str::slug($d->title).'-'.$d->id.'.'.$ext);
                }
            }
        }
        $this->zip->addFromString('LISEZ-MOI.txt', "Export Tabib Pro — {$cabinet->name}\r\nCréé le ".Tz::now()->format('d/m/Y H:i')
            .($patient ? "\r\nDossier : {$patient->file_number} {$patient->first_name} {$patient->last_name}" : '')
            ."\r\n\r\nCe fichier contient des données médicales confidentielles. Conservez-le dans un endroit sûr.\r\nLes fichiers .csv s’ouvrent avec Excel ou LibreOffice (séparateur : point-virgule).\r\n");
        $this->zip->close();
        array_map(fn ($f) => @unlink($f), $this->temp);

        return $path;
    }

    private function tempFile(): string
    {
        return $this->temp[] = tempnam(sys_get_temp_dir(), 'exp');
    }

    private function csv(string $file, array $head, $query, callable $row, bool $many = false): void
    {
        $tmp = $this->tempFile();
        $h = fopen($tmp, 'w');
        fwrite($h, "\xEF\xBB\xBF"); // pour qu'Excel lise les accents et l'arabe
        fputcsv($h, $head, ';', '"', '');
        foreach ($query->lazyById(200) as $model) {
            foreach ($many ? $row($model) : [$row($model)] as $r) {
                fputcsv($h, array_map(self::cell(...), $r), ';', '"', '');
            }
        }
        fclose($h);
        $this->zip->addFile($tmp, "$file.csv");
    }

    /** Date et heure du cabinet, reconnues par Excel. */
    private static function when(?\DateTimeInterface $d): ?string
    {
        return ($l = Tz::local($d)) ? str_replace('T', ' ', substr($l, 0, 16)) : null;
    }

    private static function label(?string $v): ?string
    {
        return self::LABELS[$v] ?? $v;
    }

    /** Un texte saisi par un visiteur ne doit pas être exécuté comme une formule par Excel. */
    private static function cell(mixed $v): string
    {
        $s = (string) $v;

        return $s !== '' && ! is_numeric($s) && str_contains("=+-@\t\r", $s[0]) ? "'".$s : $s;
    }
}

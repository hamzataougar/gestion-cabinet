<?php

namespace App\Http\Controllers\Api;

use App\Enums\AppointmentStatus;
use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Enums\DocTemplateType;
use App\Models\Consultation;
use App\Models\CurrentTreatment;
use App\Models\DocumentTemplate;
use App\Models\Drug;
use App\Models\GeneratedDocument;
use App\Models\MedicalHistory;
use App\Models\Patient;
use App\Models\Practitioner;
use App\Models\Prescription;
use App\Models\VitalSign;
use App\Support\Audit;
use App\Support\CurrentCabinet;
use App\Support\MedicalPdf;
use App\Support\Tz;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Écriture du dossier médical : consultations, constantes, antécédents, traitements,
 * ordonnances et certificats. Réservé à la permission medical.write.
 * Une consultation signée n'est plus modifiable (traçabilité).
 */
class MedicalController extends Controller
{
    /** Praticien rattaché à l'utilisateur connecté dans le cabinet courant. */
    private function practitioner(Request $request): Practitioner
    {
        $p = Practitioner::where('user_id', $request->user()->id)->first();
        abort_unless($p, 403, 'Seul un praticien du cabinet peut effectuer cette action.');

        return $p;
    }

    public static function consultationPayload(Consultation $c, bool $withPrivate): array
    {
        $c->loadMissing(['patient', 'practitioner', 'vitalSigns', 'appointment.appointmentType']);
        $vital = $c->vitalSigns->sortByDesc('measured_at')->first();
        $patient = $c->patient;

        return [
            'ulid' => $c->ulid,
            'status' => $c->status->value,
            'started_at' => Tz::local($c->started_at),
            'ended_at' => Tz::local($c->ended_at),
            'signed_at' => Tz::local($c->signed_at),
            'reason' => $c->reason,
            'history' => $c->history,
            'examination' => $c->examination,
            'diagnosis' => $c->diagnosis,
            'plan' => $c->plan,
            'private_note' => $withPrivate ? $c->private_note : null,
            'practitioner' => ['ulid' => $c->practitioner->ulid, 'name' => $c->practitioner->fullName()],
            'appointment' => $c->appointment ? ['ulid' => $c->appointment->ulid, 'type' => $c->appointment->appointmentType?->name_fr] : null,
            'vitals' => $vital ? [
                'weight_kg' => $vital->weight_kg !== null ? (float) $vital->weight_kg : null, 'height_cm' => $vital->height_cm !== null ? (float) $vital->height_cm : null,
                'systolic' => $vital->systolic, 'diastolic' => $vital->diastolic, 'heart_rate' => $vital->heart_rate,
                'temperature_c' => $vital->temperature_c !== null ? (float) $vital->temperature_c : null, 'spo2' => $vital->spo2,
                'glycemia_g_l' => $vital->glycemia_g_l !== null ? (float) $vital->glycemia_g_l : null,
            ] : null,
            'patient' => Presenters::patientSummary($patient) + [
                'insurer' => $patient->patientInsurances()->with('insurer')->first()?->insurer?->name,
                'histories' => $patient->medicalHistories()->where('is_active', true)->get()->map(fn ($h) => self::history($h)),
                'treatments' => $patient->currentTreatments()->whereNull('ended_on')->get()->map(fn ($t) => self::treatment($t)),
                'previous' => $patient->consultations()->where('id', '!=', $c->id)->where('status', 'signed')->orderByDesc('started_at')->limit(5)->get()
                    ->map(fn ($p) => ['ulid' => $p->ulid, 'started_at' => Tz::local($p->started_at), 'reason' => $p->reason, 'diagnosis' => $p->diagnosis, 'plan' => $p->plan]),
            ],
            'prescriptions' => Prescription::with('prescriptionItems')->where('consultation_id', $c->id)->get()->map(fn ($r) => self::prescription($r)),
            'documents' => GeneratedDocument::where('consultation_id', $c->id)->get()->map(fn ($d) => ['ulid' => $d->ulid, 'type' => $d->type->value, 'issued_on' => $d->issued_on->toDateString()]),
        ];
    }

    public static function history(MedicalHistory $h): array
    {
        return ['id' => $h->id, 'type' => $h->type->value, 'label' => $h->label, 'severity' => $h->severity, 'details' => $h->details, 'is_active' => $h->is_active, 'started_on' => $h->started_on?->toDateString()];
    }

    public static function treatment(CurrentTreatment $t): array
    {
        return ['id' => $t->id, 'label' => $t->label, 'dosage' => $t->dosage, 'is_external' => $t->is_external, 'started_on' => $t->started_on?->toDateString()];
    }

    public static function prescription(Prescription $r): array
    {
        return [
            'ulid' => $r->ulid, 'issued_on' => $r->issued_on->toDateString(), 'status' => $r->status->value, 'notes' => $r->notes,
            'verification_code' => $r->verification_code,
            'items' => $r->prescriptionItems->sortBy('sort_order')->values()->map(fn ($i) => [
                'drug_id' => $i->drug_id, 'label' => $i->drug_label, 'dosage' => $i->dosage, 'duration_days' => $i->duration_days,
                'quantity' => $i->quantity, 'instructions' => $i->instructions, 'is_substitutable' => $i->is_substitutable,
            ]),
        ];
    }

    // ---------------------------------------------------------------- Consultations

    public function show(Request $request, Consultation $consultation)
    {
        Audit::log('view', $consultation, $consultation->patient_id);
        $own = $consultation->practitioner->user_id === $request->user()->id;

        return self::consultationPayload($consultation, $own);
    }

    /** Démarre (ou rouvre) la consultation liée à un rendez-vous. */
    public function startFromAppointment(Request $request, Appointment $appointment)
    {
        $practitioner = $this->practitioner($request);
        $consultation = Consultation::where('appointment_id', $appointment->id)->first();
        if (! $consultation) {
            $consultation = DB::transaction(function () use ($appointment, $practitioner) {
                $c = Consultation::create([
                    'patient_id' => $appointment->patient_id, 'practitioner_id' => $practitioner->id, 'appointment_id' => $appointment->id,
                    'started_at' => now(), 'reason' => $appointment->appointmentType?->name_fr, 'status' => 'draft',
                ]);
                if (in_array($appointment->status, [AppointmentStatus::Pending, AppointmentStatus::Confirmed, AppointmentStatus::Arrived], true)) {
                    $appointment->update(['status' => AppointmentStatus::InConsultation, 'checked_in_at' => $appointment->checked_in_at ?? now()]);
                }

                return $c;
            });
            Audit::log('create', $consultation, $consultation->patient_id);
        }

        return response()->json(['ulid' => $consultation->ulid], $consultation->wasRecentlyCreated ? 201 : 200);
    }

    /** Consultation sans rendez-vous (patient venu sans RDV, téléconseil…). */
    public function store(Request $request)
    {
        $data = $request->validate(['patient' => 'required|string', 'reason' => 'nullable|string|max:255']);
        $practitioner = $this->practitioner($request);
        $patient = Patient::where('ulid', $data['patient'])->firstOrFail();
        $c = Consultation::create(['patient_id' => $patient->id, 'practitioner_id' => $practitioner->id, 'started_at' => now(), 'reason' => $data['reason'] ?? null, 'status' => 'draft']);
        Audit::log('create', $c, $patient->id);

        return response()->json(['ulid' => $c->ulid], 201);
    }

    public function update(Request $request, Consultation $consultation)
    {
        abort_if($consultation->status->value === 'signed', 409, 'Consultation signée : elle ne peut plus être modifiée.');
        $data = $request->validate([
            'reason' => 'nullable|string|max:255', 'history' => 'nullable|string|max:20000', 'examination' => 'nullable|string|max:20000',
            'diagnosis' => 'nullable|string|max:5000', 'plan' => 'nullable|string|max:20000', 'private_note' => 'nullable|string|max:5000',
            'vitals' => 'nullable|array',
            'vitals.weight_kg' => 'nullable|numeric|between:0.5,400', 'vitals.height_cm' => 'nullable|numeric|between:20,250',
            'vitals.systolic' => 'nullable|integer|between:40,300', 'vitals.diastolic' => 'nullable|integer|between:20,200',
            'vitals.heart_rate' => 'nullable|integer|between:20,250', 'vitals.temperature_c' => 'nullable|numeric|between:30,45',
            'vitals.spo2' => 'nullable|integer|between:50,100', 'vitals.glycemia_g_l' => 'nullable|numeric|between:0.2,10',
        ]);
        $fields = collect($data)->except('vitals')->all();
        if ($consultation->practitioner->user_id !== $request->user()->id) {
            unset($fields['private_note']);
        }

        DB::transaction(function () use ($consultation, $fields, $data, $request) {
            $consultation->update($fields);
            $vitals = array_filter($data['vitals'] ?? [], fn ($v) => $v !== null && $v !== '');
            if ($vitals) {
                VitalSign::updateOrCreate(
                    ['consultation_id' => $consultation->id],
                    $vitals + ['patient_id' => $consultation->patient_id, 'measured_at' => now(), 'recorded_by' => $request->user()->id],
                );
            }
        });
        Audit::log('update', $consultation, $consultation->patient_id, ['fields' => array_keys($fields)]);

        return self::consultationPayload($consultation->fresh(), true);
    }

    /** Signature : fige la consultation, clôt le rendez-vous. */
    public function sign(Request $request, Consultation $consultation)
    {
        abort_unless($consultation->practitioner->user_id === $request->user()->id, 403, 'Seul le praticien de la consultation peut la signer.');
        abort_if($consultation->status->value === 'signed', 409, 'Consultation déjà signée.');
        DB::transaction(function () use ($consultation) {
            $consultation->update(['status' => 'signed', 'signed_at' => now(), 'ended_at' => $consultation->ended_at ?? now()]);
            $consultation->appointment?->update(['status' => AppointmentStatus::Done]);
        });
        Audit::log('update', $consultation, $consultation->patient_id, ['status' => 'signed']);

        return self::consultationPayload($consultation->fresh(), true);
    }

    // ---------------------------------------------------------------- Antécédents et traitements

    public function storeHistory(Request $request, Patient $patient)
    {
        $data = $request->validate([
            'type' => ['required', Rule::in(['medical', 'surgical', 'family', 'allergy', 'gyneco_obstetric', 'lifestyle'])],
            'label' => 'required|string|max:200', 'details' => 'nullable|string|max:5000',
            'severity' => 'nullable|in:mild,moderate,severe', 'started_on' => 'nullable|date',
        ]);
        $h = MedicalHistory::create($data + ['patient_id' => $patient->id, 'is_active' => true, 'recorded_by' => $request->user()->id]);
        Audit::log('create', $h, $patient->id);

        return response()->json(self::history($h), 201);
    }

    public function destroyHistory(Patient $patient, int $history)
    {
        $h = MedicalHistory::where('patient_id', $patient->id)->findOrFail($history);
        $h->update(['is_active' => false, 'ended_on' => now()->toDateString()]);
        Audit::log('update', $h, $patient->id, ['is_active' => false]);

        return response()->noContent();
    }

    public function storeTreatment(Request $request, Patient $patient)
    {
        $data = $request->validate(['label' => 'required|string|max:200', 'dosage' => 'nullable|string|max:200', 'is_external' => 'boolean', 'drug_id' => 'nullable|integer|exists:drugs,id']);
        $t = CurrentTreatment::create($data + ['patient_id' => $patient->id, 'started_on' => now()->toDateString()]);
        Audit::log('create', $t, $patient->id);

        return response()->json(self::treatment($t), 201);
    }

    public function destroyTreatment(Patient $patient, int $treatment)
    {
        $t = CurrentTreatment::where('patient_id', $patient->id)->findOrFail($treatment);
        $t->update(['ended_on' => now()->toDateString()]);
        Audit::log('update', $t, $patient->id, ['ended_on' => $t->ended_on]);

        return response()->noContent();
    }

    // ---------------------------------------------------------------- Ordonnances

    public function storePrescription(Request $request)
    {
        $data = $request->validate([
            'patient' => 'required|string', 'consultation' => 'nullable|string', 'notes' => 'nullable|string|max:2000',
            'items' => 'required|array|min:1|max:15',
            'items.*.drug_id' => 'nullable|integer|exists:drugs,id',
            'items.*.label' => 'required|string|max:255', 'items.*.dosage' => 'nullable|string|max:255',
            'items.*.duration_days' => 'nullable|integer|between:1,365', 'items.*.quantity' => 'nullable|string|max:50',
            'items.*.instructions' => 'nullable|string|max:500', 'items.*.is_substitutable' => 'boolean',
        ]);
        $practitioner = $this->practitioner($request);
        $patient = Patient::where('ulid', $data['patient'])->firstOrFail();
        $consultation = isset($data['consultation']) ? Consultation::where('ulid', $data['consultation'])->where('patient_id', $patient->id)->firstOrFail() : null;

        $prescription = DB::transaction(function () use ($data, $practitioner, $patient, $consultation) {
            $r = Prescription::create([
                'patient_id' => $patient->id, 'practitioner_id' => $practitioner->id, 'consultation_id' => $consultation?->id,
                'issued_on' => Tz::now()->toDateString(), 'notes' => $data['notes'] ?? null, 'status' => 'issued',
                'verification_code' => self::verificationCode(),
            ]);
            foreach (array_values($data['items']) as $i => $item) {
                $r->prescriptionItems()->create([
                    'drug_id' => $item['drug_id'] ?? null, 'drug_label' => $item['label'], 'dosage' => $item['dosage'] ?? null,
                    'duration_days' => $item['duration_days'] ?? null, 'quantity' => $item['quantity'] ?? null,
                    'instructions' => $item['instructions'] ?? null, 'is_substitutable' => $item['is_substitutable'] ?? true, 'sort_order' => $i,
                ]);
            }

            return $r;
        });
        Audit::log('create', $prescription, $patient->id);

        return response()->json(self::prescription($prescription->load('prescriptionItems')), 201);
    }

    public function cancelPrescription(Prescription $prescription)
    {
        $prescription->update(['status' => 'cancelled']);
        Audit::log('update', $prescription, $prescription->patient_id, ['status' => 'cancelled']);

        return response()->noContent();
    }

    public function prescriptionPdf(Prescription $prescription)
    {
        abort_if($prescription->status->value === 'cancelled', 410, 'Ordonnance annulée.');
        Audit::log('print', $prescription, $prescription->patient_id);

        return MedicalPdf::prescription($prescription)->stream("ordonnance-{$prescription->verification_code}.pdf");
    }

    /** Envoie au patient, par WhatsApp, un lien vers le PDF de son ordonnance (1 crédit). */
    public function sendPrescription(Prescription $prescription, \App\Messaging\Messenger $messenger)
    {
        $prescription->loadMissing('patient');
        if ($reason = $messenger->prescriptionBlocker($prescription)) {
            throw \Illuminate\Validation\ValidationException::withMessages(['prescription' => $reason]);
        }
        if (! $messenger::automatic()) { // gratuit : le message s'ouvre, déjà écrit, dans le WhatsApp du cabinet
            $patient = $prescription->patient;
            $cabinet = app(CurrentCabinet::class)->get();
            $tpl = $messenger->template($cabinet->id, 'prescription_ready', $patient->preferred_locale === 'ar' ? 'ar' : 'fr');
            $text = $messenger::render($tpl->body, [$patient->first_name, $cabinet->name, $messenger::prescriptionLink($prescription)]);
            Audit::log('export', $prescription, $prescription->patient_id, ['whatsapp' => 'manual']);

            return ['whatsapp_url' => \App\Support\ContactList::link($patient->phone, $text)];
        }
        $log = $messenger->queuePrescription($prescription);
        if ($log->status->value === 'failed') {
            throw \Illuminate\Validation\ValidationException::withMessages(['prescription' => 'Crédits de messages épuisés. Rechargez-les pour envoyer l’ordonnance.']);
        }
        Audit::log('export', $prescription, $prescription->patient_id, ['whatsapp' => true]);

        return response()->json(['status' => $log->status->value, 'sent_to' => \App\Support\Phone::local($prescription->patient->phone)], 202);
    }

    // ---------------------------------------------------------------- Certificats et courriers

    public function documentTemplates()
    {
        $cabinetId = app(CurrentCabinet::class)->id();

        return DocumentTemplate::where(fn ($q) => $q->whereNull('cabinet_id')->orWhere('cabinet_id', $cabinetId))
            ->orderBy('type')->get(['id', 'type', 'name', 'locale', 'body']);
    }

    public function storeDocument(Request $request)
    {
        $data = $request->validate([
            'patient' => 'required|string', 'consultation' => 'nullable|string', 'template' => 'nullable|integer',
            'type' => ['required', Rule::enum(DocTemplateType::class)],
            'content' => 'required|string|max:20000',
        ]);
        $practitioner = $this->practitioner($request);
        $patient = Patient::where('ulid', $data['patient'])->firstOrFail();
        $consultation = isset($data['consultation']) ? Consultation::where('ulid', $data['consultation'])->where('patient_id', $patient->id)->firstOrFail() : null;

        $doc = GeneratedDocument::create([
            'patient_id' => $patient->id, 'practitioner_id' => $practitioner->id, 'consultation_id' => $consultation?->id,
            'document_template_id' => $data['template'] ?? null, 'type' => $data['type'], 'content' => $data['content'],
            'issued_on' => Tz::now()->toDateString(), 'verification_code' => self::verificationCode(),
        ]);
        Audit::log('create', $doc, $patient->id);

        return response()->json(['ulid' => $doc->ulid, 'type' => $doc->type->value, 'issued_on' => $doc->issued_on->toDateString()], 201);
    }

    public function documentPdf(GeneratedDocument $document)
    {
        Audit::log('print', $document, $document->patient_id);

        return MedicalPdf::document($document)->stream("document-{$document->verification_code}.pdf");
    }

    // ---------------------------------------------------------------- Médicaments

    /** Ajout d'un médicament absent de la base commune ; marqué « ajout-cabinet » pour vérification par l'équipe Tabib Pro. */
    public function storeDrug(Request $request)
    {
        $data = $request->validate(['name' => 'required|string|max:200', 'dci' => 'nullable|string|max:200', 'form' => 'nullable|string|max:100', 'dosage' => 'nullable|string|max:100']);
        $drug = Drug::firstOrCreate(['name' => $data['name']], $data + ['is_active' => true, 'source_version' => 'ajout-cabinet']);

        return response()->json($drug->only(['id', 'name', 'dci', 'dosage', 'form']), 201);
    }

    private static function verificationCode(): string
    {
        // 12 caractères sans ambiguïté (pas de 0/O, 1/I) ; unicité garantie par l'index.
        do {
            $code = strtoupper(Str::random(12));
            $code = strtr($code, ['0' => '7', 'O' => 'P', '1' => '8', 'I' => 'J', 'L' => 'K']);
        } while (Prescription::withoutGlobalScopes()->where('verification_code', $code)->exists()
            || GeneratedDocument::withoutGlobalScopes()->where('verification_code', $code)->exists());

        return $code;
    }
}

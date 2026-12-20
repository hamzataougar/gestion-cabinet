<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Consent;
use App\Models\Document;
use App\Models\Insurer;
use App\Models\Patient;
use App\Models\PatientInsurance;
use App\Support\Audit;
use App\Support\Phone;
use App\Support\Tz;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class PatientController extends Controller
{
    /** Listes du formulaire patient (accessible au secrétariat). */
    public function options()
    {
        return [
            'insurers' => Insurer::where('is_active', true)->orderBy('id')->get(['id', 'code', 'name']),
            'cities' => DB::table('cities')->orderBy('name_fr')->get(['id', 'name_fr']),
        ];
    }

    /** Liste et recherche : nom (FR/AR), téléphone, n° de dossier, CIN exacte. Les dossiers archivés sont listés à part. */
    public function index(Request $request)
    {
        $search = trim((string) $request->query('search', ''));
        $q = Patient::query()->with('patientInsurances.insurer')->withCount('appointments')
            ->withMax(['appointments as last_visit' => fn ($a) => $a->where('starts_at', '<=', now())], 'starts_at');
        if ($request->boolean('archived')) {
            $q->onlyTrashed();
        }
        if ($search !== '') {
            $digits = preg_replace('/\D/', '', $search);
            $q->where(function ($w) use ($search, $digits) {
                $like = '%'.str_replace(['%', '_'], ['\%', '\_'], $search).'%';
                $w->where(DB::raw("concat(first_name, ' ', last_name)"), 'like', $like)
                    ->orWhere(DB::raw("concat(last_name, ' ', first_name)"), 'like', $like)
                    ->orWhere('first_name_ar', 'like', $like)->orWhere('last_name_ar', 'like', $like)
                    ->orWhere('file_number', 'like', $like)
                    ->orWhere('cin_hash', Patient::hashCin($search));
                if (strlen($digits) >= 4) {
                    $w->orWhere('phone', 'like', '%'.$digits.'%');
                }
            });
        }
        $page = $q->orderBy('last_name')->orderBy('first_name')->paginate(25);

        return [
            'data' => collect($page->items())->map(fn ($p) => Presenters::patientSummary($p) + [
                'insurer' => $p->patientInsurances->sortByDesc('is_primary')->first()?->insurer?->code,
                'appointments_count' => $p->appointments_count,
                'last_visit' => $p->last_visit ? Tz::local(new \DateTime($p->last_visit, new \DateTimeZone('UTC'))) : null,
            ]),
            'meta' => ['total' => $page->total(), 'page' => $page->currentPage(), 'last_page' => $page->lastPage()],
        ];
    }

    /** Fiche patient. Le contenu médical n'est renvoyé qu'aux rôles qui ont medical.view. Chaque ouverture est journalisée. */
    public function show(Request $request, Patient $patient)
    {
        Audit::log('view', $patient, $patient->id);

        return $this->detail($request, $patient);
    }

    private function detail(Request $request, Patient $patient): array
    {
        $canMedical = $request->user()->can('medical.view');
        $patient->load(['patientInsurances.insurer', 'city']);
        $appointments = $patient->appointments()->with(['appointmentType', 'practitioner'])->orderByDesc('starts_at')->limit(30)->get();
        $optOut = Consent::where('patient_id', $patient->id)->where('type', 'whatsapp')->latest('id')->first()?->withdrawn_at;

        $payload = Presenters::patientSummary($patient) + [
            'email' => $patient->email, 'address' => $patient->address, 'city' => $patient->city?->name_fr, 'city_id' => $patient->city_id,
            'first_name_ar' => $patient->first_name_ar, 'last_name_ar' => $patient->last_name_ar, 'cin' => $patient->cin,
            'phone_secondary' => $patient->phone_secondary, 'profession' => $patient->profession, 'referring_doctor' => $patient->referring_doctor,
            'emergency_contact_name' => $patient->emergency_contact_name, 'emergency_contact_phone' => $patient->emergency_contact_phone,
            'notes' => $patient->notes, 'whatsapp_opt_in' => ! $optOut, 'archived_at' => Tz::local($patient->deleted_at),
            'preferred_locale' => $patient->preferred_locale, 'blood_group' => $canMedical ? $patient->blood_group : null,
            'insurances' => $patient->patientInsurances->sortByDesc('is_primary')->values()->map(fn ($i) => ['insurer_id' => $i->insurer_id, 'insurer' => $i->insurer->name, 'code' => $i->insurer->code,
                'membership_number' => $i->membership_number, 'relation' => $i->relation, 'insured_name' => $i->insured_name, 'valid_until' => $i->valid_until?->toDateString()]),
            'appointments' => $appointments->map(fn ($a) => Presenters::appointment($a->setRelation('patient', null))),
            'invoices' => $request->user()->can('billing.view') ? $patient->invoices()->orderByDesc('issued_on')->limit(20)->get()
                ->map(fn ($i) => ['ulid' => $i->ulid, 'number' => $i->number, 'issued_on' => $i->issued_on->toDateString(), 'total' => (float) $i->total, 'amount_paid' => (float) $i->amount_paid, 'status' => $i->status->value]) : null,
            'medical' => null,
        ];

        if ($canMedical) {
            $payload['medical'] = [
                'histories' => $patient->medicalHistories()->orderByDesc('is_active')->get()
                    ->map(fn ($h) => ['id' => $h->id, 'type' => $h->type->value, 'label' => $h->label, 'severity' => $h->severity, 'details' => $h->details, 'is_active' => $h->is_active, 'started_on' => $h->started_on?->toDateString()]),
                'treatments' => $patient->currentTreatments()->get()->map(fn ($t) => ['label' => $t->label, 'dosage' => $t->dosage, 'is_external' => $t->is_external]),
                'vitals' => $patient->vitalSigns()->orderByDesc('measured_at')->limit(10)->get()
                    ->map(fn ($v) => ['measured_at' => Tz::local($v->measured_at), 'weight_kg' => (float) $v->weight_kg, 'height_cm' => (float) $v->height_cm, 'systolic' => $v->systolic, 'diastolic' => $v->diastolic, 'heart_rate' => $v->heart_rate, 'temperature_c' => (float) $v->temperature_c]),
                'consultations' => $patient->consultations()->with('practitioner')->orderByDesc('started_at')->limit(20)->get()
                    ->map(fn ($c) => ['ulid' => $c->ulid, 'started_at' => Tz::local($c->started_at), 'reason' => $c->reason, 'diagnosis' => $c->diagnosis, 'examination' => $c->examination, 'plan' => $c->plan, 'status' => $c->status->value, 'practitioner' => $c->practitioner->fullName()]),
                'prescriptions' => $patient->prescriptions()->with('prescriptionItems')->orderByDesc('issued_on')->limit(20)->get()
                    ->map(fn ($r) => ['ulid' => $r->ulid, 'issued_on' => $r->issued_on->toDateString(), 'status' => $r->status->value, 'items' => $r->prescriptionItems->map(fn ($i) => ['label' => $i->drug_label, 'dosage' => $i->dosage, 'duration_days' => $i->duration_days])]),
                'files' => $patient->documents()->orderByDesc('document_date')->orderByDesc('id')->get()->map(fn (Document $d) => PatientFileController::present($d)),
            ];
        }

        return $payload;
    }

    private function validated(Request $request, bool $creating): array
    {
        $req = $creating ? 'required' : 'sometimes|required';
        $data = $request->validate([
            'first_name' => "$req|string|max:80", 'last_name' => "$req|string|max:80",
            'first_name_ar' => 'nullable|string|max:80', 'last_name_ar' => 'nullable|string|max:80',
            'sex' => 'nullable|in:male,female', 'birth_date' => 'nullable|date|after:1900-01-01|before_or_equal:'.Tz::now()->toDateString(),
            'cin' => ['nullable', 'string', 'regex:/^[A-Za-z]{1,2}\s?\d{3,7}$/'],
            'phone' => 'nullable|string|max:30', 'phone_secondary' => 'nullable|string|max:30', 'email' => 'nullable|email|max:190',
            'preferred_locale' => 'nullable|in:fr,ar', 'address' => 'nullable|string|max:255', 'city_id' => 'nullable|exists:cities,id',
            'profession' => 'nullable|string|max:100', 'referring_doctor' => 'nullable|string|max:150',
            'blood_group' => ['nullable', Rule::in(['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'])],
            'emergency_contact_name' => 'nullable|string|max:150', 'emergency_contact_phone' => 'nullable|string|max:30',
            'notes' => 'nullable|string|max:2000', 'whatsapp_opt_in' => 'sometimes|boolean',
            'insurance' => 'sometimes|nullable|array', 'insurance.insurer_id' => 'required_with:insurance|exists:insurers,id',
            'insurance.membership_number' => 'nullable|string|max:50', 'insurance.relation' => 'nullable|in:self,spouse,child',
            'insurance.insured_name' => 'nullable|string|max:150', 'insurance.valid_until' => 'nullable|date',
        ], ['cin.regex' => 'CIN invalide (ex. BE123456).']);

        foreach (['phone', 'phone_secondary', 'emergency_contact_phone'] as $k) { // format national ; un numéro étranger est gardé tel quel
            if (! empty($data[$k]) && Phone::isValid($data[$k])) {
                $data[$k] = Phone::local($data[$k]);
            }
        }
        if (array_key_exists('cin', $data)) {
            $data['cin'] = $data['cin'] ? Patient::normalizeCin($data['cin']) : null;
            $data['cin_hash'] = $data['cin'] ? Patient::hashCin($data['cin']) : null;
        }
        if (! $request->user()->can('medical.view')) {
            unset($data['blood_group']); // donnée médicale : le secrétariat ne la voit pas, il ne peut pas l'effacer non plus
        }

        return $data;
    }

    /** Couverture principale et accord pour les messages WhatsApp. */
    private function syncRelated(Patient $patient, array $data): void
    {
        if (array_key_exists('insurance', $data)) {
            $ins = $data['insurance'];
            if (! $ins) {
                PatientInsurance::where('patient_id', $patient->id)->delete();
            } else {
                $row = PatientInsurance::where('patient_id', $patient->id)->orderByDesc('is_primary')->first() ?? new PatientInsurance(['patient_id' => $patient->id]);
                $relation = $ins['relation'] ?? 'self';
                $row->fill(['insurer_id' => $ins['insurer_id'], 'membership_number' => $ins['membership_number'] ?? null, 'relation' => $relation,
                    'insured_name' => $relation === 'self' ? null : ($ins['insured_name'] ?? null), 'valid_until' => $ins['valid_until'] ?? null, 'is_primary' => true])->save();
            }
        }
        if (array_key_exists('whatsapp_opt_in', $data)) {
            $last = Consent::where('patient_id', $patient->id)->where('type', 'whatsapp')->latest('id')->first();
            $current = ! $last?->withdrawn_at;
            if ($current !== (bool) $data['whatsapp_opt_in']) {
                Consent::create(['patient_id' => $patient->id, 'type' => 'whatsapp', 'given_at' => now(), 'withdrawn_at' => $data['whatsapp_opt_in'] ? null : now(), 'collected_via' => 'desk']);
            }
        }
    }

    public function store(Request $request)
    {
        $data = $this->validated($request, true);
        $patient = DB::transaction(function () use ($data) {
            $patient = Patient::create(collect($data)->except(['insurance', 'whatsapp_opt_in'])->all()
                + ['file_number' => Patient::nextFileNumber(), 'source' => 'desk']);
            $patient->update(['preferred_locale' => $data['preferred_locale'] ?? 'fr']);
            $this->syncRelated($patient, $data);

            return $patient;
        });
        Audit::log('create', $patient, $patient->id);

        return response()->json(Presenters::patientSummary($patient), 201);
    }

    public function update(Request $request, Patient $patient)
    {
        $data = $this->validated($request, false);
        DB::transaction(function () use ($patient, $data) {
            $patient->fill(collect($data)->except(['insurance', 'whatsapp_opt_in'])->all());
            $patient->preferred_locale ??= 'fr';
            $changed = array_keys($patient->getDirty());
            $patient->save();
            $this->syncRelated($patient, $data);
            // Journal : les champs modifiés, jamais leurs valeurs.
            Audit::log('update', $patient, $patient->id, ['fields' => array_values(array_diff($changed, ['cin_hash']))]);
        });

        return $this->detail($request, $patient->refresh());
    }

    /** Archivage : le dossier sort des listes mais rien n'est effacé (durée légale de conservation). */
    public function destroy(Request $request, Patient $patient)
    {
        $next = $patient->appointments()->whereIn('status', ['pending', 'confirmed'])->where('starts_at', '>', now())->count();
        abort_if($next > 0, 422, 'Ce patient a un rendez-vous à venir. Annulez-le avant d’archiver le dossier.');
        $patient->delete();
        Audit::log('update', $patient, $patient->id, ['archived' => true]);

        return response()->noContent();
    }

    public function restore(Request $request, Patient $patient)
    {
        $patient->restore();
        Audit::log('update', $patient, $patient->id, ['archived' => false]);

        return $this->detail($request, $patient);
    }
}

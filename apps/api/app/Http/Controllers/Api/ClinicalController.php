<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Consultation;
use App\Models\Drug;
use App\Models\Prescription;
use App\Models\PrescriptionTemplate;
use App\Support\Tz;
use Illuminate\Http\Request;

/** Consultations, ordonnances, médicaments (réservé aux rôles médicaux). */
class ClinicalController extends Controller
{
    public function consultations(Request $request)
    {
        $page = Consultation::with(['patient', 'practitioner'])->orderByDesc('started_at')->paginate(25);

        return [
            'data' => collect($page->items())->map(fn ($c) => [
                'ulid' => $c->ulid, 'started_at' => Tz::local($c->started_at), 'reason' => $c->reason, 'diagnosis' => $c->diagnosis,
                'status' => $c->status->value, 'practitioner' => $c->practitioner->fullName(), 'patient' => Presenters::patientSummary($c->patient),
            ]),
            'meta' => ['total' => $page->total(), 'page' => $page->currentPage(), 'last_page' => $page->lastPage()],
        ];
    }

    public function prescriptions(Request $request)
    {
        $page = Prescription::with(['patient', 'practitioner', 'prescriptionItems'])->orderByDesc('issued_on')->orderByDesc('id')->paginate(25);

        return [
            'data' => collect($page->items())->map(fn ($r) => [
                'ulid' => $r->ulid, 'issued_on' => $r->issued_on->toDateString(), 'status' => $r->status->value,
                'verification_code' => $r->verification_code, 'sent_via' => $r->sent_via?->value,
                'practitioner' => $r->practitioner->fullName(), 'patient' => Presenters::patientSummary($r->patient),
                'items' => $r->prescriptionItems->map(fn ($i) => ['label' => $i->drug_label, 'dosage' => $i->dosage, 'duration_days' => $i->duration_days, 'quantity' => $i->quantity]),
            ]),
            'meta' => ['total' => $page->total(), 'page' => $page->currentPage(), 'last_page' => $page->lastPage()],
            'templates' => PrescriptionTemplate::all(['id', 'name', 'items']),
        ];
    }

    public function drugs(Request $request)
    {
        $term = trim((string) $request->query('q', ''));
        $q = Drug::where('is_active', true);
        if (mb_strlen($term) >= 2) {
            $like = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $term);
            $q->where(fn ($w) => $w->where('name', 'like', '%'.$like.'%')->orWhere('dci', 'like', '%'.$like.'%'))
                // d'abord les noms commerciaux qui commencent par le terme, puis les DCI, puis le reste
                ->orderByRaw('case when name like ? then 0 when dci like ? then 1 else 2 end', [$like.'%', $like.'%']);
        }

        return $q->orderBy('name')->orderBy('dosage')->limit(30)->get(['id', 'name', 'dci', 'dosage', 'form', 'presentation']);
    }
}

<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Act;
use App\Models\Invoice;
use App\Models\Appointment;
use App\Models\CabinetSetting;
use App\Models\Insurer;
use App\Models\Patient;
use App\Models\Payment;
use App\Models\Practitioner;
use App\Support\Audit;
use App\Support\CurrentCabinet;
use App\Support\MedicalPdf;
use App\Support\Tz;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class BillingController extends Controller
{
    public function invoices(Request $request)
    {
        $status = $request->query('status');
        $q = Invoice::with('patient')->orderByDesc('issued_on')->orderByDesc('id');
        if ($status) {
            $q->where('status', $status);
        }
        if ($patient = $request->query('patient')) {
            $q->whereHas('patient', fn ($p) => $p->where('ulid', $patient));
        }
        $page = $q->paginate(25);
        $today = Tz::now();
        $monthFrom = $today->startOfMonth()->utc();

        return [
            'data' => collect($page->items())->map(fn ($i) => [
                'ulid' => $i->ulid, 'number' => $i->number, 'issued_on' => $i->issued_on->toDateString(),
                'total' => (float) $i->total, 'amount_paid' => (float) $i->amount_paid, 'balance' => (float) $i->total - (float) $i->amount_paid,
                'status' => $i->status->value, 'patient' => Presenters::patientSummary($i->patient),
            ]),
            'meta' => ['total' => $page->total(), 'page' => $page->currentPage(), 'last_page' => $page->lastPage()],
            'summary' => [
                'collected_today' => (float) Payment::whereBetween('paid_at', [$today->startOfDay()->utc(), $today->endOfDay()->utc()])->sum('amount'),
                'collected_month' => (float) Payment::where('paid_at', '>=', $monthFrom)->sum('amount'),
                'outstanding' => (float) Invoice::whereIn('status', ['issued', 'partially_paid'])->selectRaw('coalesce(sum(total - amount_paid), 0) v')->value('v'),
                'by_method' => Payment::where('paid_at', '>=', $monthFrom)->selectRaw('method, sum(amount) total')->groupBy('method')->pluck('total', 'method'),
            ],
            'acts' => Act::where('is_active', true)->get(['id', 'code', 'name', 'price']),
        ];
    }

    public static function detail(Invoice $i): array
    {
        $i->loadMissing(['patient', 'practitioner', 'invoiceItems', 'payments', 'insurer']);

        return [
            'ulid' => $i->ulid, 'number' => $i->number, 'issued_on' => $i->issued_on->toDateString(), 'status' => $i->status->value,
            'subtotal' => (float) $i->subtotal, 'discount_amount' => (float) $i->discount_amount, 'total' => (float) $i->total,
            'amount_paid' => (float) $i->amount_paid, 'balance' => round((float) $i->total - (float) $i->amount_paid, 2), 'notes' => $i->notes,
            'insurer' => $i->insurer?->name, 'practitioner' => $i->practitioner?->fullName(),
            'patient' => Presenters::patientSummary($i->patient),
            'items' => $i->invoiceItems->sortBy('sort_order')->values()->map(fn ($l) => [
                'act_id' => $l->act_id, 'label' => $l->label, 'quantity' => (float) $l->quantity, 'unit_price' => (float) $l->unit_price,
                'discount' => (float) $l->discount, 'total' => (float) $l->total,
            ]),
            'payments' => $i->payments->sortBy('paid_at')->values()->map(fn ($p) => [
                'id' => $p->id, 'amount' => (float) $p->amount, 'method' => $p->method->value, 'paid_at' => Tz::local($p->paid_at), 'reference' => $p->reference,
            ]),
        ];
    }

    public function show(Invoice $invoice)
    {
        return self::detail($invoice);
    }

    /**
     * Création d'une facture. Les montants sont TOUJOURS recalculés ici à partir des lignes.
     * Numérotation continue par cabinet, sous verrou (pas de trou ni de doublon).
     * Option « payment » : encaissement immédiat (cas le plus courant au cabinet).
     */
    public function store(Request $request)
    {
        $data = $request->validate([
            'patient' => 'required|string', 'appointment' => 'nullable|string', 'insurer_id' => 'nullable|integer|exists:insurers,id',
            'notes' => 'nullable|string|max:2000', 'discount_amount' => 'nullable|numeric|min:0',
            'items' => 'required|array|min:1|max:30',
            'items.*.act_id' => 'nullable|integer', 'items.*.label' => 'required|string|max:255',
            'items.*.quantity' => 'nullable|numeric|min:0.01|max:999', 'items.*.unit_price' => 'required|numeric|min:0|max:1000000',
            'items.*.discount' => 'nullable|numeric|min:0',
            'payment' => 'nullable|array', 'payment.amount' => 'required_with:payment|numeric|min:0.01',
            'payment.method' => ['required_with:payment', Rule::in(['cash', 'card', 'cheque', 'transfer', 'other'])], 'payment.reference' => 'nullable|string|max:100',
        ]);
        $patient = Patient::where('ulid', $data['patient'])->firstOrFail();
        $appointment = isset($data['appointment']) ? Appointment::where('ulid', $data['appointment'])->where('patient_id', $patient->id)->firstOrFail() : null;
        $practitioner = $appointment?->practitioner ?? Practitioner::where('user_id', $request->user()->id)->first() ?? Practitioner::first();

        $lines = [];
        $subtotal = 0.0;
        foreach (array_values($data['items']) as $k => $it) {
            if (! empty($it['act_id'])) {
                Act::findOrFail($it['act_id']);
            }
            $qty = round((float) ($it['quantity'] ?? 1), 2);
            $price = round((float) $it['unit_price'], 2);
            $disc = round((float) ($it['discount'] ?? 0), 2);
            $total = max(0, round($qty * $price - $disc, 2));
            $subtotal += $total;
            $lines[] = ['act_id' => $it['act_id'] ?? null, 'label' => $it['label'], 'quantity' => $qty, 'unit_price' => $price, 'discount' => $disc, 'total' => $total, 'sort_order' => $k];
        }
        $discount = min($subtotal, round((float) ($data['discount_amount'] ?? 0), 2));
        $grand = round($subtotal - $discount, 2);
        if (isset($data['payment']) && (float) $data['payment']['amount'] > $grand + 0.001) {
            abort(422, 'Le paiement dépasse le total de la facture.');
        }

        $invoice = DB::transaction(function () use ($data, $patient, $appointment, $practitioner, $lines, $subtotal, $discount, $grand, $request) {
            $settings = CabinetSetting::whereKey(app(CurrentCabinet::class)->id())->lockForUpdate()->first();
            $n = $settings?->invoice_next_number ?? 1;
            $number = sprintf('%s-%s-%05d', $settings?->invoice_prefix ?? 'F', Tz::now()->year, $n);
            $settings?->update(['invoice_next_number' => $n + 1]);

            $invoice = Invoice::create([
                'number' => $number, 'patient_id' => $patient->id, 'practitioner_id' => $practitioner?->id, 'appointment_id' => $appointment?->id,
                'consultation_id' => $appointment ? \App\Models\Consultation::where('appointment_id', $appointment->id)->value('id') : null,
                'insurer_id' => $data['insurer_id'] ?? null, 'issued_on' => Tz::now()->toDateString(),
                'subtotal' => round($subtotal, 2), 'discount_amount' => $discount, 'total' => $grand, 'amount_paid' => 0,
                'status' => 'issued', 'notes' => $data['notes'] ?? null,
            ]);
            $invoice->invoiceItems()->createMany($lines);
            if (isset($data['payment'])) {
                $this->applyPayment($invoice, $data['payment'], $request->user()->id);
            }

            return $invoice;
        });
        Audit::log('create', $invoice, $patient->id, ['total' => $grand]);

        return response()->json(self::detail($invoice->fresh()), 201);
    }

    private function applyPayment(Invoice $invoice, array $p, int $userId): void
    {
        $amount = round((float) $p['amount'], 2);
        $balance = round((float) $invoice->total - (float) $invoice->amount_paid, 2);
        abort_if($amount > $balance + 0.001, 422, 'Le montant dépasse le reste à payer ('.number_format($balance, 2, ',', ' ').' MAD).');
        Payment::create(['invoice_id' => $invoice->id, 'amount' => $amount, 'method' => $p['method'], 'paid_at' => now(), 'reference' => $p['reference'] ?? null, 'received_by' => $userId]);
        $paid = round((float) $invoice->amount_paid + $amount, 2);
        $invoice->update(['amount_paid' => $paid, 'status' => $paid >= (float) $invoice->total - 0.001 ? 'paid' : 'partially_paid']);
    }

    public function pay(Request $request, Invoice $invoice)
    {
        abort_if(in_array($invoice->status->value, ['cancelled', 'paid', 'draft'], true), 409, 'Cette facture ne peut pas recevoir de paiement.');
        $data = $request->validate(['amount' => 'required|numeric|min:0.01', 'method' => ['required', Rule::in(['cash', 'card', 'cheque', 'transfer', 'other'])], 'reference' => 'nullable|string|max:100']);
        DB::transaction(function () use ($invoice, $data, $request) {
            $locked = Invoice::whereKey($invoice->id)->lockForUpdate()->first();
            $this->applyPayment($locked, $data, $request->user()->id);
        });
        Audit::log('update', $invoice, $invoice->patient_id, ['payment' => $data['amount']]);

        return self::detail($invoice->fresh());
    }

    /** Annulation : uniquement sans paiement (sinon il faut un avoir, hors MVP). Le numéro reste consommé. */
    public function cancel(Invoice $invoice)
    {
        abort_if((float) $invoice->amount_paid > 0, 409, 'Facture déjà réglée en partie : annulation impossible.');
        $invoice->update(['status' => 'cancelled']);
        Audit::log('update', $invoice, $invoice->patient_id, ['status' => 'cancelled']);

        return self::detail($invoice->fresh());
    }

    public function pdf(Invoice $invoice)
    {
        Audit::log('print', $invoice, $invoice->patient_id);

        return MedicalPdf::invoice($invoice)->stream("facture-{$invoice->number}.pdf");
    }

    /** Pré-remplissage depuis un rendez-vous : acte et tarif du type de RDV, couverture du patient. */
    public function draftFromAppointment(Appointment $appointment)
    {
        $appointment->load(['patient.patientInsurances', 'appointmentType']);
        $type = $appointment->appointmentType;

        return [
            'patient' => Presenters::patientSummary($appointment->patient),
            'appointment' => $appointment->ulid,
            'insurer_id' => $appointment->patient->patientInsurances->first()?->insurer_id,
            'already_invoiced' => Invoice::where('appointment_id', $appointment->id)->where('status', '!=', 'cancelled')->value('ulid'),
            'items' => [['act_id' => null, 'label' => $type?->name_fr ?? 'Consultation', 'quantity' => 1, 'unit_price' => (float) ($type?->default_price ?? $appointment->practitioner?->default_fee ?? 0), 'discount' => 0]],
            'insurers' => Insurer::orderBy('name')->get(['id', 'name', 'code']),
        ];
    }
}

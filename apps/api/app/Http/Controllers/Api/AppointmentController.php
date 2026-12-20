<?php

namespace App\Http\Controllers\Api;

use App\Enums\AppointmentStatus;
use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\AppointmentType;
use App\Models\MessageLog;
use App\Models\Patient;
use App\Models\Practitioner;
use App\Support\Audit;
use App\Support\Tz;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AppointmentController extends Controller
{
    /** Le patient ne connaît pas encore ce changement : il entre dans la liste d'appels du secrétariat. */
    private const TO_NOTIFY = ['contact_status' => 'to_notify', 'contacted_at' => null, 'contacted_by' => null, 'contact_attempts' => 0];

    /** Listes utiles au formulaire de prise de rendez-vous (accessible au secrétariat). */
    public function options()
    {
        return [
            'slot_minutes' => (int) (\App\Models\CabinetSetting::find(app(\App\Support\CurrentCabinet::class)->id())?->slot_minutes ?? 15),
            'practitioners' => Practitioner::where('is_active', true)->get()
                ->map(fn ($p) => ['ulid' => $p->ulid, 'name' => $p->fullName(), 'color' => $p->agenda_color]),
            'appointment_types' => AppointmentType::where('is_active', true)->orderBy('sort_order')->get()
                ->map(fn ($t) => ['id' => $t->id, 'name_fr' => $t->name_fr, 'name_ar' => $t->name_ar, 'duration_minutes' => $t->duration_minutes, 'color' => $t->color]),
        ];
    }

    public function index(Request $request)
    {
        $data = $request->validate(['from' => 'nullable|date', 'to' => 'nullable|date', 'practitioner' => 'nullable|string']);
        $zone = Tz::zone();
        $from = isset($data['from']) ? CarbonImmutable::parse($data['from'], $zone)->startOfDay() : Tz::now()->startOfWeek();
        $to = isset($data['to']) ? CarbonImmutable::parse($data['to'], $zone)->endOfDay() : $from->addDays(6)->endOfDay();

        $q = Appointment::with(['patient', 'appointmentType', 'practitioner'])
            ->whereBetween('starts_at', [$from->utc(), $to->utc()])->orderBy('starts_at');
        if (! empty($data['practitioner'])) {
            $q->whereHas('practitioner', fn ($p) => $p->where('ulid', $data['practitioner']));
        }

        return ['from' => $from->toDateString(), 'to' => $to->toDateString(), 'data' => $q->get()->map(fn ($a) => Presenters::appointment($a))];
    }

    /** Création avec verrou : deux réservations simultanées du même créneau ne peuvent pas réussir toutes les deux. */
    public function store(Request $request)
    {
        $data = $request->validate([
            'patient' => 'required|string', 'practitioner' => 'required|string', 'type' => 'required|integer',
            'starts_at' => 'required|date', 'is_urgent' => 'boolean', 'internal_note' => 'nullable|string|max:2000',
        ]);
        $patient = Patient::where('ulid', $data['patient'])->firstOrFail();
        $practitioner = Practitioner::where('ulid', $data['practitioner'])->firstOrFail();
        $type = AppointmentType::findOrFail($data['type']);
        $start = CarbonImmutable::parse($data['starts_at'], Tz::zone())->utc();
        $end = $start->addMinutes($type->duration_minutes);

        $appointment = DB::transaction(function () use ($practitioner, $patient, $type, $start, $end, $data, $request) {
            $this->assertFree($practitioner, $start, $end);

            return Appointment::create([
                'practitioner_id' => $practitioner->id, 'patient_id' => $patient->id, 'appointment_type_id' => $type->id,
                'starts_at' => $start, 'ends_at' => $end, 'status' => 'confirmed', 'source' => 'desk',
                'is_urgent' => $data['is_urgent'] ?? false, 'internal_note' => $data['internal_note'] ?? null,
                'booked_by' => $request->user()->id,
            ]);
        });
        Audit::log('create', $appointment, $patient->id);

        return response()->json(Presenters::appointment($appointment->load(['patient', 'appointmentType', 'practitioner'])), 201);
    }

    /** Verrouille l'agenda du praticien puis refuse tout chevauchement. À appeler dans une transaction. */
    private function assertFree(Practitioner $practitioner, CarbonImmutable $start, CarbonImmutable $end, ?int $except = null): void
    {
        Practitioner::whereKey($practitioner->id)->lockForUpdate()->first();
        $overlap = Appointment::where('practitioner_id', $practitioner->id)->when($except, fn ($q) => $q->whereKeyNot($except))
            ->whereNotIn('status', ['cancelled', 'no_show'])
            ->where('starts_at', '<', $end)->where('ends_at', '>', $start)->exists();
        if ($overlap) {
            throw ValidationException::withMessages(['starts_at' => 'Ce créneau est déjà pris.']);
        }
    }

    /** Déplacement (date, heure, praticien, motif). Le rappel WhatsApp est renvoyé avec le nouvel horaire. */
    public function update(Request $request, Appointment $appointment)
    {
        $data = $request->validate([
            'starts_at' => 'sometimes|required|date', 'practitioner' => 'sometimes|required|string', 'type' => 'sometimes|required|integer',
            'is_urgent' => 'sometimes|boolean', 'internal_note' => 'sometimes|nullable|string|max:2000',
        ]);
        abort_unless(in_array($appointment->status->value, ['pending', 'confirmed'], true), 422, 'Seul un rendez-vous à venir peut être déplacé.');
        $practitioner = isset($data['practitioner']) ? Practitioner::where('ulid', $data['practitioner'])->firstOrFail() : $appointment->practitioner;
        $type = isset($data['type']) ? AppointmentType::findOrFail($data['type']) : $appointment->appointmentType;
        $start = isset($data['starts_at']) ? CarbonImmutable::parse($data['starts_at'], Tz::zone())->utc() : CarbonImmutable::instance($appointment->starts_at);
        $sameType = $type?->id === $appointment->appointment_type_id;
        $minutes = $sameType ? (int) $appointment->starts_at->diffInMinutes($appointment->ends_at) : $type->duration_minutes;
        $end = $start->addMinutes($minutes);
        $before = Tz::local($appointment->starts_at);
        $moved = ! $start->equalTo($appointment->starts_at) || $practitioner->id !== $appointment->practitioner_id;

        DB::transaction(function () use ($appointment, $practitioner, $type, $start, $end, $data, $moved) {
            $this->assertFree($practitioner, $start, $end, $appointment->id);
            $appointment->update(['practitioner_id' => $practitioner->id, 'appointment_type_id' => $type?->id, 'starts_at' => $start, 'ends_at' => $end]
                + collect($data)->only(['is_urgent', 'internal_note'])->all()
                + ($moved ? self::TO_NOTIFY : []));
            if ($moved) { // l'ancien rappel annonçait un autre horaire : on le détache pour qu'un nouveau puisse partir
                MessageLog::where('appointment_id', $appointment->id)->where('template_key', 'appointment_reminder')->update(['appointment_id' => null]);
            }
        });
        Audit::log('update', $appointment, $appointment->patient_id, $moved ? ['starts_at' => [$before, Tz::local($appointment->starts_at)]] : ['fields' => array_keys($data)]);

        return Presenters::appointment($appointment->refresh()->load(['patient', 'appointmentType', 'practitioner']));
    }

    /** Changement de statut (salle d'attente, consultation, absence, annulation). */
    public function updateStatus(Request $request, Appointment $appointment)
    {
        $data = $request->validate(['status' => ['required', Rule::enum(AppointmentStatus::class)], 'reason' => 'nullable|string|max:255']);
        $status = $data['status'];
        $stamps = match ($status) {
            'arrived' => ['checked_in_at' => now()],
            'in_consultation' => ['started_at' => now()],
            'done' => ['completed_at' => now()],
            'cancelled' => ['cancelled_at' => now(), 'cancelled_by' => 'cabinet', 'cancellation_reason' => $data['reason'] ?? null],
            default => [],
        };
        $before = $appointment->status->value;
        $accepted = $before === 'pending' && $status === 'confirmed';
        if (($accepted || ($status === 'cancelled' && in_array($before, ['pending', 'confirmed'], true))) && $appointment->starts_at->isFuture()) {
            $stamps += self::TO_NOTIFY;
        }
        $appointment->update(['status' => $status] + $stamps);
        Audit::log('update', $appointment, $appointment->patient_id, ['status' => [$before, $status]]);

        return Presenters::appointment($appointment->load(['patient', 'appointmentType', 'practitioner']));
    }

    /** Demandes à valider (le plus souvent prises en ligne), à venir uniquement. */
    public function pending()
    {
        return Appointment::with(['patient', 'appointmentType', 'practitioner'])->where('status', 'pending')
            ->where('starts_at', '>=', now())->orderBy('starts_at')->limit(50)->get()
            ->map(fn ($a) => Presenters::appointment($a) + ['created_at' => Tz::local($a->created_at)]);
    }
}

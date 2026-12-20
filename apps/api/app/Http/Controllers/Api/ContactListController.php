<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\CabinetSetting;
use App\Support\Audit;
use App\Support\ContactList;
use App\Support\CurrentCabinet;
use App\Support\Phone;
use App\Support\Tz;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;

/** Appels et messages à faire par le secrétariat. */
class ContactListController extends Controller
{
    public function index(Request $request, ContactList $list)
    {
        $data = $request->validate(['date' => 'nullable|date_format:Y-m-d']);
        $next = ContactList::nextDay();
        $day = isset($data['date']) ? CarbonImmutable::parse($data['date'], Tz::zone())->startOfDay() : $next;
        $reminders = ContactList::ofDay($day);
        $notices = ContactList::toNotify($day);
        $auto = ContactList::autoReminded($reminders);
        $optedOut = ContactList::optedOut($reminders->concat($notices));
        $cabinet = app(CurrentCabinet::class)->get();
        $settings = CabinetSetting::find($cabinet->id);

        $row = function (Appointment $a, bool $reminder) use ($list, $cabinet, $settings, $auto, $optedOut) {
            $refuses = in_array($a->patient_id, $optedOut, true);
            $can = Phone::isMobile($a->patient?->phone) && ! $refuses;

            return Presenters::appointment($a) + [
                'contact' => ['status' => $a->contact_status, 'at' => Tz::local($a->contacted_at), 'by' => $a->contactedBy?->first_name,
                    'attempts' => $a->contact_attempts, 'auto' => in_array($a->id, $auto, true)],
                'todo' => ! $reminder || ContactList::isTodo($a, $auto), 'whatsapp_refused' => $refuses,
                'whatsapp_url' => $can ? ContactList::link($a->patient->phone, $list->message($a, $cabinet, $settings, $reminder)) : null,
            ];
        };

        return ['date' => $day->toDateString(), 'next' => $next->toDateString(),
            'reminders' => $reminders->map(fn ($a) => $row($a, true))->values(), 'notices' => $notices->map(fn ($a) => $row($a, false))->values()];
    }

    /** Résultat d'un appel ou d'un message. « notified » clôt une annonce : le rappel de la veille reste à faire. */
    public function update(Request $request, Appointment $appointment)
    {
        $outcome = $request->validate(['outcome' => 'required|in:confirmed,message_sent,no_answer,cancelled,notified,reset'])['outcome'];
        $active = in_array($appointment->status->value, ['pending', 'confirmed'], true);
        abort_if($outcome !== 'notified' && (! $active || $appointment->starts_at->isPast()), 422, 'Ce rendez-vous n’est plus à confirmer.');

        $changes = match ($outcome) {
            'confirmed' => ['status' => 'confirmed', 'contact_status' => 'confirmed'] + ($appointment->phone_verified === false ? ['phone_verified' => true] : []),
            'no_answer' => ['contact_status' => 'no_answer', 'contact_attempts' => min(99, $appointment->contact_attempts + 1)],
            'cancelled' => ['status' => 'cancelled', 'contact_status' => 'cancelled', 'cancelled_at' => now(), 'cancelled_by' => 'patient'],
            'message_sent' => ['contact_status' => 'message_sent'],
            'notified' => ['contact_status' => null],
            'reset' => ['contact_status' => null, 'contact_attempts' => 0],
        };
        $appointment->update($changes + ($outcome === 'reset' ? ['contacted_at' => null, 'contacted_by' => null] : ['contacted_at' => now(), 'contacted_by' => $request->user()->id]));
        Audit::log('update', $appointment, $appointment->patient_id, ['contact' => $outcome]);

        return ['status' => $appointment->status->value, 'contact_status' => $appointment->contact_status];
    }
}

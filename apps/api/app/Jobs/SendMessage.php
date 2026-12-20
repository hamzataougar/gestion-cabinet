<?php

namespace App\Jobs;

use App\Enums\MessageStatus;
use App\Messaging\Gateway;
use App\Messaging\Messenger;
use App\Models\Appointment;
use App\Models\Cabinet;
use App\Models\MessageLog;
use App\Models\Prescription;
use App\Support\CurrentCabinet;
use App\Support\Phone;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

class SendMessage implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public array $backoff = [60, 300];

    public function __construct(public int $logId) {}

    public function handle(Gateway $gateway, Messenger $messenger): void
    {
        $log = MessageLog::withoutGlobalScopes()->find($this->logId);
        if (! $log || $log->status !== MessageStatus::Queued) {
            return; // déjà traité : jamais de double envoi
        }
        $cabinet = Cabinet::find($log->cabinet_id);
        app(CurrentCabinet::class)->set($cabinet);

        if ($log->prescription_id) { // ordonnance envoyée au patient : {{1}} prénom, {{2}} cabinet, {{3}} lien
            $rx = Prescription::with('patient')->find($log->prescription_id);
            if (! $rx || ($reason = $messenger->prescriptionBlocker($rx))) {
                $messenger->refund($log, 'Non envoyé : '.($reason ?? 'ordonnance supprimée'));

                return;
            }
            $patient = $rx->patient;
        } else {
            $appointment = $log->appointment_id ? Appointment::with('patient')->find($log->appointment_id) : null;
            if (! $appointment || ($reason = $messenger->blocker($appointment))) {
                $messenger->refund($log, 'Non envoyé : '.($reason ?? 'rendez-vous supprimé'));

                return;
            }
            $patient = $appointment->patient;
        }

        $locale = $patient->preferred_locale === 'ar' ? 'ar' : 'fr';
        $template = $messenger->template($cabinet->id, $log->template_key, $locale);
        if (! $template) {
            $messenger->refund($log, 'Modèle introuvable');

            return;
        }
        $params = isset($rx) ? [$patient->first_name, $cabinet->name, Messenger::prescriptionLink($rx)] : $messenger->params($appointment, $cabinet, $template->locale);
        $id = $gateway->sendTemplate(Phone::intl($log->recipient), $template->provider_template_name ?? $log->template_key,
            $template->locale, $params, Messenger::render($template->body, $params));

        $log->update(['status' => 'sent', 'provider_message_id' => $id, 'sent_at' => now(), 'error' => null]);
    }

    public function failed(Throwable $e): void
    {
        if ($log = MessageLog::withoutGlobalScopes()->find($this->logId)) {
            app(Messenger::class)->refund($log, $e->getMessage());
        }
    }
}

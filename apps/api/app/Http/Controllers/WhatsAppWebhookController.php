<?php

namespace App\Http\Controllers;

use App\Enums\AppointmentStatus;
use App\Messaging\Gateway;
use App\Models\Appointment;
use App\Models\Cabinet;
use App\Models\MessageLog;
use App\Support\CurrentCabinet;
use App\Support\Phone;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Webhook WhatsApp Cloud API : statuts de livraison et réponses des patients au rappel
 * (« 1 » confirme, « 2 » annule le prochain RDV rappelé dans les dernières 48 h).
 */
class WhatsAppWebhookController extends Controller
{
    private const RANK = ['queued' => 0, 'sent' => 1, 'delivered' => 2, 'read' => 3];

    /** Vérification de l'abonnement par Meta. */
    public function verify(Request $request)
    {
        $token = config('services.whatsapp.verify_token');
        abort_unless($token && $request->query('hub_mode') === 'subscribe' && hash_equals($token, (string) $request->query('hub_verify_token')), 403);

        return response((string) $request->query('hub_challenge'), 200)->header('Content-Type', 'text/plain');
    }

    public function handle(Request $request)
    {
        $secret = config('services.whatsapp.app_secret');
        if ($secret) {
            $expected = 'sha256='.hash_hmac('sha256', $request->getContent(), $secret);
            abort_unless(hash_equals($expected, (string) $request->header('X-Hub-Signature-256')), 403);
        } else {
            abort_unless(config('services.whatsapp.driver') === 'log', 403); // jamais sans signature en production
        }

        foreach ((array) $request->input('entry', []) as $entry) {
            foreach ((array) ($entry['changes'] ?? []) as $change) {
                $value = $change['value'] ?? [];
                foreach ((array) ($value['statuses'] ?? []) as $s) {
                    $this->status($s);
                }
                foreach ((array) ($value['messages'] ?? []) as $m) {
                    $this->reply($m);
                }
            }
        }

        return response()->json(['ok' => true]); // toujours 200, sinon Meta réessaie en boucle
    }

    private function status(array $s): void
    {
        $log = MessageLog::withoutGlobalScopes()->where('provider_message_id', $s['id'] ?? '')->first();
        $new = $s['status'] ?? '';
        if (! $log) {
            return;
        }
        $at = isset($s['timestamp']) ? now()->setTimestamp((int) $s['timestamp']) : now();
        if ($new === 'failed') {
            $log->update(['status' => 'failed', 'error' => mb_substr($s['errors'][0]['title'] ?? 'Échec WhatsApp', 0, 255)]);

            return;
        }
        if (! isset(self::RANK[$new]) || self::RANK[$new] <= (self::RANK[$log->status->value] ?? 9)) {
            return; // les statuts arrivent parfois dans le désordre
        }
        $log->update(['status' => $new] + match ($new) {
            'delivered' => ['delivered_at' => $at],
            'read' => ['read_at' => $at, 'delivered_at' => $log->delivered_at ?? $at],
            default => [],
        });
    }

    private function reply(array $m): void
    {
        $phone = Phone::local((string) ($m['from'] ?? ''));
        $text = trim((string) ($m['text']['body'] ?? $m['button']['text'] ?? $m['interactive']['button_reply']['title'] ?? ''));
        $reminder = MessageLog::withoutGlobalScopes()->where('recipient', $phone)->where('direction', 'outbound')
            ->whereNotNull('appointment_id')->where('created_at', '>=', now()->subHours(48))->latest('id')->first();
        if (! $reminder || MessageLog::withoutGlobalScopes()->where('provider_message_id', $m['id'] ?? '-')->exists()) {
            return; // inconnu, ou message déjà traité (Meta peut renvoyer)
        }

        $cabinet = Cabinet::find($reminder->cabinet_id);
        app(CurrentCabinet::class)->set($cabinet);
        MessageLog::create(['patient_id' => $reminder->patient_id, 'appointment_id' => $reminder->appointment_id, 'direction' => 'inbound',
            'channel' => 'whatsapp', 'recipient' => $phone, 'provider' => $reminder->provider, 'provider_message_id' => $m['id'] ?? null,
            'status' => 'received', 'sent_at' => now()]);

        $choice = match (true) {
            (bool) preg_match('/^(1|oui|ok|نعم|١)(?=\s|$|[.!,])/iu', $text) => 'confirm',
            (bool) preg_match('/^(2|non|annuler|لا|٢)(?=\s|$|[.!,])/iu', $text) => 'cancel',
            default => null,
        };
        $appointment = Appointment::with('patient')->find($reminder->appointment_id);
        if (! $choice || ! $appointment || ! in_array($appointment->status, [AppointmentStatus::Pending, AppointmentStatus::Confirmed], true)
            || $appointment->starts_at->isPast()) {
            return; // le secrétariat voit le message dans le journal
        }

        DB::transaction(function () use ($appointment, $choice) {
            $changes = $choice === 'confirm'
                ? ['status' => 'confirmed']
                : ['status' => 'cancelled', 'cancelled_at' => now(), 'cancelled_by' => 'patient', 'cancellation_reason' => 'Réponse au rappel WhatsApp'];
            $appointment->update($changes);
            DB::table('audit_logs')->insert(['cabinet_id' => $appointment->cabinet_id, 'action' => 'update', 'subject_type' => 'Appointment',
                'subject_id' => $appointment->id, 'patient_id' => $appointment->patient_id, 'changes' => json_encode($changes + ['via' => 'whatsapp']),
                'created_at' => now()]);
        });

        $ar = $appointment->patient->preferred_locale === 'ar';
        $ack = $choice === 'confirm'
            ? ($ar ? 'شكرا، تم تأكيد موعدكم.' : 'Merci, votre rendez-vous est confirmé.')
            : ($ar ? 'تم إلغاء موعدكم. للحجز من جديد، اتصلوا بالعيادة.' : 'Votre rendez-vous est annulé. Pour en reprendre un, contactez le cabinet.');
        try {
            app(Gateway::class)->sendText(Phone::intl($phone), $ack); // gratuit : dans la fenêtre de 24 h ouverte par le patient
        } catch (Throwable $e) {
            report($e);
        }
    }
}

<?php

namespace App\Messaging;

use App\Enums\AppointmentStatus;
use App\Jobs\SendMessage;
use App\Models\Appointment;
use App\Models\Cabinet;
use App\Models\Consent;
use App\Models\CreditTransaction;
use App\Models\MessageLog;
use App\Models\MessageTemplate;
use App\Models\Prescription;
use App\Support\Phone;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;

/**
 * Prépare un message patient : modèle dans la langue du patient, débit d'un crédit sous verrou,
 * journal, puis envoi en file. Règle absolue : aucun contenu médical (ni motif ni type de RDV),
 * seulement le prénom, l'heure et le nom du cabinet.
 */
class Messenger
{
    public const COST = 1;

    /** Faux en mode gratuit (`WHATSAPP_DRIVER=manual`) : rien ne part tout seul, le secrétariat suit sa liste d'appels. */
    public static function automatic(): bool
    {
        return config('services.whatsapp.driver') !== 'manual';
    }

    /** Pourquoi un rendez-vous ne peut pas recevoir de rappel (null si possible). */
    public function blocker(Appointment $a): ?string
    {
        $patient = $a->patient;
        if (! in_array($a->status, [AppointmentStatus::Pending, AppointmentStatus::Confirmed], true)) {
            return 'statut';
        }
        if (! $patient || ! Phone::isMobile($patient->phone)) {
            return 'pas de mobile';
        }
        $withdrawn = Consent::where('patient_id', $patient->id)->where('type', 'whatsapp')->latest('id')->first()?->withdrawn_at;

        return $withdrawn ? 'opposition du patient' : null;
    }

    public function template(int $cabinetId, string $key, string $locale): ?MessageTemplate
    {
        return MessageTemplate::where('template_key', $key)->where('channel', 'whatsapp')
            ->where(fn ($q) => $q->where('cabinet_id', $cabinetId)->orWhereNull('cabinet_id'))
            ->orderByRaw('cabinet_id is null')->orderByRaw('locale = ? desc', [$locale])->orderByRaw("locale = 'fr' desc")->first();
    }

    /** Paramètres {{1}} prénom, {{2}} date et heure en toutes lettres, {{3}} cabinet. */
    public function params(Appointment $a, Cabinet $cabinet, string $locale = 'fr'): array
    {
        // Conversion par PHP (base des fuseaux à jour : le Maroc est à UTC+0 depuis le 20/09/2026), puis mise en forme
        // par ICU avec un décalage fixe : la base d'ICU livrée par le système peut être plus ancienne que celle de PHP.
        $local = $a->starts_at->toDateTimeImmutable()->setTimezone(new \DateTimeZone($cabinet->timezone ?? 'Africa/Casablanca'));
        $fmt = new \IntlDateFormatter($locale === 'ar' ? 'ar-MA@numbers=latn' : 'fr_FR', \IntlDateFormatter::FULL, \IntlDateFormatter::FULL,
            \IntlTimeZone::createTimeZone('GMT'.$local->format('P')), null, $locale === 'ar' ? 'EEEE d MMMM، HH:mm' : "EEEE d MMMM 'à' HH:mm");

        return [$a->patient->first_name, $fmt->format($local), $cabinet->name];
    }

    public static function render(string $body, array $params): string
    {
        return preg_replace_callback('/\{\{(\d+)\}\}/', fn ($m) => (string) ($params[(int) $m[1] - 1] ?? ''), $body);
    }

    /** Crée le journal (débité) et met l'envoi en file. Sans crédit, le journal est créé en échec, sans débit. */
    public function queueReminder(Appointment $a, string $templateKey): MessageLog
    {
        return $this->queue($a->cabinet_id, ['patient_id' => $a->patient_id, 'appointment_id' => $a->id,
            'recipient' => Phone::local($a->patient->phone), 'template_key' => $templateKey]);
    }

    /** Pourquoi l'ordonnance ne peut pas être envoyée au patient (null si possible). */
    public function prescriptionBlocker(Prescription $rx): ?string
    {
        if ($rx->status->value === 'cancelled') {
            return 'Ordonnance annulée.';
        }
        if (! $rx->patient || ! Phone::isMobile($rx->patient->phone)) {
            return 'Le patient n’a pas de numéro de mobile.';
        }
        $withdrawn = Consent::where('patient_id', $rx->patient_id)->where('type', 'whatsapp')->latest('id')->first()?->withdrawn_at;

        return $withdrawn ? 'Le patient s’est opposé aux messages WhatsApp.' : null;
    }

    public function queuePrescription(Prescription $rx): MessageLog
    {
        return $this->queue($rx->cabinet_id, ['patient_id' => $rx->patient_id, 'prescription_id' => $rx->id,
            'recipient' => Phone::local($rx->patient->phone), 'template_key' => 'prescription_ready']);
    }

    /** Lien signé vers le PDF, valable 7 jours, sans compte patient. */
    public static function prescriptionLink(Prescription $rx): string
    {
        return rtrim(config('app.public_url'), '/').URL::temporarySignedRoute('rx.share', now()->addDays(7), ['code' => $rx->verification_code], absolute: false);
    }

    private function queue(int $cabinetId, array $fields): MessageLog
    {
        return DB::transaction(function () use ($cabinetId, $fields) {
            $cabinet = Cabinet::whereKey($cabinetId)->lockForUpdate()->first();
            $base = ['cabinet_id' => $cabinet->id, 'direction' => 'outbound', 'channel' => 'whatsapp', 'provider' => app(Gateway::class)->name()] + $fields;

            if ($cabinet->message_credit_balance < self::COST) {
                return MessageLog::create($base + ['status' => 'failed', 'error' => 'Crédits insuffisants']);
            }

            $log = MessageLog::create($base + ['status' => 'queued', 'credits_used' => self::COST]);
            $cabinet->decrement('message_credit_balance', self::COST);
            CreditTransaction::create(['cabinet_id' => $cabinet->id, 'type' => 'usage', 'amount' => -self::COST,
                'balance_after' => $cabinet->message_credit_balance, 'message_log_id' => $log->id]);
            SendMessage::dispatch($log->id)->afterCommit();

            return $log;
        });
    }

    /** Rend le crédit d'un message qui n'est jamais parti. */
    public function refund(MessageLog $log, string $error): void
    {
        DB::transaction(function () use ($log, $error) {
            $log = MessageLog::withoutGlobalScopes()->whereKey($log->id)->lockForUpdate()->first();
            if ($log->credits_used > 0) {
                $cabinet = Cabinet::whereKey($log->cabinet_id)->lockForUpdate()->first();
                $cabinet->increment('message_credit_balance', $log->credits_used);
                CreditTransaction::create(['cabinet_id' => $cabinet->id, 'type' => 'refund', 'amount' => $log->credits_used,
                    'balance_after' => $cabinet->message_credit_balance, 'message_log_id' => $log->id]);
            }
            $log->update(['status' => 'failed', 'error' => mb_substr($error, 0, 255), 'credits_used' => 0]);
        });
    }
}

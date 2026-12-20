<?php

namespace App\Support;

use App\Messaging\Messenger;
use App\Models\Appointment;
use App\Models\Cabinet;
use App\Models\CabinetSetting;
use App\Models\Consent;
use App\Models\MessageLog;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * Liste prête chaque jour pour le secrétariat : les patients du prochain jour ouvré à rappeler, et ceux à prévenir
 * d'un changement. Sans frais : appel, ou message déjà écrit ouvert dans le WhatsApp du cabinet (lien wa.me).
 * Comme les messages automatiques, ces textes ne contiennent aucune information médicale.
 */
class ContactList
{
    private const REMINDER = [
        'fr' => 'Bonjour {prenom}, nous vous rappelons votre rendez-vous {date} — {cabinet}. Merci de répondre OUI pour confirmer, ou de nous prévenir si vous ne pouvez pas venir.',
        'ar' => 'مرحبا {prenom}، نذكركم بموعدكم يوم {date} — {cabinet}. المرجو الرد بـ « نعم » للتأكيد أو إخبارنا إذا تعذر عليكم الحضور.',
    ];

    private const BOOKED = [
        'fr' => 'Bonjour {prenom}, votre rendez-vous est fixé {date} — {cabinet}. À bientôt.',
        'ar' => 'مرحبا {prenom}، موعدكم محدد يوم {date} — {cabinet}. إلى اللقاء.',
    ];

    private const CANCELLED = [
        'fr' => 'Bonjour {prenom}, votre rendez-vous prévu {date} est annulé. Contactez-nous pour choisir un autre horaire. {cabinet}',
        'ar' => 'مرحبا {prenom}، أُلغي موعدكم المقرر يوم {date}. تواصلوا معنا لاختيار وقت آخر. {cabinet}',
    ];

    public function __construct(private Messenger $messenger) {}

    /** Prochain jour qui a des rendez-vous (le vendredi ou le samedi, c'est souvent lundi) ; demain s'il n'y en a pas. */
    public static function nextDay(): CarbonImmutable
    {
        $tomorrow = Tz::now()->addDay()->startOfDay();
        $first = Appointment::whereIn('status', ['pending', 'confirmed'])
            ->whereBetween('starts_at', [$tomorrow->utc(), $tomorrow->addDays(14)->utc()])->orderBy('starts_at')->value('starts_at');

        return $first ? CarbonImmutable::parse($first)->setTimezone(Tz::zone())->startOfDay() : $tomorrow;
    }

    /** Rendez-vous du jour à rappeler, y compris ceux annulés pendant l'appel. */
    public static function ofDay(CarbonImmutable $day): Collection
    {
        return Appointment::with(['patient', 'appointmentType', 'practitioner', 'contactedBy'])
            ->whereBetween('starts_at', [$day->startOfDay()->utc(), $day->endOfDay()->utc()])
            ->where(fn ($q) => $q->whereIn('status', ['pending', 'confirmed'])->orWhere(fn ($c) => $c->where('status', 'cancelled')->where('contact_status', 'cancelled')))
            ->orderBy('starts_at')->get();
    }

    /** Demande acceptée, rendez-vous déplacé ou annulé par le cabinet : le patient ne le sait pas encore. */
    public static function toNotify(CarbonImmutable $day): Collection
    {
        return Appointment::with(['patient', 'appointmentType', 'practitioner', 'contactedBy'])
            ->where('contact_status', 'to_notify')->where('starts_at', '>', now())->whereIn('status', ['pending', 'confirmed', 'cancelled'])
            ->orderBy('starts_at')->limit(100)->get()
            // Les rendez-vous maintenus de ce jour figurent déjà dans la liste principale, avec le bon horaire.
            ->reject(fn ($a) => $a->status->value !== 'cancelled' && CarbonImmutable::instance($a->starts_at)->setTimezone(Tz::zone())->toDateString() === $day->toDateString())->values();
    }

    /** Rendez-vous déjà rappelés par l'envoi automatique, quand il est activé. */
    public static function autoReminded(Collection $appointments): array
    {
        return Messenger::automatic()
            ? MessageLog::whereIn('appointment_id', $appointments->pluck('id'))->where('template_key', 'appointment_reminder')
                ->whereIn('status', ['sent', 'delivered', 'read'])->pluck('appointment_id')->all()
            : [];
    }

    public static function isTodo(Appointment $a, array $auto): bool
    {
        return in_array($a->contact_status, ['to_notify', 'no_answer'], true) || ($a->contact_status === null && ! in_array($a->id, $auto, true));
    }

    public static function todoCount(): int
    {
        $day = self::nextDay();
        $list = self::ofDay($day);
        $auto = self::autoReminded($list);

        return $list->filter(fn ($a) => self::isTodo($a, $auto))->count() + self::toNotify($day)->count();
    }

    /** Patients du lot qui refusent WhatsApp : appel uniquement. */
    public static function optedOut(Collection $appointments): array
    {
        return Consent::whereIn('patient_id', $appointments->pluck('patient_id')->unique())->where('type', 'whatsapp')->orderBy('id')
            ->get()->keyBy('patient_id')->filter(fn ($c) => $c->withdrawn_at)->keys()->all();
    }

    /** Texte adapté à la situation et à la langue du patient. Le rappel est modifiable par le cabinet, sans approbation de Meta. */
    public function message(Appointment $a, Cabinet $cabinet, ?CabinetSetting $settings, bool $reminder): string
    {
        $locale = $a->patient->preferred_locale === 'ar' ? 'ar' : 'fr';
        $template = match (true) {
            $a->status->value === 'cancelled' => self::CANCELLED[$locale],
            $reminder => ($settings?->settings['reminder_message'][$locale] ?? null) ?: self::REMINDER[$locale],
            default => self::BOOKED[$locale],
        };
        [$firstName, $date] = $this->messenger->params($a, $cabinet, $locale);

        return strtr($template, ['{prenom}' => $firstName, '{date}' => ($locale === 'fr' ? 'le ' : '').$date, '{cabinet}' => $cabinet->name, '{adresse}' => (string) $cabinet->address]);
    }

    public static function defaults(): array
    {
        return self::REMINDER;
    }

    public static function link(string $phone, string $text): string
    {
        return 'https://wa.me/'.Phone::intl($phone).'?text='.rawurlencode($text);
    }
}

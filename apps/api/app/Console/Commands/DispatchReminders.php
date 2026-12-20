<?php

namespace App\Console\Commands;

use App\Messaging\Messenger;
use App\Models\Appointment;
use App\Models\Cabinet;
use App\Models\MessageLog;
use App\Models\ReminderRule;
use App\Support\CurrentCabinet;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

/**
 * Planifié toutes les 5 minutes. Pour chaque règle active, envoie le rappel des rendez-vous
 * qui entrent dans la fenêtre (ex. 24 h avant). Idempotent : un seul message par RDV et par modèle.
 */
#[Signature('reminders:dispatch {--dry-run : Affiche sans envoyer}')]
#[Description('Met en file les rappels WhatsApp des rendez-vous à venir')]
class DispatchReminders extends Command
{
    /** Un RDV pris dans la fenêtre du rappel et qui commence dans moins de 3 h n'a pas besoin de rappel. */
    private const SKIP_IF_BOOKED_LATE_AND_WITHIN_MINUTES = 180;

    public function handle(Messenger $messenger, CurrentCabinet $current): int
    {
        if (! Messenger::automatic()) {
            $this->info('Mode gratuit : rappels faits par le secrétariat depuis la liste d’appels.');

            return self::SUCCESS;
        }
        $total = 0;
        $cabinets = Cabinet::whereIn('status', ['trial', 'active'])
            ->whereIn('id', ReminderRule::withoutGlobalScopes()->where('is_active', true)->select('cabinet_id'))->get();

        foreach ($cabinets as $cabinet) {
            $current->set($cabinet);
            foreach (ReminderRule::where('is_active', true)->where('channel', 'whatsapp')->get() as $rule) {
                $now = now();
                $candidates = Appointment::with('patient')->whereIn('status', ['pending', 'confirmed'])
                    ->where('starts_at', '>', $now->copy()->addMinutes(30))
                    ->where('starts_at', '<=', $now->copy()->addMinutes($rule->minutes_before))
                    ->whereNotIn('id', MessageLog::whereNotNull('appointment_id')->where('template_key', $rule->template_key)->select('appointment_id'))
                    ->get();

                foreach ($candidates as $a) {
                    $bookedLate = $a->created_at->gt($a->starts_at->copy()->subMinutes($rule->minutes_before));
                    if ($bookedLate && $a->starts_at->lt($now->copy()->addMinutes(self::SKIP_IF_BOOKED_LATE_AND_WITHIN_MINUTES))) {
                        continue;
                    }
                    if ($messenger->blocker($a)) {
                        continue;
                    }
                    if ($this->option('dry-run')) {
                        $this->line("{$cabinet->slug} · RDV {$a->id} · {$a->starts_at}");
                    } else {
                        $messenger->queueReminder($a, $rule->template_key);
                    }
                    $total++;
                }
            }
        }
        $current->set(null);
        $this->info("$total rappel(s) ".($this->option('dry-run') ? 'à envoyer' : 'en file').'.');

        return self::SUCCESS;
    }
}

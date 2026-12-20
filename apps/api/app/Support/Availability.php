<?php

namespace App\Support;

use App\Models\Appointment;
use App\Models\AppointmentType;
use App\Models\CabinetSetting;
use App\Models\OnlineBookingSetting;
use App\Models\Practitioner;
use App\Models\Schedule;
use App\Models\ScheduleException;
use Carbon\CarbonImmutable;

/**
 * Calcul des créneaux libres d'un praticien pour un type de rendez-vous.
 * Source de vérité unique : utilisée pour l'affichage ET revérifiée à la réservation.
 */
class Availability
{
    /** @return array<string, list<string>> date (Y-m-d) => heures "HH:MM" (heure du cabinet) */
    public static function slots(Practitioner $practitioner, AppointmentType $type, CarbonImmutable $from, int $days, ?OnlineBookingSetting $rules = null): array
    {
        $zone = Tz::zone();
        $now = CarbonImmutable::now($zone);
        $minStart = $now->addHours($rules?->min_notice_hours ?? 2);
        $lastDay = $now->startOfDay()->addDays($rules?->max_days_ahead ?? 30);
        $from = $from->setTimezone($zone)->startOfDay()->max($now->startOfDay());
        $to = $from->addDays($days - 1)->endOfDay()->min($lastDay->endOfDay());
        if ($to->lt($from)) {
            return [];
        }
        $duration = max(5, (int) $type->duration_minutes);
        // Pas de la grille : celui du cabinet (15 min par défaut), pour des heures « rondes ».
        $step = max(5, (int) (CabinetSetting::find(app(CurrentCabinet::class)->id())?->slot_minutes ?? 15));

        $schedules = Schedule::where('practitioner_id', $practitioner->id)->get();
        $busy = Appointment::where('practitioner_id', $practitioner->id)
            ->whereNotIn('status', ['cancelled', 'no_show'])
            ->where('starts_at', '<', $to->utc())->where('ends_at', '>', $from->utc())
            ->get(['starts_at', 'ends_at'])
            ->map(fn ($a) => [$a->starts_at->getTimestamp(), $a->ends_at->getTimestamp()]);
        $closed = ScheduleException::where(fn ($q) => $q->whereNull('practitioner_id')->orWhere('practitioner_id', $practitioner->id))
            ->where('type', '!=', 'extra_opening')
            ->where('starts_at', '<', $to->utc())->where('ends_at', '>', $from->utc())
            ->get(['starts_at', 'ends_at'])
            ->map(fn ($e) => [$e->starts_at->getTimestamp(), $e->ends_at->getTimestamp()]);
        $overlaps = fn (int $s, int $e, $ranges) => $ranges->contains(fn ($r) => $s < $r[1] && $e > $r[0]);

        $out = [];
        for ($day = $from; $day->lte($to); $day = $day->addDay()) {
            $date = $day->toDateString();
            $ranges = $schedules->filter(fn ($s) => (int) $s->weekday === $day->dayOfWeekIso
                && (! $s->valid_from || $s->valid_from->toDateString() <= $date)
                && (! $s->valid_until || $s->valid_until->toDateString() >= $date));
            $slots = [];
            foreach ($ranges->sortBy('start_time') as $r) {
                $start = CarbonImmutable::parse("$date {$r->start_time}", $zone);
                $end = CarbonImmutable::parse("$date {$r->end_time}", $zone);
                for ($t = $start; $t->addMinutes($duration)->lte($end); $t = $t->addMinutes($step)) {
                    $s = $t->getTimestamp();
                    $e = $t->addMinutes($duration)->getTimestamp();
                    if ($t->lt($minStart) || $overlaps($s, $e, $busy) || $overlaps($s, $e, $closed)) {
                        continue;
                    }
                    $slots[] = $t->format('H:i');
                }
            }
            if ($slots) {
                $out[$date] = $slots;
            }
        }

        return $out;
    }
}

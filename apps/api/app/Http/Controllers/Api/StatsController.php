<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\Patient;
use App\Models\Payment;
use App\Support\CurrentCabinet;
use App\Support\Tz;
use Illuminate\Support\Facades\DB;

/** Statistiques du cabinet sur 12 semaines. */
class StatsController extends Controller
{
    public function index()
    {
        $tz = Tz::zone();
        $from = Tz::now()->startOfWeek()->subWeeks(11);
        $cabinetId = app(CurrentCabinet::class)->id();
        $offset = Tz::now()->format('P');

        $weekly = DB::table('appointments')->where('cabinet_id', $cabinetId)->whereNull('deleted_at')
            ->where('starts_at', '>=', $from->utc())->where('starts_at', '<', Tz::now()->endOfDay()->utc())
            ->selectRaw("yearweek(convert_tz(starts_at, '+00:00', ?), 3) wk, min(date(convert_tz(starts_at, '+00:00', ?))) d,
                count(*) total, sum(status = 'done') done, sum(status = 'no_show') no_show, sum(status = 'cancelled') cancelled, sum(source = 'online') online", [$offset, $offset])
            ->groupBy('wk')->orderBy('wk')->get();

        $revenue = DB::table('payments')->where('cabinet_id', $cabinetId)->where('paid_at', '>=', $from->utc())
            ->selectRaw("yearweek(convert_tz(paid_at, '+00:00', ?), 3) wk, sum(amount) total", [$offset])->groupBy('wk')->pluck('total', 'wk');

        $last30 = Appointment::where('starts_at', '>=', Tz::now()->subDays(30)->utc())->where('starts_at', '<', now());
        $total30 = (clone $last30)->count();

        return [
            'weeks' => $weekly->map(fn ($w) => [
                'week_start' => $w->d, 'appointments' => (int) $w->total, 'done' => (int) $w->done, 'no_show' => (int) $w->no_show,
                'cancelled' => (int) $w->cancelled, 'online' => (int) $w->online, 'revenue' => (float) ($revenue[$w->wk] ?? 0),
            ]),
            'last_30_days' => [
                'appointments' => $total30,
                'no_show_rate' => $total30 ? round((clone $last30)->where('status', 'no_show')->count() / $total30 * 100, 1) : 0,
                'online_rate' => $total30 ? round((clone $last30)->where('source', 'online')->count() / $total30 * 100, 1) : 0,
                'revenue' => (float) Payment::where('paid_at', '>=', Tz::now()->subDays(30)->utc())->sum('amount'),
                'new_patients' => Patient::where('created_at', '>=', now()->subDays(30))->count(),
            ],
            'top_types' => Appointment::where('starts_at', '>=', Tz::now()->subDays(90)->utc())
                ->join('appointment_types', 'appointment_types.id', '=', 'appointments.appointment_type_id')
                ->selectRaw('appointment_types.name_fr name, appointment_types.color color, count(*) n')
                ->groupBy('appointment_types.name_fr', 'appointment_types.color')->orderByDesc('n')->limit(6)->get(),
        ];
    }
}

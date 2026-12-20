<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\MedicalHistory;
use App\Models\Payment;
use App\Models\Site;
use App\Models\SiteAnalyticsDaily;
use App\Support\CurrentCabinet;
use App\Support\Tz;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    /** Écran « Aujourd'hui ». */
    public function today(Request $request)
    {
        $now = Tz::now();
        $from = $now->startOfDay()->utc();
        $to = $now->endOfDay()->utc();

        $appointments = Appointment::with(['patient', 'appointmentType', 'practitioner'])
            ->whereBetween('starts_at', [$from, $to])->where('status', '!=', 'cancelled')->orderBy('starts_at')->get();

        $waiting = $appointments->where('status.value', 'arrived')->sortBy('checked_in_at')->values();
        $next = $waiting->first() ?? $appointments->first(fn ($a) => in_array($a->status->value, ['confirmed', 'pending']) && $a->starts_at->gte(now()));

        $nextPayload = null;
        if ($next) {
            $nextPayload = Presenters::appointment($next);
            $canMedical = $request->user()->can('medical.view');
            $nextPayload['allergies'] = $canMedical
                ? MedicalHistory::where('patient_id', $next->patient_id)->where('type', 'allergy')->where('is_active', true)->pluck('label')
                : [];
            $nextPayload['insurer'] = $next->patient->patientInsurances()->with('insurer')->first()?->insurer?->code;
        }

        $collected = $request->user()->can('billing.view')
            ? (float) Payment::whereBetween('paid_at', [$from, $to])->sum('amount') : null;
        $paidCount = $request->user()->can('billing.view')
            ? Payment::whereBetween('paid_at', [$from, $to])->count() : null;

        $site = Site::first();
        $week = $site ? SiteAnalyticsDaily::where('site_id', $site->id)
            ->where('date', '>=', $now->subDays(6)->toDateString())
            ->selectRaw('sum(visitors) visitors, sum(booking_completed) bookings, sum(whatsapp_clicks) whatsapp, sum(phone_clicks) phone')
            ->first() : null;

        $reminders = $appointments->filter(fn ($a) => $a->status->value !== 'pending')->count();

        return [
            'date' => $now->toDateString(),
            'kpis' => [
                'appointments' => $appointments->count(),
                'online' => $appointments->where('source.value', 'online')->count(),
                'waiting' => $waiting->count(),
                'average_wait_minutes' => $waiting->count() ? (int) round($waiting->avg(fn ($a) => $a->checked_in_at->diffInMinutes(now()))) : 0,
                'confirmed' => $reminders,
                'collected' => $collected,
                'paid_count' => $paidCount,
            ],
            'appointments' => $appointments->map(fn ($a) => Presenters::appointment($a))->values(),
            'waiting_room' => $waiting->map(fn ($a) => Presenters::appointment($a))->values(),
            'next' => $nextPayload,
            'site_week' => $week ? [
                'visitors' => (int) $week->visitors, 'bookings' => (int) $week->bookings,
                'whatsapp' => (int) $week->whatsapp, 'phone' => (int) $week->phone,
            ] : null,
            'credits' => app(CurrentCabinet::class)->get()->message_credit_balance,
        ];
    }

    /** Compteurs pour les pastilles du menu (interrogé chaque minute). */
    public function notifications(Request $request)
    {
        $u = $request->user();

        return [
            'pending_appointments' => $u->can('appointments.view') ? Appointment::where('status', 'pending')->where('starts_at', '>=', now())->count() : 0,
            'calls_todo' => $u->can('appointments.view') ? \App\Support\ContactList::todoCount() : 0,
            'new_messages' => $u->can('messages.view') ? \App\Models\ContactMessage::where('status', 'new')->count() : 0,
            'credits' => (int) \App\Models\Cabinet::whereKey(app(\App\Support\CurrentCabinet::class)->id())->value('message_credit_balance'),
            // Échéance du forfait annuel : seulement pour qui gère le cabinet.
            'contract_ends_on' => $u->can('settings.manage')
                ? \Illuminate\Support\Facades\DB::table('service_contracts')->where('cabinet_id', app(\App\Support\CurrentCabinet::class)->id())->max('ends_on')
                : null,
        ];
    }
}

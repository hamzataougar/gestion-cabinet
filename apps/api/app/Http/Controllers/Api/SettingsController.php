<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Act;
use App\Models\AppointmentType;
use App\Models\CabinetSetting;
use App\Models\OnlineBookingSetting;
use App\Models\Practitioner;
use App\Models\Schedule;
use App\Models\Service;
use App\Models\User;
use App\Models\ReminderRule;
use App\Models\ScheduleException;
use App\Support\Audit;
use App\Support\CurrentCabinet;
use App\Support\Phone;
use App\Support\Tz;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class SettingsController extends Controller
{
    public function show()
    {
        $cabinet = app(CurrentCabinet::class)->get()->load('city');
        $settings = CabinetSetting::find($cabinet->id);
        $members = User::join('cabinet_user', 'cabinet_user.user_id', '=', 'users.id')
            ->where('cabinet_user.cabinet_id', $cabinet->id)
            ->get(['users.id', 'users.ulid', 'users.first_name', 'users.last_name', 'users.email', 'users.last_login_at', 'users.two_factor_confirmed_at', 'cabinet_user.job_title', 'cabinet_user.is_owner', 'cabinet_user.status']);

        return [
            'cabinet' => $cabinet->only(['ulid', 'name', 'legal_name', 'ice', 'address', 'postal_code', 'city_id', 'phone', 'whatsapp_phone', 'email', 'latitude', 'longitude', 'timezone', 'default_locale', 'status']) + ['city' => $cabinet->city?->name_fr, 'logo' => BrandingController::dataUri($cabinet->logo_path)],
            'settings' => $settings ? $settings->only(['slot_minutes', 'invoice_prefix', 'invoice_next_number', 'prescription_layout']) + ['payment_methods' => $settings->settings['payment_methods'] ?? ['cash', 'card', 'cheque'], 'cndp_number' => $settings->settings['cndp_number'] ?? null,
                'reminder_message' => $settings->settings['reminder_message'] ?? ['fr' => null, 'ar' => null], 'reminder_default' => \App\Support\ContactList::defaults(),
                'require_two_factor' => (bool) ($settings->settings['require_two_factor'] ?? false), 'two_factor_imposed' => (bool) config('app.require_two_factor')] : null,
            'acts' => Act::orderByDesc('is_active')->orderBy('name')->get(['id', 'code', 'nomenclature_code', 'name', 'price', 'is_active']),
            'cities' => DB::table('cities')->orderBy('name_fr')->get(['id', 'name_fr']),
            'specialties' => DB::table('specialties')->orderBy('name_fr')->get(['id', 'name_fr']),
            'reminders' => ReminderRule::all(['id', 'channel', 'minutes_before', 'template_key', 'is_active']),
            'invitations' => DB::table('invitations')->where('cabinet_id', $cabinet->id)->whereNull('accepted_at')->where('expires_at', '>', now())
                ->orderByDesc('created_at')->get(['id', 'email', 'role', 'expires_at']),
            'team' => $members->map(fn ($m) => [
                'ulid' => $m->ulid, 'name' => $m->first_name.' '.$m->last_name, 'email' => $m->email, 'job_title' => $m->job_title,
                'is_owner' => (bool) $m->is_owner, 'status' => $m->status, 'two_factor' => (bool) $m->two_factor_confirmed_at,
                'roles' => $m->getRoleNames(), 'last_login_at' => $m->last_login_at,
            ]),
            'practitioners' => Practitioner::with(['specialty', 'schedules'])->get()->map(fn ($p) => [
                'ulid' => $p->ulid, 'name' => $p->fullName(), 'specialty' => $p->specialty?->name_fr, 'inpe' => $p->inpe, 'color' => $p->agenda_color,
                'title' => $p->title, 'first_name' => $p->first_name, 'last_name' => $p->last_name, 'specialty_id' => $p->specialty_id,
                'order_number' => $p->order_number, 'default_fee' => $p->default_fee, 'is_active' => (bool) $p->is_active,
                'signature' => BrandingController::dataUri($p->signature_path), 'stamp' => BrandingController::dataUri($p->stamp_path),
                'absences' => ScheduleException::where('practitioner_id', $p->id)->where('ends_at', '>=', now())->orderBy('starts_at')->get()
                    ->map(fn ($x) => ['id' => $x->id, 'type' => $x->type->value, 'reason' => $x->reason, 'starts_at' => Tz::local($x->starts_at), 'ends_at' => Tz::local($x->ends_at)]),
                'schedules' => $p->schedules->sortBy(['weekday', 'start_time'])->values()->map(fn ($s) => ['weekday' => $s->weekday, 'start' => substr($s->start_time, 0, 5), 'end' => substr($s->end_time, 0, 5)]),
                'online_booking' => OnlineBookingSetting::where('practitioner_id', $p->id)->first()?->only(['is_enabled', 'requires_confirmation', 'min_notice_hours', 'max_days_ahead', 'allow_new_patients', 'message_fr', 'message_ar']),
            ]),
            'appointment_types' => AppointmentType::orderBy('sort_order')->get(['id', 'name_fr', 'name_ar', 'duration_minutes', 'color', 'default_price', 'is_bookable_online', 'new_patients_only', 'is_active']),
            'services' => Service::orderBy('sort_order')->get(['id', 'name_fr', 'description_fr', 'is_public']),
            'license' => DB::table('licenses')->join('plans', 'plans.id', '=', 'licenses.plan_id')->where('cabinet_id', $cabinet->id)->first(['plans.name', 'licenses.purchased_on', 'licenses.max_practitioners']),
            'service_contract' => DB::table('service_contracts')->join('plans', 'plans.id', '=', 'service_contracts.plan_id')->where('cabinet_id', $cabinet->id)->orderByDesc('ends_on')->first(['plans.name', 'service_contracts.starts_on', 'service_contracts.ends_on', 'service_contracts.status']),
        ];
    }

    private function done()
    {
        \App\Support\SiteCache::flush(); // le site public reflète tout de suite le changement

        return $this->show();
    }

    public function updateCabinet(Request $request)
    {
        $phone = fn ($a, $v, $fail) => $v && ! Phone::isValid($v) ? $fail('Numéro marocain invalide.') : null;
        $data = $request->validate([
            'name' => 'required|string|max:150', 'legal_name' => 'nullable|string|max:150', 'ice' => ['nullable', 'regex:/^\d{15}$/'],
            'address' => 'nullable|string|max:255', 'postal_code' => 'nullable|string|max:10', 'city_id' => 'nullable|exists:cities,id',
            'phone' => ['nullable', 'string', 'max:30', $phone], 'whatsapp_phone' => ['nullable', 'string', 'max:30', $phone], 'email' => 'nullable|email|max:190',
            'latitude' => 'nullable|numeric|between:20,36', 'longitude' => 'nullable|numeric|between:-18,0', 'default_locale' => 'required|in:fr,ar',
            'slot_minutes' => 'required|in:5,10,15,20,30', 'invoice_prefix' => ['required', 'regex:/^[A-Z0-9]{1,10}$/'],
            'payment_methods' => 'required|array|min:1', 'payment_methods.*' => 'in:cash,card,cheque,transfer', 'cndp_number' => 'nullable|string|max:60',
        ], ['ice.regex' => 'L’ICE comporte 15 chiffres.', 'invoice_prefix.regex' => 'Lettres majuscules et chiffres uniquement.']);
        foreach (['phone', 'whatsapp_phone'] as $k) {
            $data[$k] = $data[$k] ? Phone::local($data[$k]) : null;
        }
        $cabinet = app(CurrentCabinet::class)->get();
        $cabinet->update(collect($data)->except(['slot_minutes', 'invoice_prefix', 'payment_methods', 'cndp_number'])->all());
        $settings = CabinetSetting::firstOrNew(['cabinet_id' => $cabinet->id]);
        $settings->fill(['slot_minutes' => $data['slot_minutes'], 'invoice_prefix' => $data['invoice_prefix'],
            'settings' => ['payment_methods' => array_values($data['payment_methods']), 'cndp_number' => $data['cndp_number'] ?? null] + ($settings->settings ?? [])])->save();
        Audit::log('update', $cabinet, null, ['fields' => array_keys($data)]);

        return $this->done();
    }

    public function updatePractitioner(Request $request, Practitioner $practitioner)
    {
        $data = $request->validate([
            'title' => 'required|in:Dr,Pr', 'first_name' => 'required|string|max:80', 'last_name' => 'required|string|max:80',
            'specialty_id' => 'nullable|exists:specialties,id', 'inpe' => 'nullable|string|max:20', 'order_number' => 'nullable|string|max:30',
            'agenda_color' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'], 'default_fee' => 'nullable|numeric|min:0|max:100000',
            'online' => 'required|array',
            'online.is_enabled' => 'required|boolean', 'online.requires_confirmation' => 'required|boolean', 'online.allow_new_patients' => 'required|boolean',
            'online.min_notice_hours' => 'required|integer|min:0|max:168', 'online.max_days_ahead' => 'required|integer|min:1|max:180',
            'online.message_fr' => 'nullable|string|max:500', 'online.message_ar' => 'nullable|string|max:500',
        ]);
        $practitioner->update(collect($data)->except('online')->all());
        OnlineBookingSetting::updateOrCreate(['practitioner_id' => $practitioner->id], $data['online']);
        Audit::log('update', $practitioner, null, ['online' => $data['online']['is_enabled']]);

        return $this->done();
    }

    /** Remplace la semaine type : plages sans chevauchement, fin après début. */
    public function updateSchedules(Request $request, Practitioner $practitioner)
    {
        $data = $request->validate([
            'schedules' => 'present|array|max:30', 'schedules.*.weekday' => 'required|integer|between:1,7',
            'schedules.*.start' => 'required|date_format:H:i', 'schedules.*.end' => 'required|date_format:H:i',
        ]);
        $rows = collect($data['schedules'])->sortBy(['weekday', 'start'])->values();
        foreach ($rows as $i => $r) {
            if ($r['end'] <= $r['start']) {
                throw ValidationException::withMessages(["schedules.$i.end" => 'La fin doit être après le début.']);
            }
            $prev = $rows[$i - 1] ?? null;
            if ($prev && $prev['weekday'] === $r['weekday'] && $r['start'] < $prev['end']) {
                throw ValidationException::withMessages(["schedules.$i.start" => 'Deux plages se chevauchent le même jour.']);
            }
        }
        DB::transaction(function () use ($practitioner, $rows) {
            Schedule::where('practitioner_id', $practitioner->id)->delete();
            foreach ($rows as $r) {
                Schedule::create(['practitioner_id' => $practitioner->id, 'weekday' => $r['weekday'], 'start_time' => $r['start'], 'end_time' => $r['end']]);
            }
        });
        Audit::log('update', $practitioner, null, ['schedules' => $rows->count()]);

        return $this->done();
    }

    public function storeAbsence(Request $request, Practitioner $practitioner)
    {
        $data = $request->validate(['type' => 'required|in:holiday,absence,training', 'reason' => 'nullable|string|max:150',
            'from' => 'required|date_format:Y-m-d', 'to' => 'required|date_format:Y-m-d|after_or_equal:from']);
        $tz = Tz::zone();
        ScheduleException::create(['practitioner_id' => $practitioner->id, 'type' => $data['type'], 'reason' => $data['reason'] ?? null,
            'starts_at' => CarbonImmutable::parse($data['from'], $tz)->startOfDay()->utc(), 'ends_at' => CarbonImmutable::parse($data['to'], $tz)->endOfDay()->utc()]);
        $conflicts = \App\Models\Appointment::where('practitioner_id', $practitioner->id)->whereIn('status', ['pending', 'confirmed'])
            ->whereBetween('starts_at', [CarbonImmutable::parse($data['from'], $tz)->startOfDay()->utc(), CarbonImmutable::parse($data['to'], $tz)->endOfDay()->utc()])->count();

        return $this->done() + ['conflicts' => $conflicts];
    }

    public function destroyAbsence(ScheduleException $scheduleException)
    {
        $scheduleException->delete();

        return $this->done();
    }

    public function storeType(Request $request)
    {
        $type = AppointmentType::create($this->typeData($request) + ['sort_order' => (int) AppointmentType::max('sort_order') + 1]);
        Audit::log('create', $type, null, []);

        return $this->done();
    }

    public function updateType(Request $request, AppointmentType $appointmentType)
    {
        $appointmentType->update($this->typeData($request));

        return $this->done();
    }

    private function typeData(Request $request): array
    {
        return $request->validate([
            'name_fr' => 'required|string|max:100', 'name_ar' => 'nullable|string|max:100', 'duration_minutes' => 'required|integer|min:5|max:240',
            'color' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'], 'default_price' => 'nullable|numeric|min:0|max:100000',
            'is_bookable_online' => 'required|boolean', 'new_patients_only' => 'required|boolean', 'is_active' => 'required|boolean',
        ]);
    }

    /** Double authentification exigée de toute l'équipe. Le titulaire montre l'exemple : la sienne doit déjà être active. */
    public function updateSecurity(Request $request)
    {
        $data = $request->validate(['require_two_factor' => 'required|boolean']);
        abort_if($data['require_two_factor'] && ! $request->user()->two_factor_confirmed_at, 422, 'Activez d’abord la double authentification sur votre propre compte.');
        $settings = CabinetSetting::firstOrNew(['cabinet_id' => app(CurrentCabinet::class)->id()]);
        $settings->settings = ['require_two_factor' => $data['require_two_factor']] + ($settings->settings ?? []);
        $settings->save();
        Audit::log('update', app(CurrentCabinet::class)->get(), null, $data);

        return $this->show();
    }

    /** Texte du message de rappel ouvert depuis la liste d'appels. Vide : texte par défaut. */
    public function updateReminderMessage(Request $request)
    {
        $rule = ['present', 'nullable', 'string', 'max:500', function ($attr, $value, $fail) {
            if ($value && ! str_contains($value, '{date}')) {
                $fail('Gardez {date} dans le texte : le patient doit connaître son horaire.');
            }
        }];
        $data = $request->validate(['fr' => $rule, 'ar' => $rule]);
        $settings = CabinetSetting::firstOrNew(['cabinet_id' => app(CurrentCabinet::class)->id()]);
        $settings->settings = ['reminder_message' => $data] + ($settings->settings ?? []);
        $settings->save();

        return $this->show();
    }

    public function updateReminder(Request $request)
    {
        $data = $request->validate(['is_active' => 'required|boolean', 'minutes_before' => 'required|in:120,720,1440,2880']);
        ReminderRule::updateOrCreate(['channel' => 'whatsapp', 'template_key' => 'appointment_reminder'], $data);

        return $this->done();
    }
}

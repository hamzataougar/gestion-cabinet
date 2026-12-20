<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\AppointmentType;
use App\Models\Cabinet;
use App\Models\CabinetSetting;
use App\Models\Consent;
use App\Models\ContactMessage;
use App\Models\Faq;
use App\Models\OnlineBookingSetting;
use App\Models\Patient;
use App\Models\Post;
use App\Models\Practitioner;
use App\Models\PractitionerProfile;
use App\Models\Schedule;
use App\Models\Service;
use App\Models\Site;
use App\Models\SiteAnalyticsDaily;
use App\Models\SitePage;
use App\Support\Availability;
use App\Support\Phone;
use App\Support\PhoneCode;
use App\Support\Tz;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * API publique consommée par les sites des médecins (apps/sites).
 * Le cabinet est fixé par le middleware ResolveSite à partir du nom de domaine.
 * Aucune donnée médicale ni liste de patients n'est exposée ici.
 */
class PublicSiteController extends Controller
{
    private function site(Request $request): Site
    {
        return $request->attributes->get('site');
    }

    /** Praticiens ouverts à la réservation en ligne, avec leurs règles. */
    private function bookable()
    {
        $rules = OnlineBookingSetting::where('is_enabled', true)->get()->keyBy('practitioner_id');

        return Practitioner::where('is_active', true)->whereIn('id', $rules->keys())->get()
            ->map(fn ($p) => ['practitioner' => $p, 'rules' => $rules[$p->id]]);
    }

    /** Tout ce qu'il faut pour afficher le site (mis en cache 60 s). */
    public function show(Request $request)
    {
        $site = $this->site($request);

        return Cache::remember("site:{$site->id}:payload", 60, function () use ($site) {
            $cabinet = Cabinet::with('city')->find($site->cabinet_id);
            $settings = CabinetSetting::find($cabinet->id);
            $bookable = $this->bookable();
            $practitioners = Practitioner::with('specialty')->where('is_active', true)->get();
            $profiles = PractitionerProfile::whereIn('practitioner_id', $practitioners->pluck('id'))->get()->keyBy('practitioner_id');
            $schedules = Schedule::whereIn('practitioner_id', $practitioners->pluck('id'))->orderBy('weekday')->orderBy('start_time')->get();

            // Tableaux simples : le cache refuse de relire les objets (cache.serializable_classes = false).
            return json_decode(json_encode([
                'site' => [
                    'locales' => $site->locales, 'default_locale' => $site->default_locale, 'theme' => $site->theme,
                    'seo_title' => $site->seo_title, 'seo_description' => $site->seo_description, 'template' => $site->siteTemplate?->code,
                    'google_business_url' => $site->google_business_url,
                ],
                'cabinet' => [
                    'name' => $cabinet->name, 'address' => $cabinet->address, 'postal_code' => $cabinet->postal_code, 'city' => $cabinet->city?->name_fr, 'city_ar' => $cabinet->city?->name_ar,
                    'phone' => $cabinet->phone, 'whatsapp' => $cabinet->whatsapp_phone, 'email' => $cabinet->email,
                    'latitude' => $cabinet->latitude !== null ? (float) $cabinet->latitude : null, 'longitude' => $cabinet->longitude !== null ? (float) $cabinet->longitude : null,
                    'payment_methods' => $settings?->settings['payment_methods'] ?? ['cash', 'card', 'cheque'],
                    // Mentions légales et politique de confidentialité du site.
                    'legal_name' => $cabinet->legal_name, 'ice' => $cabinet->ice, 'cndp_number' => $settings?->settings['cndp_number'] ?? null, 'hosting' => config('app.hosting_provider'),
                ],
                'practitioners' => $practitioners->map(fn ($p) => [
                    'ulid' => $p->ulid, 'name' => $p->fullName(), 'title' => $p->title, 'first_name' => $p->first_name, 'last_name' => $p->last_name,
                    'specialty' => $p->specialty?->name_fr, 'specialty_ar' => $p->specialty?->name_ar, 'inpe' => $p->inpe, 'order_number' => $p->order_number,
                    'bio_fr' => $profiles[$p->id]->bio_fr ?? null, 'bio_ar' => $profiles[$p->id]->bio_ar ?? null,
                    'education' => $profiles[$p->id]->education ?? [], 'languages' => $profiles[$p->id]->languages ?? [],
                    'photo' => isset($profiles[$p->id]) && $profiles[$p->id]->photo_path ? asset('storage/'.$profiles[$p->id]->photo_path) : null,
                    'insurers' => $p->insurers()->pluck('name'),
                    'online_booking' => $bookable->contains(fn ($b) => $b['practitioner']->id === $p->id),
                    'hours' => $schedules->where('practitioner_id', $p->id)->values()->map(fn ($s) => ['weekday' => (int) $s->weekday, 'start' => substr($s->start_time, 0, 5), 'end' => substr($s->end_time, 0, 5)]),
                ]),
                'services' => Service::where('is_public', true)->where('is_active', true)->orderBy('sort_order')->get(['id', 'name_fr', 'name_ar', 'description_fr', 'description_ar']),
                'appointment_types' => AppointmentType::where('is_active', true)->where('is_bookable_online', true)->orderBy('sort_order')
                    ->get()->map(fn ($t) => ['id' => $t->id, 'name_fr' => $t->name_fr, 'name_ar' => $t->name_ar, 'duration_minutes' => $t->duration_minutes, 'new_patients_only' => (bool) $t->new_patients_only]),
                'booking' => $bookable->first() ? [
                    'requires_confirmation' => $bookable->first()['rules']->requires_confirmation,
                    'max_days_ahead' => $bookable->first()['rules']->max_days_ahead, 'verify_phone' => PhoneCode::enabled(),
                    'message_fr' => $bookable->first()['rules']->message_fr, 'message_ar' => $bookable->first()['rules']->message_ar,
                ] : null,
                'pages' => SitePage::with(['siteBlocks' => fn ($q) => $q->where('is_visible', true)->orderBy('sort_order')])
                    ->where('site_id', $site->id)->where('is_published', true)->orderBy('sort_order')->get()
                    ->map(fn ($pg) => ['type' => $pg->type->value, 'slug' => $pg->slug, 'title_fr' => $pg->title_fr, 'title_ar' => $pg->title_ar, 'in_menu' => $pg->in_menu,
                        'seo_title' => $pg->seo_title, 'seo_description' => $pg->seo_description,
                        'blocks' => $pg->siteBlocks->map(fn ($b) => ['type' => $b->type, 'content' => $b->content, 'settings' => $b->settings])]),
                'faqs' => Faq::where('is_published', true)->orderBy('sort_order')->get(['question_fr', 'answer_fr', 'question_ar', 'answer_ar']),
                'posts' => Post::with('postCategory')->where('status', 'published')->where('published_at', '<=', now())->orderByDesc('published_at')->limit(12)->get()
                    ->map(fn ($p) => self::postSummary($p)),
            ], JSON_THROW_ON_ERROR), true);
        });
    }

    private static function postSummary(Post $p): array
    {
        return ['slug' => $p->slug, 'locale' => $p->locale, 'title' => $p->title, 'excerpt' => $p->excerpt, 'category' => $p->postCategory?->name_fr,
            'reading_minutes' => $p->reading_minutes, 'published_at' => $p->published_at?->toDateString()];
    }

    public function post(string $slug)
    {
        $p = Post::with(['postCategory', 'author'])->where('status', 'published')->where('published_at', '<=', now())->where('slug', $slug)->firstOrFail();

        return self::postSummary($p) + ['body' => $p->body, 'author' => $p->author?->fullName(), 'seo_title' => $p->seo_title, 'seo_description' => $p->seo_description];
    }

    /** Créneaux libres. Le premier praticien ouvert à la réservation est choisi par défaut. */
    public function availability(Request $request)
    {
        $data = $request->validate(['type' => 'required|integer', 'practitioner' => 'nullable|string', 'from' => 'nullable|date', 'days' => 'nullable|integer|min:1|max:31']);
        [$practitioner, $rules] = $this->resolveBookable($data['practitioner'] ?? null);
        $type = AppointmentType::where('is_bookable_online', true)->where('is_active', true)->findOrFail($data['type']);
        $from = isset($data['from']) ? CarbonImmutable::parse($data['from'], Tz::zone()) : Tz::now();
        $slots = Availability::slots($practitioner, $type, $from, $data['days'] ?? 7, $rules);

        return [
            'practitioner' => $practitioner->ulid,
            'days' => collect($slots)->map(fn ($s, $d) => ['date' => $d, 'slots' => $s])->values(),
            'next' => $slots ? ['date' => array_key_first($slots), 'slots' => array_slice(reset($slots), 0, 4)] : null,
        ];
    }

    private function resolveBookable(?string $ulid): array
    {
        $bookable = $this->bookable();
        $b = $ulid ? $bookable->first(fn ($x) => $x['practitioner']->ulid === $ulid) : $bookable->first();
        abort_unless($b, 404, 'La prise de rendez-vous en ligne n’est pas ouverte.');

        return [$b['practitioner'], $b['rules']];
    }

    private function phoneRule(): \Closure
    {
        return fn ($attr, $value, $fail) => Phone::isValid($value) ? null : $fail('Numéro de téléphone marocain invalide (ex. 06 12 34 56 78).');
    }

    /** Envoie un code au numéro du visiteur. Réponse identique que le numéro soit connu du cabinet ou non. */
    public function sendCode(Request $request)
    {
        $data = $request->validate(['phone' => ['required', 'string', 'max:30', $this->phoneRule()], 'locale' => 'nullable|in:fr,ar']);
        abort_unless(PhoneCode::enabled(), 404);
        $this->resolveBookable(null);
        $phone = Phone::local($data['phone']);
        if (! Phone::isMobile($phone)) {
            throw ValidationException::withMessages(['phone' => 'Ce numéro n’est pas un mobile : envoyez votre demande sans code, le cabinet vous appellera.']);
        }
        try {
            $code = PhoneCode::send($phone, $data['locale'] ?? 'fr');
        } catch (\Throwable $e) {
            report($e);
            abort(503, 'Le code n’a pas pu être envoyé. Envoyez votre demande sans code, le cabinet vous appellera.');
        }

        return ['expires_in' => PhoneCode::MINUTES * 60] + ($code ? ['dev_code' => $code] : []);
    }

    /**
     * Réservation par un visiteur. Contrôles : champ piège anti-robot, limite de débit (route),
     * créneau revérifié sous verrou, un seul RDV à venir par téléphone et par jour.
     */
    public function book(Request $request)
    {
        if ($request->filled('website')) { // champ piège invisible : un humain ne le remplit pas
            return response()->json(['message' => 'Demande enregistrée.'], 201);
        }
        $data = $request->validate([
            'type' => 'required|integer', 'practitioner' => 'nullable|string', 'date' => 'required|date_format:Y-m-d', 'time' => 'required|date_format:H:i',
            'first_name' => 'required|string|max:80', 'last_name' => 'required|string|max:80',
            'phone' => ['required', 'string', 'max:30', $this->phoneRule()],
            'code' => 'nullable|digits:6', 'unverified' => 'nullable|boolean',
            'email' => 'nullable|email|max:190', 'message' => 'nullable|string|max:500',
            'locale' => 'nullable|in:fr,ar', 'consent' => 'accepted',
        ], ['consent.accepted' => 'Merci d’accepter l’utilisation de vos données pour la gestion du rendez-vous.']);

        [$practitioner, $rules] = $this->resolveBookable($data['practitioner'] ?? null);
        $type = AppointmentType::where('is_bookable_online', true)->where('is_active', true)->findOrFail($data['type']);
        $phone = Phone::local($data['phone']);
        $start = CarbonImmutable::parse("{$data['date']} {$data['time']}", Tz::zone());

        // Numéro vérifié par code, ou demande sans code : elle attend toujours la confirmation du cabinet.
        $verification = null;
        $verify = PhoneCode::enabled();
        if ($verify && ! $request->boolean('unverified')) {
            if (empty($data['code'])) {
                throw ValidationException::withMessages(['code' => 'Saisissez le code reçu sur WhatsApp.']);
            }
            $verification = PhoneCode::check($phone, $data['code']);
        }

        $appointment = DB::transaction(function () use ($verify, $verification, $data, $practitioner, $rules, $type, $phone, $start, $request) {
            Practitioner::whereKey($practitioner->id)->lockForUpdate()->first();
            $free = Availability::slots($practitioner, $type, $start, 1, $rules)[$start->toDateString()] ?? [];
            if (! in_array($start->format('H:i'), $free, true)) {
                throw ValidationException::withMessages(['time' => 'Ce créneau vient d’être pris. Choisissez-en un autre.']);
            }

            $patient = Patient::where('phone', $phone)
                ->whereRaw('lower(first_name) = ?', [mb_strtolower(trim($data['first_name']))])->first();
            if ($patient && Appointment::where('patient_id', $patient->id)->where('source', 'online')
                ->whereIn('status', ['pending', 'confirmed'])->whereDate('starts_at', $start->utc()->toDateString())->exists()) {
                throw ValidationException::withMessages(['time' => 'Vous avez déjà un rendez-vous ce jour-là.']);
            }
            if (! $patient) {
                if (! $rules->allow_new_patients) {
                    throw ValidationException::withMessages(['phone' => 'Le cabinet n’accepte pas de nouveaux patients en ligne. Merci d’appeler le cabinet.']);
                }
                $patient = Patient::create([
                    'file_number' => Patient::nextFileNumber(), 'first_name' => trim($data['first_name']), 'last_name' => trim($data['last_name']),
                    'phone' => $phone, 'email' => $data['email'] ?? null, 'preferred_locale' => $data['locale'] ?? 'fr', 'source' => 'online',
                ]);
            }

            if (! Consent::where('patient_id', $patient->id)->where('type', 'data_processing')->whereNull('withdrawn_at')->exists()) {
                Consent::create(['patient_id' => $patient->id, 'type' => 'data_processing', 'given_at' => now(), 'collected_via' => 'site',
                    'proof' => 'Case cochée au formulaire de réservation']);
            }

            $a = Appointment::create([
                'practitioner_id' => $practitioner->id, 'patient_id' => $patient->id, 'appointment_type_id' => $type->id,
                'starts_at' => $start->utc(), 'ends_at' => $start->addMinutes($type->duration_minutes)->utc(),
                'status' => $rules->requires_confirmation || ($verify && ! $verification) ? 'pending' : 'confirmed', 'source' => 'online',
                'patient_message' => $data['message'] ?? null, 'phone_verified' => $verify ? (bool) $verification : null,
            ]);
            $verification?->update(['verified_at' => now()]); // usage unique
            DB::table('audit_logs')->insert(['cabinet_id' => $a->cabinet_id, 'action' => 'create', 'subject_type' => 'Appointment', 'subject_id' => $a->id,
                'patient_id' => $patient->id, 'changes' => json_encode(['source' => 'online']), 'ip_address' => $request->ip(),
                'user_agent' => substr((string) $request->userAgent(), 0, 255), 'created_at' => now()]);

            return $a;
        });
        $this->bump($this->site($request), 'booking_completed');

        return response()->json([
            'reference' => strtoupper(substr($appointment->ulid, -6)),
            'status' => $appointment->status->value,
            'starts_at' => Tz::local($appointment->starts_at),
            'practitioner' => $practitioner->fullName(),
            'type' => $type->name_fr,
        ], 201);
    }

    public function contact(Request $request)
    {
        if ($request->filled('website')) {
            return response()->json(['message' => 'Message envoyé.'], 201);
        }
        $data = $request->validate(['name' => 'required|string|max:150', 'phone' => 'nullable|string|max:30', 'email' => 'nullable|email|max:190',
            'subject' => 'nullable|string|max:150', 'message' => 'required|string|max:3000']);
        abort_if(empty($data['phone']) && empty($data['email']), 422, 'Indiquez un téléphone ou un e-mail pour être recontacté.');
        $site = $this->site($request);
        ContactMessage::create($data + ['site_id' => $site->id, 'status' => 'new', 'ip_hash' => hash('sha256', $request->ip().config('app.key'))]);

        return response()->json(['message' => 'Message envoyé.'], 201);
    }

    /**
     * Mesure d'audience sans cookie : un visiteur = empreinte (IP + navigateur + jour) jamais stockée,
     * seulement utilisée pour dédoublonner dans le cache du jour.
     */
    public function event(Request $request)
    {
        $data = $request->validate(['type' => 'required|in:page_view,booking_started,whatsapp_click,phone_click', 'ip' => 'nullable|ip', 'ua' => 'nullable|string|max:300']);
        $site = $this->site($request);
        $map = ['page_view' => 'page_views', 'booking_started' => 'booking_started', 'whatsapp_click' => 'whatsapp_clicks', 'phone_click' => 'phone_clicks'];
        $this->bump($site, $map[$data['type']]);
        if ($data['type'] === 'page_view') {
            $day = Tz::now()->toDateString();
            $fp = hash('sha256', ($data['ip'] ?? $request->ip()).($data['ua'] ?? $request->userAgent()).$day.config('app.key'));
            if (Cache::add("visit:{$site->id}:$fp", 1, now()->addDay())) {
                $this->bump($site, 'visitors');
            }
        }

        return response()->noContent();
    }

    private function bump(Site $site, string $column): void
    {
        $date = Tz::now()->toDateString();
        SiteAnalyticsDaily::upsert([['site_id' => $site->id, 'date' => $date, $column => 1]], ['site_id', 'date'], [$column => DB::raw("$column + 1")]);
    }
}

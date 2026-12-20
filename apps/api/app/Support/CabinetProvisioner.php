<?php

namespace App\Support;

use App\Mail\InvitationMail;
use App\Models\AppointmentType;
use App\Models\Cabinet;
use App\Models\CabinetSetting;
use App\Models\City;
use App\Models\CreditTransaction;
use App\Models\Invitation;
use App\Models\ReminderRule;
use App\Models\Site;
use App\Models\SiteBlock;
use App\Models\SiteDomain;
use App\Models\SitePage;
use App\Models\SiteTemplate;
use App\Models\User;
use Database\Seeders\RolesSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

/**
 * Création d'un cabinet client depuis le back-office : cabinet, rôles, réglages, motif de base, rappel J-1,
 * site en brouillon sur un sous-domaine, licence, forfait annuel, crédits offerts, puis invitation du titulaire.
 * Le titulaire crée son mot de passe en acceptant l'invitation ; sa fiche praticien et ses horaires sont créés à ce moment-là.
 */
class CabinetProvisioner
{
    /** @param array{name:string, slug:string, city_id:int, phone?:?string, owner_email:string, license_plan:string, price_paid:numeric, contract_months:int, credits:int, notes?:?string} $data */
    public function create(array $data, User $admin): Cabinet
    {
        $current = app(CurrentCabinet::class);
        $previous = $current->get();

        try {
            $cabinet = DB::transaction(function () use ($data, $admin, $current) {
                $cabinet = Cabinet::create(['name' => $data['name'], 'slug' => $data['slug'], 'city_id' => $data['city_id'],
                    'phone' => $data['phone'] ?? null, 'email' => $data['owner_email'], 'status' => 'active', 'message_credit_balance' => 0]);
                $current->set($cabinet);
                RolesSeeder::createRolesFor($cabinet->id);

                CabinetSetting::create(['cabinet_id' => $cabinet->id, 'slot_minutes' => 15, 'invoice_prefix' => 'F', 'invoice_next_number' => 1,
                    'prescription_layout' => ['header' => $cabinet->name, 'footer' => '']]);
                AppointmentType::create(['name_fr' => 'Consultation', 'name_ar' => 'استشارة', 'duration_minutes' => 20,
                    'color' => '#176B57', 'is_bookable_online' => true]);
                ReminderRule::create(['channel' => 'whatsapp', 'minutes_before' => 1440, 'template_key' => 'appointment_reminder']);

                $this->site($cabinet);
                $this->commercial($cabinet, $data, $admin);

                return $cabinet;
            });
        } finally {
            $current->set($previous);
        }

        $this->invite($cabinet, $data['owner_email'], $admin);

        return $cabinet;
    }

    public static function hostFor(string $slug): string
    {
        return $slug.'.'.config('services.sites.base_domain');
    }

    /** Nouvelle invitation du titulaire (remplace la précédente, valable 7 jours). */
    public function invite(Cabinet $cabinet, string $email, User $admin): void
    {
        $email = mb_strtolower($email);
        $token = Str::random(48);
        DB::table('invitations')->where('cabinet_id', $cabinet->id)->where('email', $email)->whereNull('accepted_at')->delete();
        Invitation::withoutGlobalScopes()->create(['cabinet_id' => $cabinet->id, 'email' => $email, 'role' => 'owner',
            'token_hash' => hash('sha256', $token), 'invited_by' => $admin->id, 'expires_at' => now()->addDays(7)]);
        Mail::to($email)->send(new InvitationMail($cabinet->name, 'L’équipe Tabib Pro', 'titulaire du cabinet',
            rtrim(config('app.url'), '/').'/invitation/'.$token));
    }

    public function addCredits(Cabinet $cabinet, int $amount, string $type, User $admin): int
    {
        return DB::transaction(function () use ($cabinet, $amount, $type, $admin) {
            $c = Cabinet::whereKey($cabinet->id)->lockForUpdate()->first();
            $balance = max(0, $c->message_credit_balance + $amount);
            $c->update(['message_credit_balance' => $balance]);
            CreditTransaction::withoutGlobalScopes()->create(['cabinet_id' => $c->id, 'type' => $type, 'amount' => $amount,
                'balance_after' => $balance, 'created_by' => $admin->id]);

            return $balance;
        });
    }

    private function site(Cabinet $cabinet): void
    {
        $city = City::find($cabinet->city_id)?->name_fr;
        $site = Site::create(['cabinet_id' => $cabinet->id, 'site_template_id' => SiteTemplate::where('code', 'serenite')->value('id'),
            'status' => 'draft', 'locales' => ['fr', 'ar'], 'default_locale' => 'fr', 'theme' => ['primary' => '#1E6F65'],
            'seo_title' => Str::limit($cabinet->name.($city ? " — $city" : ''), 70, ''),
            'seo_description' => 'Prise de rendez-vous en ligne, horaires, accès et informations pratiques du cabinet.']);
        SiteDomain::create(['site_id' => $site->id, 'hostname' => self::hostFor($cabinet->slug), 'type' => 'subdomain',
            'is_primary' => true, 'verified_at' => now(), 'ssl_status' => 'active']);

        $pages = [['home', '/', 'Accueil', 'الرئيسية'], ['about', 'le-medecin', 'Le médecin', 'الطبيب'],
            ['blog_index', 'conseils-sante', 'Conseils santé', 'نصائح صحية'], ['contact', 'contact', 'Contact', 'اتصل بنا']];
        foreach ($pages as $k => [$type, $slug, $fr, $ar]) {
            $page = SitePage::create(['site_id' => $site->id, 'type' => $type, 'slug' => $slug, 'title_fr' => $fr, 'title_ar' => $ar, 'sort_order' => $k]);
            $blocks = $type === 'home' ? [
                ['hero', ['fr' => ['eyebrow' => $city ? "Cabinet médical · $city" : 'Cabinet médical', 'title' => 'Prenez rendez-vous en ligne',
                    'text' => 'Choisissez votre créneau en moins d’une minute. Vous recevez un rappel la veille de votre rendez-vous.'],
                    'ar' => ['eyebrow' => 'عيادة طبية', 'title' => 'احجزوا موعدكم عبر الإنترنت', 'text' => 'اختاروا موعدكم في أقل من دقيقة، وتتوصلون بتذكير قبل يوم من الموعد.']]],
                ['infos', ['fr' => ['items' => ['Aujourd’hui', 'Téléphone', 'Adresse', 'Paiement']]]],
                ['services', ['fr' => ['title' => 'Consultations et soins', 'text' => 'Ce que le cabinet vous propose, sur rendez-vous.'], 'ar' => ['title' => 'الاستشارات والعلاجات', 'text' => 'ما تقدمه العيادة، بموعد مسبق.']]],
                ['practitioner', ['fr' => ['title' => 'Le médecin']]],
                ['booking', ['fr' => ['title' => 'Prendre rendez-vous']]],
                ['hours', ['fr' => ['title' => 'Horaires']]],
                ['posts', ['fr' => ['title' => 'Conseils santé', 'count' => 3]]],
            ] : [['text', ['fr' => ['title' => $fr]]]];
            foreach ($blocks as $i => [$btype, $content]) {
                SiteBlock::create(['site_page_id' => $page->id, 'type' => $btype, 'content' => $content, 'sort_order' => $i]);
            }
        }
    }

    private function commercial(Cabinet $cabinet, array $data, User $admin): void
    {
        $plans = DB::table('plans')->pluck('id', 'code');
        $license = DB::table('plans')->where('code', $data['license_plan'])->first();
        DB::table('licenses')->insert(['cabinet_id' => $cabinet->id, 'plan_id' => $license->id, 'purchased_on' => \App\Support\Tz::now()->startOfDay()->toDateString(),
            'price_paid' => $data['price_paid'], 'max_practitioners' => json_decode($license->limits ?? '{}', true)['max_practitioners'] ?? 1,
            'notes' => $data['notes'] ?? null, 'created_at' => now()]);
        DB::table('service_contracts')->insert(['cabinet_id' => $cabinet->id, 'plan_id' => $plans['annual_service'],
            'starts_on' => \App\Support\Tz::now()->startOfDay()->toDateString(), 'ends_on' => \App\Support\Tz::now()->startOfDay()->addMonths((int) $data['contract_months'])->toDateString(),
            'status' => 'active', 'created_at' => now(), 'updated_at' => now()]);
        if ((int) $data['credits'] > 0) {
            $this->addCredits($cabinet, (int) $data['credits'], 'bonus', $admin);
        }
    }
}

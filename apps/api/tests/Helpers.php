<?php

use App\Models\AppointmentType;
use App\Models\Cabinet;
use App\Models\CabinetUser;
use App\Models\City;
use App\Models\OnlineBookingSetting;
use App\Models\Patient;
use App\Models\Practitioner;
use App\Models\Schedule;
use App\Models\Site;
use App\Models\SiteDomain;
use App\Models\SiteTemplate;
use App\Models\User;
use App\Support\CurrentCabinet;
use Database\Seeders\RolesSeeder;

/** Crée un cabinet complet : titulaire-médecin, secrétaire, praticien, un type de RDV et un patient. */
function makeCabinet(string $slug): object
{
    $cabinet = Cabinet::create(['name' => "Cabinet $slug", 'slug' => $slug, 'city_id' => City::value('id'), 'status' => 'active', 'message_credit_balance' => 0]);
    app(CurrentCabinet::class)->set($cabinet);
    RolesSeeder::createRolesFor($cabinet->id);

    $doctor = User::create(['first_name' => 'Doc', 'last_name' => $slug, 'email' => "doc@$slug.test", 'password' => 'password']);
    $secretary = User::create(['first_name' => 'Sec', 'last_name' => $slug, 'email' => "sec@$slug.test", 'password' => 'password']);
    CabinetUser::create(['cabinet_id' => $cabinet->id, 'user_id' => $doctor->id, 'is_owner' => true, 'status' => 'active']);
    CabinetUser::create(['cabinet_id' => $cabinet->id, 'user_id' => $secretary->id, 'status' => 'active']);
    $doctor->assignRole(['owner', 'practitioner']);
    $secretary->assignRole('secretary');

    $practitioner = Practitioner::create(['user_id' => $doctor->id, 'title' => 'Dr', 'first_name' => 'Doc', 'last_name' => $slug]);
    $type = AppointmentType::create(['name_fr' => 'Consultation', 'duration_minutes' => 20]);
    $patient = Patient::create(['file_number' => 'P00001', 'first_name' => 'Patient', 'last_name' => $slug, 'source' => 'desk', 'preferred_locale' => 'fr']);

    return (object) compact('cabinet', 'doctor', 'secretary', 'practitioner', 'type', 'patient');
}

/** Ouvre la réservation en ligne et publie un site pour le cabinet créé par makeCabinet(). */
function publishSite(object $c, string $host, array $rules = []): object
{
    app(CurrentCabinet::class)->set($c->cabinet);
    foreach (range(1, 7) as $d) {
        Schedule::create(['practitioner_id' => $c->practitioner->id, 'weekday' => $d, 'start_time' => '09:00', 'end_time' => '12:00']);
    }
    $c->type->update(['is_bookable_online' => true]);
    OnlineBookingSetting::create(['cabinet_id' => $c->cabinet->id, 'practitioner_id' => $c->practitioner->id, 'is_enabled' => true] + $rules);
    $c->site = Site::create(['site_template_id' => SiteTemplate::value('id'), 'status' => 'published', 'locales' => ['fr', 'ar'], 'default_locale' => 'fr', 'theme' => []]);
    SiteDomain::create(['site_id' => $c->site->id, 'hostname' => $host, 'type' => 'subdomain', 'is_primary' => true, 'verified_at' => now()]);
    $c->host = $host;

    return $c;
}

function pub(string $host): string
{
    return "http://$host/api/public";
}

function booking(object $c, string $date, array $extra = []): array
{
    return $extra + ['type' => $c->type->id, 'date' => $date, 'time' => '10:00', 'first_name' => 'Amine', 'last_name' => 'Alaoui',
        'phone' => '06 12 34 56 78', 'consent' => true];
}

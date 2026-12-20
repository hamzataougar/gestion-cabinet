<?php

use App\Mail\InvitationMail;
use App\Models\CabinetUser;
use App\Models\Practitioner;
use App\Models\Schedule;
use App\Models\User;
use Database\Seeders\ReferenceSeeder;
use Database\Seeders\RolesSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    $this->seed([ReferenceSeeder::class, RolesSeeder::class]);
    $this->a = makeCabinet('alpha');
    $this->b = makeCabinet('beta');
    app()->forgetScopedInstances();
});

function cabinetPayload(array $over = []): array
{
    return $over + ['name' => 'Cabinet Alpha', 'phone' => '+212 5 22 11 22 33', 'whatsapp_phone' => '06 61 00 00 00', 'default_locale' => 'fr',
        'slot_minutes' => 20, 'invoice_prefix' => 'FA', 'payment_methods' => ['cash', 'card'], 'ice' => '001234567000089'];
}

it('réserve les paramètres au titulaire', function () {
    Sanctum::actingAs($this->a->secretary);
    $this->getJson('/api/settings')->assertForbidden();
    $this->patchJson('/api/settings/cabinet', cabinetPayload())->assertForbidden();
});

it('met à jour le cabinet et normalise les numéros', function () {
    Sanctum::actingAs($this->a->doctor);
    $this->patchJson('/api/settings/cabinet', cabinetPayload())->assertOk()
        ->assertJsonPath('cabinet.phone', '0522112233')->assertJsonPath('cabinet.whatsapp_phone', '0661000000')
        ->assertJsonPath('settings.slot_minutes', 20)->assertJsonPath('settings.payment_methods', ['cash', 'card']);
    $this->patchJson('/api/settings/cabinet', cabinetPayload(['ice' => '12', 'slot_minutes' => 7]))->assertStatus(422)->assertJsonValidationErrors(['ice', 'slot_minutes']);
});

it('remplace la semaine type et refuse les chevauchements', function () {
    Sanctum::actingAs($this->a->doctor);
    $url = "/api/settings/practitioners/{$this->a->practitioner->ulid}/schedules";
    $this->putJson($url, ['schedules' => [['weekday' => 1, 'start' => '09:00', 'end' => '12:00'], ['weekday' => 1, 'start' => '11:00', 'end' => '13:00']]])
        ->assertStatus(422);
    $this->putJson($url, ['schedules' => [['weekday' => 1, 'start' => '09:00', 'end' => '12:00'], ['weekday' => 1, 'start' => '14:00', 'end' => '18:00']]])
        ->assertOk()->assertJsonCount(2, 'practitioners.0.schedules');
    expect(Schedule::withoutGlobalScopes()->count())->toBe(2);

    $this->putJson("/api/settings/practitioners/{$this->b->practitioner->ulid}/schedules", ['schedules' => []])->assertNotFound(); // autre cabinet
});

it('crée et modifie un type de rendez-vous, et règle la réservation en ligne', function () {
    Sanctum::actingAs($this->a->doctor);
    $type = ['name_fr' => 'Échographie', 'duration_minutes' => 30, 'color' => '#AA3355', 'default_price' => 400, 'is_bookable_online' => true, 'new_patients_only' => false, 'is_active' => true];
    $id = collect($this->postJson('/api/settings/appointment-types', $type)->assertOk()->json('appointment_types'))->firstWhere('name_fr', 'Échographie')['id'];
    $this->patchJson("/api/settings/appointment-types/$id", ['is_active' => false] + $type)->assertOk();
    $this->patchJson("/api/settings/practitioners/{$this->a->practitioner->ulid}", ['title' => 'Dr', 'first_name' => 'Doc', 'last_name' => 'Alpha', 'agenda_color' => '#176B57',
        'online' => ['is_enabled' => true, 'requires_confirmation' => false, 'allow_new_patients' => true, 'min_notice_hours' => 4, 'max_days_ahead' => 30]])
        ->assertOk()->assertJsonPath('practitioners.0.online_booking.min_notice_hours', 4);
    $this->putJson('/api/settings/reminders', ['is_active' => true, 'minutes_before' => 1440])->assertOk()->assertJsonPath('reminders.0.minutes_before', 1440);
});

it('invite un médecin, qui crée son compte et rejoint le cabinet', function () {
    Mail::fake();
    Sanctum::actingAs($this->a->doctor);
    $this->postJson('/api/settings/invitations', ['email' => 'Nouveau@Exemple.ma', 'role' => 'practitioner'])->assertOk()->assertJsonPath('invitations.0.email', 'nouveau@exemple.ma');
    $this->postJson('/api/settings/invitations', ['email' => 'sec@alpha.test', 'role' => 'secretary'])->assertStatus(422); // déjà membre

    $url = null;
    Mail::assertSent(InvitationMail::class, function ($m) use (&$url) { $url = $m->url; return $m->hasTo('nouveau@exemple.ma'); });
    $token = basename($url);

    app('auth')->forgetGuards();
    $this->getJson("/api/invitations/$token")->assertOk()->assertJsonPath('cabinet', 'Cabinet alpha')->assertJsonPath('existing_account', false);
    $this->postJson("/api/invitations/$token/accept", ['first_name' => 'Karim', 'last_name' => 'Idrissi', 'password' => 'court', 'password_confirmation' => 'court'])
        ->assertStatus(422);
    $this->postJson("/api/invitations/$token/accept", ['first_name' => 'Karim', 'last_name' => 'Idrissi', 'password' => 'Motdepasse2026', 'password_confirmation' => 'Motdepasse2026'])
        ->assertNoContent();
    $this->getJson("/api/invitations/$token")->assertNotFound(); // usage unique

    $user = User::where('email', 'nouveau@exemple.ma')->sole();
    expect(CabinetUser::where('user_id', $user->id)->value('cabinet_id'))->toBe($this->a->cabinet->id)
        ->and(Practitioner::withoutGlobalScopes()->where('user_id', $user->id)->value('cabinet_id'))->toBe($this->a->cabinet->id);
    setPermissionsTeamId($this->a->cabinet->id);
    expect($user->fresh()->hasRole('practitioner'))->toBeTrue();
});

it('respecte le nombre de médecins de la licence', function () {
    Mail::fake();
    $plan = DB::table('plans')->value('id') ?? DB::table('plans')->insertGetId(['code' => 'solo', 'name' => 'Solo', 'type' => 'license', 'price' => 0]);
    DB::table('licenses')->insert(['cabinet_id' => $this->a->cabinet->id, 'plan_id' => $plan, 'purchased_on' => now(), 'price_paid' => 0, 'max_practitioners' => 1]);
    Sanctum::actingAs($this->a->doctor);
    $this->postJson('/api/settings/invitations', ['email' => 'dr2@exemple.ma', 'role' => 'practitioner'])->assertStatus(422)->assertJsonValidationErrors('role');
    $this->postJson('/api/settings/invitations', ['email' => 'sec2@exemple.ma', 'role' => 'secretary'])->assertOk();
});

it('désactive un membre, qui perd l’accès, mais protège le titulaire', function () {
    Sanctum::actingAs($this->a->doctor);
    $this->patchJson("/api/settings/team/{$this->a->secretary->ulid}", ['status' => 'disabled'])->assertOk();
    $this->patchJson("/api/settings/team/{$this->a->doctor->ulid}", ['status' => 'disabled'])->assertStatus(422);
    $this->patchJson("/api/settings/team/{$this->b->secretary->ulid}", ['status' => 'disabled'])->assertNotFound();

    app()->forgetScopedInstances();
    Sanctum::actingAs($this->a->secretary);
    $this->getJson('/api/me')->assertForbidden();
});

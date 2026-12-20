<?php

use App\Models\Appointment;
use App\Models\ContactMessage;
use App\Models\OnlineBookingSetting;
use App\Models\Patient;
use App\Models\Schedule;
use App\Models\Site;
use App\Models\SiteDomain;
use App\Models\SiteTemplate;
use App\Support\CurrentCabinet;
use App\Support\Tz;
use Database\Seeders\ReferenceSeeder;
use Database\Seeders\RolesSeeder;
use Illuminate\Support\Facades\Cache;

beforeEach(function () {
    Cache::flush();
    $this->seed([ReferenceSeeder::class, RolesSeeder::class]);
    $this->a = publishSite(makeCabinet('alpha'), 'alpha.tabibpro.test', ['requires_confirmation' => true]);
    $this->b = publishSite(makeCabinet('beta'), 'beta.tabibpro.test', ['requires_confirmation' => false]);
    app()->forgetScopedInstances();
    $this->day = Tz::now()->addDays(3)->toDateString();
});

it('sert chaque site avec les seules données de son cabinet', function () {
    $this->getJson(pub($this->a->host).'/site')->assertOk()
        ->assertJsonPath('cabinet.name', 'Cabinet alpha')->assertJsonPath('practitioners.0.last_name', 'alpha');
    $this->getJson(pub($this->b->host).'/site')->assertOk()->assertJsonPath('cabinet.name', 'Cabinet beta');
    $this->getJson(pub('inconnu.tabibpro.test').'/site')->assertNotFound();
});

it('ne sert pas un site non publié ou d’un cabinet suspendu', function () {
    Site::withoutGlobalScopes()->whereKey($this->a->site->id)->update(['status' => 'draft']);
    $this->getJson(pub($this->a->host).'/site')->assertNotFound();
    $this->b->cabinet->update(['status' => 'suspended']);
    $this->getJson(pub($this->b->host).'/site')->assertNotFound();
});

it('propose des créneaux sur la grille du cabinet', function () {
    $days = $this->getJson(pub($this->a->host)."/availability?type={$this->a->type->id}&from={$this->day}&days=1")->assertOk()->json('days');
    expect($days[0]['date'])->toBe($this->day)
        ->and($days[0]['slots'])->toContain('09:00', '10:00', '11:30')->not->toContain('11:45', '12:00');
});

it('réserve un créneau, crée le patient et retire le créneau', function () {
    $this->postJson(pub($this->a->host).'/bookings', booking($this->a, $this->day))->assertCreated()->assertJsonPath('status', 'pending');

    $appt = Appointment::withoutGlobalScopes()->sole();
    $patient = Patient::withoutGlobalScopes()->where('source', 'online')->sole();
    expect($appt->cabinet_id)->toBe($this->a->cabinet->id)->and($appt->source->value ?? $appt->source)->toBe('online')
        ->and($patient->phone)->toBe('0612345678')->and($patient->cabinet_id)->toBe($this->a->cabinet->id);

    $slots = $this->getJson(pub($this->a->host)."/availability?type={$this->a->type->id}&from={$this->day}&days=1")->json('days.0.slots');
    expect($slots)->not->toContain('10:00');
    $this->postJson(pub($this->a->host).'/bookings', booking($this->a, $this->day, ['first_name' => 'Karim']))->assertStatus(422)->assertJsonValidationErrors('time');
});

it('confirme directement quand le cabinet ne demande pas de validation', function () {
    $this->postJson(pub($this->b->host).'/bookings', booking($this->b, $this->day))->assertCreated()->assertJsonPath('status', 'confirmed');
});

it('refuse un type de rendez-vous d’un autre cabinet', function () {
    $this->postJson(pub($this->a->host).'/bookings', booking($this->b, $this->day))->assertNotFound();
    expect(Appointment::withoutGlobalScopes()->count())->toBe(0);
});

it('valide le téléphone marocain et le consentement', function () {
    $this->postJson(pub($this->a->host).'/bookings', booking($this->a, $this->day, ['phone' => '0123', 'consent' => false]))
        ->assertStatus(422)->assertJsonValidationErrors(['phone', 'consent']);
});

it('ignore silencieusement les robots qui remplissent le champ piège', function () {
    $this->postJson(pub($this->a->host).'/bookings', booking($this->a, $this->day, ['website' => 'http://spam']))->assertCreated();
    $this->postJson(pub($this->a->host).'/contact', ['name' => 'X', 'email' => 'x@x.ma', 'message' => 'Spam', 'website' => 'x'])->assertCreated();
    expect(Appointment::withoutGlobalScopes()->count())->toBe(0)->and(ContactMessage::withoutGlobalScopes()->count())->toBe(0);
});

it('enregistre un message de contact sur le bon site', function () {
    $this->postJson(pub($this->b->host).'/contact', ['name' => 'Nadia', 'phone' => '0661000000', 'message' => 'Bonjour'])->assertCreated();
    expect(ContactMessage::withoutGlobalScopes()->sole()->site_id)->toBe($this->b->site->id);
});

it('limite les envois répétés depuis une même adresse', function () {
    foreach (range(1, 5) as $i) {
        $this->postJson(pub($this->a->host).'/contact', ['name' => "N$i", 'email' => 'n@n.ma', 'message' => 'Bonjour'])->assertCreated();
    }
    $this->postJson(pub($this->a->host).'/contact', ['name' => 'N6', 'email' => 'n@n.ma', 'message' => 'Bonjour'])->assertStatus(429);
});

it('remonte la demande en ligne au secrétariat, qui la valide, et traite les messages', function () {
    $this->postJson(pub($this->a->host).'/bookings', booking($this->a, $this->day, ['message' => 'Première visite']))->assertCreated();
    $this->postJson(pub($this->a->host).'/contact', ['name' => 'Nadia', 'phone' => '0661000000', 'message' => 'Bonjour'])->assertCreated();
    app()->forgetScopedInstances();

    \Laravel\Sanctum\Sanctum::actingAs($this->a->secretary);
    $this->getJson('/api/notifications')->assertOk()->assertExactJson(['pending_appointments' => 1, 'calls_todo' => 1, 'new_messages' => 1, 'credits' => 0, 'contract_ends_on' => null]);
    $pending = $this->getJson('/api/appointments/pending')->assertOk()->assertJsonPath('0.patient_message', 'Première visite')->json('0.ulid');
    $this->patchJson("/api/appointments/$pending/status", ['status' => 'confirmed'])->assertOk();
    $id = $this->getJson('/api/messages')->assertOk()->json('inbox.0.id');
    $this->patchJson("/api/contact-messages/$id", ['status' => 'read'])->assertOk();
    $this->getJson('/api/notifications')->assertExactJson(['pending_appointments' => 0, 'calls_todo' => 1, 'new_messages' => 0, 'credits' => 0, 'contract_ends_on' => null]);

    \Laravel\Sanctum\Sanctum::actingAs($this->b->secretary); // autre cabinet : rien à voir, rien à modifier
    app()->forgetScopedInstances();
    $this->patchJson("/api/contact-messages/$id", ['status' => 'archived'])->assertNotFound();
});

it('renvoie les mêmes données depuis le cache qu’au premier appel', function () {
    config(['cache.stores.array.serialize' => true]); // comme Redis en production
    Cache::purge('array');
    $first = $this->getJson(pub($this->a->host).'/site')->assertOk()->json();
    $second = $this->getJson(pub($this->a->host).'/site')->assertOk()->json();
    expect($second)->toBe($first)->and($second['pages'])->toBeArray()->and(array_is_list($second['pages']))->toBeTrue();
});

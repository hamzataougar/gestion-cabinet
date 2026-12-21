<?php

use App\Models\Appointment;
use App\Models\AuditLog;
use App\Models\Consent;
use App\Models\MessageLog;
use App\Models\Prescription;
use App\Support\CurrentCabinet;
use Carbon\CarbonImmutable;

beforeEach(function () {
    $this->seed([ReferenceSeeder::class, RolesSeeder::class]);
    config(['services.whatsapp.driver' => 'manual']);
    $this->travelTo(CarbonImmutable::parse('2026-12-18 10:00', 'Africa/Casablanca')); // un vendredi
    $this->c = makeCabinet('alpha');
    $this->c->patient->update(['first_name' => 'Samira', 'phone' => '0612345678']);
    $this->rdv = fn (string $at, array $extra = []) => Appointment::create($extra + ['cabinet_id' => $this->c->cabinet->id, 'practitioner_id' => $this->c->practitioner->id,
        'patient_id' => $this->c->patient->id, 'appointment_type_id' => $this->c->type->id, 'status' => 'confirmed', 'source' => 'desk',
        'starts_at' => CarbonImmutable::parse($at, 'Africa/Casablanca')->utc(), 'ends_at' => CarbonImmutable::parse($at, 'Africa/Casablanca')->addMinutes(20)->utc()]);
    $this->actingAs($this->c->secretary);
});

function waText(string $url): string
{
    parse_str(parse_url($url, PHP_URL_QUERY), $q);

    return $q['text'];
}

it('prépare la liste du prochain jour ouvré avec un message déjà écrit', function () {
    ($this->rdv)('2026-12-18 15:00'); // aujourd'hui : hors liste
    ($this->rdv)('2026-12-21 09:30'); // lundi
    ($this->rdv)('2026-12-21 10:00', ['status' => 'cancelled']);
    ($this->rdv)('2026-12-22 09:00');

    $r = $this->getJson('/api/appointments/contacts')->assertOk()->assertJsonPath('date', '2026-12-21')->assertJsonCount(1, 'reminders')->assertJsonPath('reminders.0.todo', true);
    $url = $r->json('reminders.0.whatsapp_url');
    expect($url)->toStartWith('https://wa.me/212612345678?text=')
        ->and(waText($url))->toContain('Bonjour Samira')->toContain('lundi 21 décembre à 09:30')->toContain('Cabinet alpha')->not->toContain('Consultation');
    $this->getJson('/api/notifications')->assertJsonPath('calls_todo', 1);
    $this->getJson('/api/appointments/contacts?date=2026-12-22')->assertJsonCount(1, 'reminders');
});

it('suit chaque patient : sans réponse, message ouvert, confirmé, annulé', function () {
    $a = ($this->rdv)('2026-12-21 09:30', ['status' => 'pending', 'source' => 'online', 'phone_verified' => false]);
    $url = "/api/appointments/{$a->ulid}/contact";

    $this->patchJson($url, ['outcome' => 'no_answer'])->assertOk();
    $this->patchJson($url, ['outcome' => 'no_answer'])->assertOk();
    $this->getJson('/api/appointments/contacts')->assertJsonPath('reminders.0.contact.attempts', 2)->assertJsonPath('reminders.0.todo', true)->assertJsonPath('reminders.0.contact.by', 'Sec');
    $this->patchJson($url, ['outcome' => 'message_sent'])->assertOk();
    $this->getJson('/api/appointments/contacts')->assertJsonPath('reminders.0.todo', false);
    $this->patchJson($url, ['outcome' => 'confirmed'])->assertOk();
    expect($a->fresh())->status->value->toBe('confirmed')->phone_verified->toBeTrue();
    $this->getJson('/api/notifications')->assertJsonPath('calls_todo', 0);

    $this->patchJson($url, ['outcome' => 'cancelled'])->assertOk();
    expect($a->fresh())->status->value->toBe('cancelled')->cancelled_by->value->toBe('patient');
    $this->getJson('/api/appointments/contacts?date=2026-12-21')->assertJsonCount(1, 'reminders')->assertJsonCount(0, 'notices'); // visible dans « traités », pas à prévenir
    $this->patchJson($url, ['outcome' => 'confirmed'])->assertStatus(422);
    expect(AuditLog::where('action', 'update')->count())->toBe(5);
});

it('ajoute les changements à annoncer, puis refait le rappel la veille', function () {
    ($this->rdv)('2026-12-21 09:30', ['contact_status' => 'confirmed']);
    $accepted = ($this->rdv)('2026-12-29 09:00', ['status' => 'pending', 'source' => 'online']);
    $moved = ($this->rdv)('2026-12-29 10:00', ['contact_status' => 'confirmed']);
    $cancelled = ($this->rdv)('2026-12-21 11:00');
    $this->patchJson("/api/appointments/{$accepted->ulid}/status", ['status' => 'confirmed'])->assertOk();
    $this->patchJson("/api/appointments/{$moved->ulid}", ['starts_at' => '2026-12-30 16:00'])->assertOk();
    $this->patchJson("/api/appointments/{$cancelled->ulid}/status", ['status' => 'cancelled'])->assertOk();

    $r = $this->getJson('/api/appointments/contacts')->assertJsonCount(1, 'reminders')->assertJsonCount(3, 'notices');
    expect(waText($r->json('notices.0.whatsapp_url')))->toContain('annulé')
        ->and(waText($r->json('notices.1.whatsapp_url')))->toContain('est fixé le mardi 29 décembre à 09:00')
        ->and(waText($r->json('notices.2.whatsapp_url')))->toContain('mercredi 30 décembre à 16:00');

    $this->patchJson("/api/appointments/{$accepted->ulid}/contact", ['outcome' => 'notified'])->assertOk();
    $this->patchJson("/api/appointments/{$cancelled->ulid}/contact", ['outcome' => 'notified'])->assertOk();
    $this->getJson('/api/appointments/contacts')->assertJsonCount(1, 'notices');
    $this->getJson('/api/appointments/contacts?date=2026-12-29')->assertJsonPath('reminders.0.todo', true); // prévenu, mais à rappeler la veille
});

it('laisse le cabinet écrire son rappel, en français et en arabe', function () {
    ($this->rdv)('2026-12-21 09:30');
    $this->putJson('/api/settings/reminder-message', ['fr' => 'x', 'ar' => null])->assertForbidden(); // réservé au titulaire
    $this->actingAs($this->c->doctor);
    $this->putJson('/api/settings/reminder-message', ['fr' => 'Venez demain', 'ar' => null])->assertJsonValidationErrors('fr');
    $this->putJson('/api/settings/reminder-message', ['fr' => '{prenom}, rendez-vous {date}. Apportez vos analyses & votre carnet.', 'ar' => null])->assertOk()
        ->assertJsonPath('settings.reminder_message.ar', null);
    $text = fn () => waText($this->getJson('/api/appointments/contacts')->json('reminders.0.whatsapp_url'));
    expect($text())->toBe('Samira, rendez-vous le lundi 21 décembre à 09:30. Apportez vos analyses & votre carnet.');
    $this->c->patient->update(['preferred_locale' => 'ar']);
    expect($text())->toContain('مرحبا Samira');
});

it('propose seulement l’appel pour un fixe ou un patient qui refuse WhatsApp', function () {
    ($this->rdv)('2026-12-21 09:30');
    $this->c->patient->update(['phone' => '0522000000']);
    $this->getJson('/api/appointments/contacts')->assertJsonPath('reminders.0.whatsapp_url', null);
    $this->c->patient->update(['phone' => '0612345678']);
    Consent::create(['patient_id' => $this->c->patient->id, 'type' => 'whatsapp', 'given_at' => now(), 'withdrawn_at' => now()]);
    $this->getJson('/api/appointments/contacts')->assertJsonPath('reminders.0.whatsapp_url', null)->assertJsonPath('reminders.0.whatsapp_refused', true);
});

it('n’envoie rien et ne prétend rien envoyer en mode gratuit', function () {
    ($this->rdv)('2026-12-19 09:00');
    $this->c->cabinet->update(['message_credit_balance' => 10]);
    $this->artisan('reminders:dispatch')->assertSuccessful();
    expect(MessageLog::withoutGlobalScopes()->count())->toBe(0);
    $this->getJson('/api/me')->assertJsonPath('messaging', 'manual');

    $rx = Prescription::create(['cabinet_id' => $this->c->cabinet->id, 'patient_id' => $this->c->patient->id, 'practitioner_id' => $this->c->practitioner->id,
        'issued_on' => today()->toDateString(), 'status' => 'issued', 'verification_code' => 'ABCDEFGHJKLM']);
    $url = $this->actingAs($this->c->doctor)->postJson("/api/prescriptions/{$rx->ulid}/send")->assertOk()->json('whatsapp_url');
    expect(waText($url))->toContain('Samira')->toContain('/o/')
        ->and($this->c->cabinet->fresh()->message_credit_balance)->toBe(10)->and(MessageLog::withoutGlobalScopes()->count())->toBe(0);
});

it('isole les cabinets et les rôles', function () {
    $a = ($this->rdv)('2026-12-21 09:30');
    $other = makeCabinet('beta');
    $this->actingAs($other->secretary);
    $this->getJson('/api/appointments/contacts')->assertOk()->assertJsonCount(0, 'reminders');
    $this->patchJson("/api/appointments/{$a->ulid}/contact", ['outcome' => 'confirmed'])->assertNotFound();

    app(CurrentCabinet::class)->set($this->c->cabinet);
    $this->c->secretary->unsetRelation('roles')->syncRoles(['nurse']);
    $this->actingAs($this->c->secretary->fresh());
    $this->getJson('/api/appointments/contacts')->assertOk();
    $this->patchJson("/api/appointments/{$a->ulid}/contact", ['outcome' => 'confirmed'])->assertForbidden();
});

it('suit l’heure légale du Maroc : UTC+1 jusqu’au 20 septembre 2026, UTC+0 ensuite', function () {
    $summer = ($this->rdv)('2026-09-10 09:30');
    $winter = ($this->rdv)('2026-12-21 09:30');
    expect($summer->starts_at->format('H:i'))->toBe('08:30')->and($winter->starts_at->format('H:i'))->toBe('09:30'); // stockés en UTC
    $text = fn ($a) => app(\App\Messaging\Messenger::class)->params($a->fresh('patient'), $this->c->cabinet)[1];
    expect($text($summer))->toBe('jeudi 10 septembre à 09:30')->and($text($winter))->toBe('lundi 21 décembre à 09:30');
});

<?php

use App\Models\Appointment;
use App\Models\AppointmentType;
use App\Models\Cabinet;
use App\Models\CabinetUser;
use App\Models\City;
use App\Models\Patient;
use App\Models\Practitioner;
use App\Models\User;
use App\Support\CurrentCabinet;
use Database\Seeders\ReferenceSeeder;
use Database\Seeders\RolesSeeder;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    $this->seed([ReferenceSeeder::class, RolesSeeder::class]);
    $this->a = makeCabinet('alpha');
    $this->b = makeCabinet('beta');
    app()->forgetScopedInstances();
});

it('refuse les requêtes non authentifiées', function () {
    $this->getJson('/api/me')->assertUnauthorized();
    $this->getJson('/api/patients')->assertUnauthorized();
});

it('ne montre que les patients du cabinet de l’utilisateur', function () {
    Sanctum::actingAs($this->a->doctor);
    $this->getJson('/api/patients')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.ulid', $this->a->patient->ulid);
});

it('renvoie 404 sur un patient d’un autre cabinet', function () {
    Sanctum::actingAs($this->a->doctor);
    $this->getJson('/api/patients/'.$this->b->patient->ulid)->assertNotFound();
    $this->getJson('/api/patients/'.$this->a->patient->ulid)->assertOk();
});

it('refuse de basculer vers un cabinet dont on n’est pas membre', function () {
    Sanctum::actingAs($this->a->doctor);
    $this->withHeader('X-Cabinet', $this->b->cabinet->ulid)->getJson('/api/me')->assertForbidden();
});

it('refuse un rendez-vous avec le patient d’un autre cabinet', function () {
    Sanctum::actingAs($this->a->secretary);
    $this->postJson('/api/appointments', [
        'patient' => $this->b->patient->ulid, 'practitioner' => $this->a->practitioner->ulid,
        'type' => $this->a->type->id, 'starts_at' => '2030-01-07 10:00:00',
    ])->assertNotFound();
});

it('interdit le médical au secrétariat mais l’autorise au médecin', function () {
    Sanctum::actingAs($this->a->secretary);
    $this->getJson('/api/consultations')->assertForbidden();
    $this->getJson('/api/stats')->assertForbidden();
    $this->getJson('/api/patients/'.$this->a->patient->ulid)->assertOk()->assertJsonPath('medical', null);

    Sanctum::actingAs($this->a->doctor);
    $this->getJson('/api/consultations')->assertOk();
    $this->getJson('/api/patients/'.$this->a->patient->ulid)->assertOk()->assertJsonStructure(['medical' => ['histories', 'consultations']]);
});

it('refuse deux rendez-vous qui se chevauchent pour le même praticien', function () {
    Sanctum::actingAs($this->a->secretary);
    $payload = ['patient' => $this->a->patient->ulid, 'practitioner' => $this->a->practitioner->ulid, 'type' => $this->a->type->id, 'starts_at' => '2030-01-07 10:00:00'];
    $this->postJson('/api/appointments', $payload)->assertCreated();
    $this->postJson('/api/appointments', ['starts_at' => '2030-01-07 10:10:00'] + $payload)->assertUnprocessable()->assertJsonValidationErrors('starts_at');
    expect(Appointment::withoutGlobalScopes()->count())->toBe(1);
});

it('n’accepte pas un rendez-vous d’un autre cabinet dans la mise à jour de statut', function () {
    app(CurrentCabinet::class)->set($this->b->cabinet);
    $rdv = Appointment::create(['practitioner_id' => $this->b->practitioner->id, 'patient_id' => $this->b->patient->id, 'appointment_type_id' => $this->b->type->id,
        'starts_at' => now(), 'ends_at' => now()->addMinutes(20), 'status' => 'confirmed', 'source' => 'desk']);
    app()->forgetScopedInstances();

    Sanctum::actingAs($this->a->secretary);
    $this->patchJson("/api/appointments/{$rdv->ulid}/status", ['status' => 'arrived'])->assertNotFound();
});

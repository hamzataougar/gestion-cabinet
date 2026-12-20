<?php

use App\Models\CabinetSetting;
use App\Models\Consultation;
use App\Models\Invoice;
use Database\Seeders\ReferenceSeeder;
use Database\Seeders\RolesSeeder;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    $this->seed([ReferenceSeeder::class, RolesSeeder::class]);
    $this->a = makeCabinet('alpha');
    CabinetSetting::create(['cabinet_id' => $this->a->cabinet->id, 'invoice_prefix' => 'F', 'invoice_next_number' => 7]);
    $this->b = makeCabinet('beta');
    app()->forgetScopedInstances();
});

it('mène une consultation jusqu’à la signature, puis la verrouille', function () {
    Sanctum::actingAs($this->a->doctor);
    $ulid = $this->postJson('/api/consultations', ['patient' => $this->a->patient->ulid, 'reason' => 'Toux'])->assertCreated()->json('ulid');
    $this->patchJson("/api/consultations/$ulid", ['diagnosis' => 'Bronchite', 'vitals' => ['weight_kg' => 70, 'systolic' => 120]])
        ->assertOk()->assertJsonPath('diagnosis', 'Bronchite')->assertJsonPath('vitals.weight_kg', 70);
    expect(Consultation::withoutGlobalScopes()->first()->getRawOriginal('diagnosis'))->not->toBe('Bronchite'); // chiffré en base
    $this->postJson("/api/consultations/$ulid/sign")->assertOk()->assertJsonPath('status', 'signed');
    $this->patchJson("/api/consultations/$ulid", ['diagnosis' => 'Autre'])->assertStatus(409);
});

it('interdit au secrétariat d’écrire dans le dossier médical', function () {
    Sanctum::actingAs($this->a->secretary);
    $this->postJson('/api/consultations', ['patient' => $this->a->patient->ulid])->assertForbidden();
    $this->postJson('/api/prescriptions', ['patient' => $this->a->patient->ulid, 'items' => [['label' => 'X']]])->assertForbidden();
});

it('émet une ordonnance vérifiable publiquement, sans exposer le nom du patient', function () {
    Sanctum::actingAs($this->a->doctor);
    $rx = $this->postJson('/api/prescriptions', ['patient' => $this->a->patient->ulid, 'items' => [['label' => 'Paracétamol 1 g', 'dosage' => '1 cp x 3']]])
        ->assertCreated()->json();
    $this->get("/api/prescriptions/{$rx['ulid']}/pdf")->assertOk()->assertHeader('content-type', 'application/pdf');
    $this->get('/v/'.$rx['verification_code'])->assertOk()->assertSee('Document authentique')->assertSee('Paracétamol')->assertDontSee('Patient alpha');
    $this->get('/v/ZZZZZZZZZZZZ')->assertNotFound();
});

it('n’imprime pas l’ordonnance d’un autre cabinet', function () {
    Sanctum::actingAs($this->b->doctor);
    $rx = $this->postJson('/api/prescriptions', ['patient' => $this->b->patient->ulid, 'items' => [['label' => 'X']]])->json('ulid');
    Sanctum::actingAs($this->a->doctor);
    $this->get("/api/prescriptions/$rx/pdf")->assertNotFound();
});

it('recalcule les montants côté serveur et numérote sans trou', function () {
    Sanctum::actingAs($this->a->secretary);
    $inv = $this->postJson('/api/invoices', [
        'patient' => $this->a->patient->ulid, 'discount_amount' => 50,
        'items' => [['label' => 'Consultation', 'unit_price' => 250, 'quantity' => 1], ['label' => 'ECG', 'unit_price' => 150, 'quantity' => 2, 'total' => 1]],
        'payment' => ['amount' => 100, 'method' => 'cash'],
    ])->assertCreated();
    $inv->assertJsonPath('subtotal', 550)->assertJsonPath('total', 500)->assertJsonPath('amount_paid', 100)->assertJsonPath('status', 'partially_paid');
    expect($inv->json('number'))->toEndWith('-00007');

    $ulid = $inv->json('ulid');
    $this->postJson("/api/invoices/$ulid/payments", ['amount' => 401, 'method' => 'card'])->assertStatus(422);
    $this->postJson("/api/invoices/$ulid/payments", ['amount' => 400, 'method' => 'card'])->assertOk()->assertJsonPath('status', 'paid');
    $this->postJson("/api/invoices/$ulid/cancel")->assertStatus(409);

    $second = $this->postJson('/api/invoices', ['patient' => $this->a->patient->ulid, 'items' => [['label' => 'C', 'unit_price' => 100]]])->json('number');
    expect($second)->toEndWith('-00008');
});

it('autorise le titulaire à facturer', function () {
    Sanctum::actingAs($this->a->doctor); // titulaire : a tous les droits
    $this->postJson('/api/invoices', ['patient' => $this->a->patient->ulid, 'items' => [['label' => 'C', 'unit_price' => 100]]])->assertCreated();
    expect(Invoice::withoutGlobalScopes()->count())->toBe(1);
});

it('émet certificats, demandes d’imagerie et d’analyses imprimables, avec la mention adaptée', function () {
    Sanctum::actingAs($this->a->doctor);
    $types = collect($this->getJson('/api/document-templates')->assertOk()->json())->pluck('type');
    expect($types)->toContain('certificate', 'sick_leave', 'referral_letter', 'imaging_request', 'lab_request');

    foreach (['certificate' => 'Certificat médical', 'imaging_request' => 'Demande d’imagerie', 'lab_request' => 'Demande d’analyses'] as $type => $title) {
        $ulid = $this->postJson('/api/documents', ['patient' => $this->a->patient->ulid, 'type' => $type, 'content' => '- Radiographie du thorax'])->assertCreated()->json('ulid');
        $this->get("/api/documents/$ulid/pdf")->assertOk()->assertHeader('content-type', 'application/pdf');
        $doc = App\Models\GeneratedDocument::withoutGlobalScopes()->where('ulid', $ulid)->first();
        expect($doc->getRawOriginal('content'))->not->toContain('thorax'); // chiffré en base
        $this->get("/v/$doc->verification_code")->assertOk()->assertSee($title)->assertDontSee('thorax');
        $html = view('pdf.document', ['document' => $doc, 'title' => $title, 'cabinet' => $this->a->cabinet, 'practitioner' => null, 'layout' => [], 'logo' => null, 'signature' => null, 'stamp' => null, 'qr' => '', 'verifyUrl' => ''])->render();
        expect(str_contains($html, 'à la demande de l’intéressé'))->toBe($type === 'certificate');
    }
    $this->postJson('/api/documents', ['patient' => $this->a->patient->ulid, 'type' => 'inconnu', 'content' => 'x'])->assertStatus(422);

    Sanctum::actingAs($this->a->secretary);
    $this->postJson('/api/documents', ['patient' => $this->a->patient->ulid, 'type' => 'lab_request', 'content' => 'x'])->assertForbidden();
});

<?php

use App\Jobs\SendMessage;
use App\Messaging\Gateway;
use App\Models\Appointment;
use App\Models\Consent;
use App\Models\CreditTransaction;
use App\Models\MessageLog;
use App\Models\MessageTemplate;
use App\Models\ReminderRule;
use App\Support\CurrentCabinet;
use Database\Seeders\ReferenceSeeder;
use Database\Seeders\RolesSeeder;
use Illuminate\Support\Facades\Queue;

/** Passerelle factice : garde les envois en mémoire. */
class FakeGateway implements Gateway
{
    public array $sent = [];

    public function name(): string
    {
        return 'fake';
    }

    public function sendTemplate(string $toIntl, string $templateName, string $locale, array $params, string $renderedBody): string
    {
        $this->sent[] = compact('toIntl', 'templateName', 'locale', 'renderedBody');

        return 'wamid.'.count($this->sent);
    }

    public function sendCode(string $toIntl, string $templateName, string $locale, string $code, string $renderedBody): string
    {
        return $this->sendTemplate($toIntl, $templateName, $locale, [$code], $renderedBody);
    }

    public function sendText(string $toIntl, string $body): string
    {
        $this->sent[] = compact('toIntl', 'body');

        return 'wamid.'.count($this->sent);
    }
}

beforeEach(function () {
    $this->seed([ReferenceSeeder::class, RolesSeeder::class]);
    $this->gateway = new FakeGateway;
    app()->instance(Gateway::class, $this->gateway);

    $this->c = makeCabinet('alpha');
    $this->c->cabinet->update(['message_credit_balance' => 2]);
    $this->c->patient->update(['phone' => '0612345678']);
    $this->c->type->update(['name_fr' => 'Suivi diabète']);
    MessageTemplate::create(['template_key' => 'appointment_reminder', 'channel' => 'whatsapp', 'locale' => 'fr',
        'body' => 'Bonjour {{1}}, rappel de votre rendez-vous le {{2}} au {{3}}.', 'provider_template_name' => 'rappel_fr']);
    ReminderRule::create(['channel' => 'whatsapp', 'minutes_before' => 1440, 'template_key' => 'appointment_reminder']);
    $this->appt = fn (string $in, array $extra = []) => Appointment::create($extra + ['cabinet_id' => $this->c->cabinet->id, 'practitioner_id' => $this->c->practitioner->id,
        'patient_id' => $this->c->patient->id, 'appointment_type_id' => $this->c->type->id, 'status' => 'confirmed', 'source' => 'desk',
        'starts_at' => now()->add($in), 'ends_at' => now()->add($in)->addMinutes(20)]);
    $this->tomorrow = ($this->appt)('20 hours');
    $this->tomorrow->forceFill(['created_at' => now()->subDays(3)])->save();
    app(CurrentCabinet::class)->set(null);
    app()->forgetScopedInstances();
});

function msgLogs()
{
    return MessageLog::withoutGlobalScopes();
}

it('envoie un rappel par rendez-vous, sans contenu médical, et débite un crédit', function () {
    $this->artisan('reminders:dispatch')->assertSuccessful();
    $this->artisan('reminders:dispatch')->assertSuccessful(); // idempotent

    expect(msgLogs()->count())->toBe(1)->and($this->gateway->sent)->toHaveCount(1);
    $msg = $this->gateway->sent[0];
    expect($msg['toIntl'])->toBe('212612345678')->and($msg['templateName'])->toBe('rappel_fr')
        ->and($msg['renderedBody'])->toContain('Patient', 'Cabinet alpha')->not->toContain('diabète');
    expect(msgLogs()->first()->status->value)->toBe('sent')->and($this->c->cabinet->fresh()->message_credit_balance)->toBe(1)
        ->and(CreditTransaction::withoutGlobalScopes()->where('type', 'usage')->sum('amount'))->toEqual(-1);
});

it('ne rappelle pas les RDV hors fenêtre, annulés, sans mobile ou si le patient s’y oppose', function () {
    ($this->appt)('3 days');
    ($this->appt)('22 hours', ['status' => 'cancelled']);
    app(CurrentCabinet::class)->set($this->c->cabinet);
    Consent::create(['patient_id' => $this->c->patient->id, 'type' => 'whatsapp', 'given_at' => now()->subYear(), 'withdrawn_at' => now()]);
    app(CurrentCabinet::class)->set(null);

    $this->artisan('reminders:dispatch');
    expect(msgLogs()->count())->toBe(0);

    Consent::withoutGlobalScopes()->delete();
    $this->c->patient->update(['phone' => '0522000000']); // fixe
    $this->artisan('reminders:dispatch');
    expect(msgLogs()->count())->toBe(0);
});

it('journalise un échec sans débit quand les crédits sont épuisés', function () {
    $this->c->cabinet->update(['message_credit_balance' => 0]);
    $this->artisan('reminders:dispatch');
    expect(msgLogs()->sole()->error)->toBe('Crédits insuffisants')->and($this->gateway->sent)->toBeEmpty()
        ->and($this->c->cabinet->fresh()->message_credit_balance)->toBe(0);
});

it('rembourse le crédit si le RDV est annulé avant l’envoi', function () {
    Queue::fake();
    $this->artisan('reminders:dispatch');
    $this->tomorrow->update(['status' => 'cancelled']);
    (new SendMessage(msgLogs()->sole()->id))->handle(app(Gateway::class), app(\App\Messaging\Messenger::class));

    expect(msgLogs()->sole()->status->value)->toBe('failed')->and($this->gateway->sent)->toBeEmpty()
        ->and($this->c->cabinet->fresh()->message_credit_balance)->toBe(2);
});

function webhook(array $value): array
{
    return ['object' => 'whatsapp_business_account', 'entry' => [['changes' => [['field' => 'messages', 'value' => $value]]]]];
}

it('suit les statuts de livraison et confirme le RDV quand le patient répond 1', function () {
    $this->tomorrow->update(['status' => 'pending']);
    $this->artisan('reminders:dispatch');
    $wamid = msgLogs()->sole()->provider_message_id;

    $this->postJson('/api/webhooks/whatsapp', webhook(['statuses' => [['id' => $wamid, 'status' => 'read', 'timestamp' => (string) time()]]]))->assertOk();
    $this->postJson('/api/webhooks/whatsapp', webhook(['statuses' => [['id' => $wamid, 'status' => 'delivered', 'timestamp' => (string) time()]]]))->assertOk();
    expect(msgLogs()->sole()->status->value)->toBe('read'); // pas de retour en arrière

    $reply = webhook(['messages' => [['from' => '212612345678', 'id' => 'wamid.in.1', 'type' => 'text', 'text' => ['body' => '1']]]]);
    $this->postJson('/api/webhooks/whatsapp', $reply)->assertOk();
    $this->postJson('/api/webhooks/whatsapp', $reply)->assertOk(); // renvoi Meta ignoré
    expect(Appointment::withoutGlobalScopes()->find($this->tomorrow->id)->status->value)->toBe('confirmed')
        ->and(msgLogs()->where('direction', 'inbound')->count())->toBe(1)
        ->and(end($this->gateway->sent)['body'])->toContain('confirmé');
});

it('annule le RDV quand le patient répond 2 en arabe', function () {
    $this->artisan('reminders:dispatch');
    $this->postJson('/api/webhooks/whatsapp', webhook(['messages' => [['from' => '212612345678', 'id' => 'wamid.in.2', 'type' => 'text', 'text' => ['body' => 'لا']]]]))->assertOk();
    $a = Appointment::withoutGlobalScopes()->find($this->tomorrow->id);
    expect($a->status->value)->toBe('cancelled')->and($a->cancelled_by->value)->toBe('patient');
});

it('refuse un webhook non signé en production et vérifie l’abonnement', function () {
    config(['services.whatsapp.driver' => 'cloud', 'services.whatsapp.app_secret' => 's3cret', 'services.whatsapp.verify_token' => 'tok']);
    $this->postJson('/api/webhooks/whatsapp', webhook([]))->assertForbidden();
    $body = json_encode(webhook([]));
    $this->call('POST', '/api/webhooks/whatsapp', [], [], [], ['CONTENT_TYPE' => 'application/json',
        'HTTP_X_HUB_SIGNATURE_256' => 'sha256='.hash_hmac('sha256', $body, 's3cret')], $body)->assertOk();
    $this->get('/api/webhooks/whatsapp?hub_mode=subscribe&hub_verify_token=tok&hub_challenge=42')->assertOk()->assertSee('42');
    $this->get('/api/webhooks/whatsapp?hub_mode=subscribe&hub_verify_token=x&hub_challenge=42')->assertForbidden();
});

it('envoie l’ordonnance au patient par un lien signé qui expire au bout de 7 jours', function () {
    $rx = \App\Models\Prescription::create(['cabinet_id' => $this->c->cabinet->id, 'patient_id' => $this->c->patient->id, 'practitioner_id' => $this->c->practitioner->id,
        'issued_on' => today()->toDateString(), 'status' => 'issued', 'verification_code' => 'ABCDEFGHJKLM']);

    $this->actingAs($this->c->secretary)->postJson("/api/prescriptions/{$rx->ulid}/send")->assertForbidden(); // réservé au médecin
    $this->actingAs($this->c->doctor)->postJson("/api/prescriptions/{$rx->ulid}/send")->assertStatus(202)->assertJson(['sent_to' => '0612345678']);

    $sent = collect($this->gateway->sent)->last();
    expect($sent['templateName'])->toBe('prescription_ready_fr')
        ->and($sent['renderedBody'])->toContain('Bonjour Patient')->toContain('Cabinet alpha')->not->toContain('Paracétamol');
    preg_match('#https?://[^/]+(/o/\S+)#', $sent['renderedBody'], $m);
    $path = rtrim($m[1], ' )');
    expect($this->c->cabinet->fresh()->message_credit_balance)->toBe(1);

    auth()->forgetGuards();
    $this->get($path)->assertOk()->assertHeader('content-type', 'application/pdf');
    $this->get(str_replace('ABCDEFGHJKLM', 'ABCDEFGHJKLN', $path))->assertForbidden(); // lien modifié
    $this->travel(8)->days();
    $this->get($path)->assertForbidden(); // expiré
});

it('refuse l’envoi sans mobile ou sans crédit', function () {
    $rx = \App\Models\Prescription::create(['cabinet_id' => $this->c->cabinet->id, 'patient_id' => $this->c->patient->id, 'practitioner_id' => $this->c->practitioner->id,
        'issued_on' => today()->toDateString(), 'status' => 'issued', 'verification_code' => 'MLKJHGFEDCBA']);
    $this->c->cabinet->update(['message_credit_balance' => 0]);
    $this->actingAs($this->c->doctor)->postJson("/api/prescriptions/{$rx->ulid}/send")->assertStatus(422)->assertJsonPath('errors.prescription.0', fn ($m) => str_contains($m, 'Crédits'));
    $this->c->patient->update(['phone' => '0522000000']);
    $this->postJson("/api/prescriptions/{$rx->ulid}/send")->assertStatus(422)->assertJsonPath('errors.prescription.0', 'Le patient n’a pas de numéro de mobile.');
});

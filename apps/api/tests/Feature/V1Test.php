<?php

use App\Messaging\Messenger;
use App\Models\Act;
use App\Models\Appointment;
use App\Models\CabinetUser;
use App\Models\Document;
use App\Models\Insurer;
use App\Models\MessageLog;
use App\Models\Patient;
use App\Models\PhoneVerification;
use App\Models\Practitioner;
use App\Models\User;
use App\Support\CurrentCabinet;
use App\Support\Tz;
use Database\Seeders\ReferenceSeeder;
use Database\Seeders\RolesSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    Cache::flush();
    Storage::fake('local');
    $this->seed([ReferenceSeeder::class, RolesSeeder::class]);
    $this->a = makeCabinet('alpha');
    $this->b = makeCabinet('beta');
    app()->forgetScopedInstances();
    $this->purl = "/api/patients/{$this->a->patient->ulid}";
});

function rdv(object $c, string $when, array $extra = []): Appointment
{
    app(CurrentCabinet::class)->set($c->cabinet);
    $start = \Carbon\CarbonImmutable::parse($when, 'Africa/Casablanca')->utc();

    return Appointment::create($extra + ['practitioner_id' => $c->practitioner->id, 'patient_id' => $c->patient->id, 'appointment_type_id' => $c->type->id,
        'starts_at' => $start, 'ends_at' => $start->addMinutes(20), 'status' => 'confirmed', 'source' => 'desk']);
}

function pdfFile(string $name = 'bilan.pdf'): UploadedFile
{
    return UploadedFile::fake()->createWithContent($name, "%PDF-1.4\n1 0 obj<<>>endobj\ntrailer<<>>\n%%EOF");
}

// ---------- Patients ----------

it('modifie un patient, sa couverture et son accord WhatsApp', function () {
    Sanctum::actingAs($this->a->secretary);
    $cnss = Insurer::value('id');
    $this->getJson('/api/patients/options')->assertOk()->assertJsonStructure(['insurers', 'cities']);
    $this->patchJson($this->purl, ['last_name' => 'Bennis', 'cin' => 'be 123456', 'phone' => '+212 6 12 34 56 78', 'blood_group' => 'A+', 'whatsapp_opt_in' => false,
        'insurance' => ['insurer_id' => $cnss, 'membership_number' => '123456789', 'relation' => 'spouse', 'insured_name' => 'Karim']])
        ->assertOk()->assertJsonPath('phone', '0612345678')->assertJsonPath('insurances.0.membership_number', '123456789')
        ->assertJsonPath('insurances.0.insured_name', 'Karim')->assertJsonPath('whatsapp_opt_in', false)->assertJsonPath('medical', null);
    expect(Patient::withoutGlobalScopes()->find($this->a->patient->id)->blood_group)->toBeNull(); // donnée médicale
    $this->getJson('/api/patients?search=BE123456')->assertJsonCount(1, 'data');

    $this->patchJson($this->purl, ['insurance' => null, 'whatsapp_opt_in' => true])->assertOk()->assertJsonCount(0, 'insurances')->assertJsonPath('whatsapp_opt_in', true);
    $this->patchJson($this->purl, ['first_name' => '', 'birth_date' => '2999-01-01'])->assertJsonValidationErrors(['first_name', 'birth_date']);
    $this->patchJson("/api/patients/{$this->b->patient->ulid}", ['last_name' => 'X'])->assertNotFound();
});

it('archive et restaure un dossier sans réutiliser son numéro', function () {
    $rdv = rdv($this->a, Tz::now()->addDays(2)->format('Y-m-d').' 10:00');
    Sanctum::actingAs($this->a->secretary);
    $this->deleteJson($this->purl)->assertStatus(422);
    $this->patchJson("/api/appointments/{$rdv->ulid}/status", ['status' => 'cancelled'])->assertOk();
    $this->deleteJson($this->purl)->assertNoContent();
    $this->getJson('/api/patients')->assertJsonCount(0, 'data');
    $this->getJson('/api/patients?archived=1')->assertJsonCount(1, 'data');
    $this->getJson($this->purl)->assertOk()->assertJsonPath('ulid', $this->a->patient->ulid);
    $this->postJson('/api/patients', ['first_name' => 'N', 'last_name' => 'O'])->assertCreated()->assertJsonPath('file_number', 'P00002');
    $this->postJson("{$this->purl}/restore")->assertOk()->assertJsonPath('archived_at', null);
    $this->postJson("/api/patients/{$this->b->patient->ulid}/restore")->assertNotFound();
});

// ---------- Rendez-vous ----------

it('déplace un rendez-vous, refuse un créneau pris et libère le rappel', function () {
    $day = Tz::now()->addDays(2)->format('Y-m-d');
    $x = rdv($this->a, "$day 10:00");
    rdv($this->a, "$day 11:00");
    MessageLog::create(['cabinet_id' => $this->a->cabinet->id, 'direction' => 'outbound', 'channel' => 'whatsapp', 'provider' => 'log', 'recipient' => '0612345678',
        'template_key' => 'appointment_reminder', 'appointment_id' => $x->id, 'status' => 'sent']);
    Sanctum::actingAs($this->a->secretary);
    $this->patchJson("/api/appointments/{$x->ulid}", ['starts_at' => "$day 11:10"])->assertJsonValidationErrors('starts_at');
    $this->patchJson("/api/appointments/{$x->ulid}", ['starts_at' => "$day 10:10"])->assertOk(); // chevauche seulement sa propre place
    expect(MessageLog::withoutGlobalScopes()->value('appointment_id'))->toBeNull();

    $this->patchJson("/api/appointments/{$x->ulid}", ['practitioner' => $this->b->practitioner->ulid])->assertNotFound();
    $x->update(['status' => 'done']);
    $this->patchJson("/api/appointments/{$x->ulid}", ['starts_at' => "$day 16:00"])->assertStatus(422);
});

// ---------- Pièces jointes ----------

it('chiffre les pièces jointes ; le secrétariat dépose sans pouvoir ouvrir', function () {
    Sanctum::actingAs($this->a->secretary);
    $ulid = $this->post("{$this->purl}/files", ['file' => pdfFile(), 'type' => 'lab_result'], ['Accept' => 'application/json'])->assertCreated()->assertJsonPath('title', 'bilan')->json('ulid');
    $doc = Document::withoutGlobalScopes()->sole();
    expect(Storage::disk('local')->get($doc->path))->not->toContain('%PDF');
    $this->getJson("/api/files/$ulid")->assertForbidden();
    $this->deleteJson("/api/files/$ulid")->assertForbidden();

    Sanctum::actingAs($this->a->doctor);
    $this->getJson($this->purl)->assertJsonPath('medical.files.0.ulid', $ulid);
    $res = $this->get("/api/files/$ulid")->assertOk()->assertHeader('Content-Type', 'application/pdf')->assertHeader('X-Content-Type-Options', 'nosniff');
    expect($res->getContent())->toStartWith('%PDF');
    Sanctum::actingAs($this->b->doctor);
    $this->getJson("/api/files/$ulid")->assertNotFound();
    Sanctum::actingAs($this->a->doctor);
    $this->deleteJson("/api/files/$ulid")->assertNoContent();
    $this->getJson("/api/files/$ulid")->assertNotFound();
});

it('refuse un fichier déguisé', function () {
    Sanctum::actingAs($this->a->doctor);
    $tmp = tempnam(sys_get_temp_dir(), 'x'); // un vrai fichier : les faux de Laravel déduisent le type de leur nom
    file_put_contents($tmp, '<!doctype html><html><body><script>alert(1)</script></body></html>');
    $this->post("{$this->purl}/files", ['file' => new UploadedFile($tmp, 'radio.pdf', 'application/pdf', null, true), 'type' => 'imaging'], ['Accept' => 'application/json'])
        ->assertJsonValidationErrors('file');
});

// ---------- Catalogues et image du cabinet ----------

it('gère les actes et les modèles d’ordonnance', function () {
    Sanctum::actingAs($this->a->doctor);
    $this->postJson('/api/settings/acts', ['name' => 'ECG', 'price' => 200, 'is_active' => true])->assertOk()->assertJsonPath('acts.0.name', 'ECG');
    $act = Act::withoutGlobalScopes()->sole();
    $this->patchJson("/api/settings/acts/{$act->id}", ['name' => 'ECG', 'price' => 250, 'is_active' => false])->assertOk()->assertJsonPath('acts.0.is_active', false);

    $items = [['drug_label' => 'Doliprane 1 g', 'dosage' => '1 cp x 3/j', 'duration_days' => 5]];
    $id = $this->postJson('/api/prescription-templates', ['name' => 'Fièvre', 'items' => $items])->assertCreated()->json('0.id');
    $this->patchJson("/api/prescription-templates/$id", ['name' => 'Fièvre adulte', 'items' => $items])->assertOk()->assertJsonPath('0.name', 'Fièvre adulte');
    Sanctum::actingAs($this->b->doctor);
    $this->patchJson("/api/settings/acts/{$act->id}", ['name' => 'X', 'price' => 1, 'is_active' => true])->assertNotFound();
    $this->deleteJson("/api/prescription-templates/$id")->assertNotFound();
    Sanctum::actingAs($this->a->secretary);
    $this->postJson('/api/prescription-templates', ['name' => 'X', 'items' => $items])->assertForbidden();
    Sanctum::actingAs($this->a->doctor);
    $this->deleteJson("/api/prescription-templates/$id")->assertOk()->assertExactJson([]);
});

it('imprime le logo, la signature et le cachet sur l’ordonnance', function () {
    Sanctum::actingAs($this->a->doctor);
    $base = "/api/settings/practitioners/{$this->a->practitioner->ulid}/images";
    foreach (['/api/settings/logo' => 400, "$base/signature" => 800, "$base/stamp" => 900] as $url => $h) {
        $this->post($url, ['image' => UploadedFile::fake()->image('i.png', 1600, $h)], ['Accept' => 'application/json'])->assertOk();
    }
    $this->putJson('/api/settings/layout', ['header' => 'Médecine générale', 'footer' => 'Sur rendez-vous'])->assertOk()->assertJsonPath('settings.prescription_layout.footer', 'Sur rendez-vous');
    $path = Practitioner::withoutGlobalScopes()->find($this->a->practitioner->id)->signature_path;
    [$w, $h] = getimagesizefromstring(\App\Support\EncryptedFile::get('local', $path));
    expect([$w, $h])->toBe([700, 350]);

    $rx = $this->postJson('/api/prescriptions', ['patient' => $this->a->patient->ulid, 'items' => [['label' => 'Doliprane', 'dosage' => '1 cp']]])->assertCreated()->json('ulid');
    $pdf = $this->get("/api/prescriptions/$rx/pdf")->assertOk()->getContent();
    expect(substr_count($pdf, '/Subtype /Image'))->toBeGreaterThanOrEqual(4); // QR, logo, signature, cachet

    $this->deleteJson("$base/signature")->assertOk()->assertJsonPath('practitioners.0.signature', null);
    Storage::disk('local')->assertMissing($path);
    Sanctum::actingAs($this->b->doctor);
    $this->deleteJson("$base/stamp")->assertNotFound();
});

// ---------- Double authentification ----------

it('ferme l’application tant que la double authentification exigée n’est pas active', function () {
    Sanctum::actingAs($this->a->doctor);
    $this->putJson('/api/settings/security', ['require_two_factor' => true])->assertStatus(422);
    $this->a->doctor->forceFill(['two_factor_confirmed_at' => now()])->save();
    $this->putJson('/api/settings/security', ['require_two_factor' => true])->assertOk()->assertJsonPath('settings.require_two_factor', true);
    $this->getJson('/api/patients')->assertOk();
    $this->deleteJson('/api/account/two-factor', ['password' => 'password'])->assertStatus(422);

    Sanctum::actingAs($this->a->secretary);
    $this->getJson('/api/patients')->assertForbidden()->assertJsonPath('code', 'two_factor_required');
    $this->getJson('/api/me')->assertOk()->assertJsonPath('user.two_factor_required', true);
    $this->postJson('/api/account/two-factor', ['password' => 'password'])->assertOk();

    Sanctum::actingAs($this->b->secretary); // réglage propre à chaque cabinet
    $this->getJson('/api/patients')->assertOk();
    config(['app.require_two_factor' => true]);
    $this->getJson('/api/patients')->assertForbidden();
});

it('laisse l’équipe de la plateforme activer sa double authentification sans cabinet', function () {
    config(['app.require_two_factor' => true]);
    $admin = User::create(['first_name' => 'A', 'last_name' => 'B', 'email' => 'admin@t.test', 'password' => 'password']);
    $admin->forceFill(['is_platform_admin' => true])->save();
    Sanctum::actingAs($admin);
    $this->getJson('/api/admin/overview')->assertForbidden()->assertJsonPath('code', 'two_factor_required');
    $this->postJson('/api/account/two-factor', ['password' => 'password'])->assertOk()->assertJsonStructure(['qr', 'secret']);
    $admin->forceFill(['two_factor_confirmed_at' => now()])->save();
    $this->getJson('/api/admin/overview')->assertOk();
});

it('ne connecte pas par une invitation un compte protégé par la double authentification', function () {
    $this->a->secretary->forceFill(['two_factor_confirmed_at' => now()])->save();
    \App\Models\Invitation::create(['cabinet_id' => $this->b->cabinet->id, 'email' => 'sec@alpha.test', 'role' => 'secretary', 'token_hash' => hash('sha256', 'jeton'),
        'invited_by' => $this->b->doctor->id, 'expires_at' => now()->addDay()]);
    $this->postJson('/api/invitations/jeton/accept', ['password' => 'password'])->assertOk()->assertJsonPath('login_required', true);
    $this->assertGuest('web');
});

// ---------- Plusieurs cabinets ----------

it('change de cabinet par l’en-tête ou l’adresse', function () {
    app(CurrentCabinet::class)->set($this->b->cabinet);
    CabinetUser::create(['cabinet_id' => $this->b->cabinet->id, 'user_id' => $this->a->doctor->id, 'status' => 'active']);
    $this->a->doctor->assignRole('practitioner');
    app()->forgetScopedInstances();
    Sanctum::actingAs(User::find($this->a->doctor->id));
    $this->getJson('/api/me')->assertJsonCount(2, 'cabinets')->assertJsonPath('cabinet.name', 'Cabinet alpha');
    $this->getJson("/api/patients/{$this->b->patient->ulid}?cabinet={$this->b->cabinet->ulid}")->assertOk();
    $this->getJson('/api/settings', ['X-Cabinet' => $this->b->cabinet->ulid])->assertForbidden(); // médecin ici, pas titulaire
    Sanctum::actingAs($this->a->secretary);
    $this->getJson("/api/patients?cabinet={$this->b->cabinet->ulid}")->assertForbidden();
});

// ---------- Journal et export ----------

it('montre au titulaire qui a ouvert un dossier', function () {
    Sanctum::actingAs($this->a->secretary);
    $this->getJson($this->purl)->assertOk();
    $this->getJson('/api/audit-logs')->assertForbidden();
    $this->postJson('/api/auth/login', ['email' => 'sec@alpha.test', 'password' => 'faux']);
    Sanctum::actingAs($this->a->doctor);
    $this->getJson("/api/audit-logs?patient={$this->a->patient->ulid}&action=view")->assertOk()->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.user', 'Sec alpha')->assertJsonPath('data.0.patient.name', 'Patient alpha');
    $this->getJson('/api/audit-logs?action=login_failed')->assertJsonCount(1, 'data');
    $this->getJson('/api/audit-logs?to=2020-01-01')->assertJsonCount(0, 'data');
    Sanctum::actingAs($this->b->doctor);
    $this->getJson('/api/audit-logs')->assertJsonCount(0, 'data');
    $this->getJson("/api/audit-logs?patient={$this->a->patient->ulid}")->assertNotFound();
});

/** Contenu de l'archive téléchargée. */
function unzip($res): array
{
    $zip = new ZipArchive;
    $zip->open($res->baseResponse->getFile()->getPathname());
    $out = [];
    for ($i = 0; $i < $zip->numFiles; $i++) {
        $out[$zip->getNameIndex($i)] = $zip->getFromIndex($i);
    }

    return $out;
}

it('exporte les données du cabinet, et seulement les siennes', function () {
    Sanctum::actingAs($this->a->doctor);
    $this->patchJson($this->purl, ['notes' => '=HYPERLINK("http://x")'])->assertOk();
    rdv($this->a, '2026-01-10 10:00');
    $this->post("{$this->purl}/files", ['file' => pdfFile(), 'type' => 'lab_result'], ['Accept' => 'application/json'])->assertCreated();
    $this->postJson('/api/export', ['password' => 'faux'])->assertJsonValidationErrors('password');
    $files = unzip($this->postJson('/api/export', ['password' => 'password'])->assertOk());
    expect($files)->toHaveKeys(['patients.csv', 'rendez-vous.csv', 'consultations.csv', 'ordonnances.csv', 'factures.csv', 'paiements.csv', 'LISEZ-MOI.txt'])
        ->and($files['patients.csv'])->toStartWith("\xEF\xBB\xBF")->toContain("'=HYPERLINK")->not->toContain('beta')
        ->and($files['rendez-vous.csv'])->toContain('Consultation')
        ->and(collect($files)->first(fn ($c, $n) => str_starts_with($n, 'pieces-jointes/P00001/')))->toStartWith('%PDF');
    expect(DB::table('audit_logs')->where('action', 'export')->count())->toBe(1);

    expect(unzip($this->postJson("{$this->purl}/export")->assertOk())['patients.csv'])->toContain('alpha');
    Sanctum::actingAs($this->a->secretary);
    $this->postJson('/api/export', ['password' => 'password'])->assertForbidden();
});

// ---------- Code de réservation ----------

it('réserve avec un numéro vérifié, une seule fois par code', function () {
    config(['app.booking_phone_verification' => true]);
    publishSite($this->b, 'beta.tabibpro.test', ['requires_confirmation' => false]);
    app()->forgetScopedInstances();
    $day = Tz::now()->addDays(3)->toDateString();
    $url = pub('beta.tabibpro.test');
    $gateway = new class extends \App\Messaging\LogGateway
    {
        public ?string $code = null;

        public function sendCode(string $toIntl, string $templateName, string $locale, string $code, string $renderedBody): string
        {
            $this->code = $code;

            return 'x';
        }
    };
    app()->instance(\App\Messaging\Gateway::class, $gateway);

    $this->getJson("$url/site")->assertJsonPath('booking.verify_phone', true);
    $this->postJson("$url/bookings", booking($this->b, $day))->assertJsonValidationErrors('code');
    $this->postJson("$url/verifications", ['phone' => '0522112233'])->assertJsonValidationErrors('phone'); // fixe
    $this->postJson("$url/verifications", ['phone' => '06 12 34 56 78'])->assertOk()->assertJsonMissing(['dev_code' => $gateway->code]);
    $this->postJson("$url/verifications", ['phone' => '+212612345678'])->assertStatus(429);
    $wrong = $gateway->code === '111111' ? '222222' : '111111';
    $this->postJson("$url/bookings", booking($this->b, $day, ['code' => $wrong]))->assertJsonValidationErrors('code');
    $this->postJson("$url/bookings", booking($this->b, $day, ['code' => $gateway->code, 'phone' => '0699999999']))->assertJsonValidationErrors('code');
    $this->postJson("$url/bookings", booking($this->b, $day, ['code' => $gateway->code, 'time' => '20:00']))->assertJsonValidationErrors('time');
    $this->postJson("$url/bookings", booking($this->b, $day, ['code' => $gateway->code]))->assertCreated()->assertJsonPath('status', 'confirmed');
    expect(Appointment::withoutGlobalScopes()->sole()->phone_verified)->toBeTrue()
        ->and(PhoneVerification::sole()->verified_at)->not->toBeNull();
});

it('bloque un code après cinq erreurs', function () {
    config(['app.booking_phone_verification' => true]);
    PhoneVerification::create(['phone' => '0612345678', 'code_hash' => hash_hmac('sha256', '0612345678|123456', config('app.key')), 'attempts' => 0, 'expires_at' => now()->addMinutes(5)]);
    foreach (range(1, 5) as $i) {
        expect(fn () => \App\Support\PhoneCode::check('0612345678', '000000'))->toThrow(\Illuminate\Validation\ValidationException::class, 'incorrect');
    }
    expect(fn () => \App\Support\PhoneCode::check('0612345678', '123456'))->toThrow(\Illuminate\Validation\ValidationException::class, 'expiré');
});

it('accepte une demande sans code, toujours à confirmer par le cabinet', function () {
    config(['app.booking_phone_verification' => true]);
    publishSite($this->b, 'beta.tabibpro.test', ['requires_confirmation' => false]);
    app()->forgetScopedInstances();
    $this->postJson(pub('beta.tabibpro.test').'/bookings', booking($this->b, Tz::now()->addDays(3)->toDateString(), ['unverified' => true]))
        ->assertCreated()->assertJsonPath('status', 'pending');
    Sanctum::actingAs($this->b->secretary);
    $this->getJson('/api/appointments/pending')->assertJsonPath('0.phone_verified', false);
});

it('accepte la date du jour marocaine même quand il est encore la veille en UTC', function () {
    $this->travelTo(\Carbon\CarbonImmutable::parse('2026-06-10 23:30', 'UTC')); // 00:30 le 11 juin à Casablanca (UTC+1 avant le 20/09/2026)
    Sanctum::actingAs($this->a->doctor);
    $this->post("{$this->purl}/files", ['file' => pdfFile(), 'type' => 'imaging', 'document_date' => '2026-06-11'], ['Accept' => 'application/json'])->assertCreated();
    $this->patchJson($this->purl, ['birth_date' => '2026-06-11'])->assertOk();
    $this->patchJson($this->purl, ['birth_date' => '2026-06-12'])->assertJsonValidationErrors(['birth_date']);
});

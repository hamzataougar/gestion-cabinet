<?php

use Database\Seeders\ReferenceSeeder;
use Database\Seeders\RolesSeeder;
use Illuminate\Support\Facades\Cache;
use PragmaRX\Google2FA\Google2FA;

beforeEach(function () {
    $this->seed([ReferenceSeeder::class, RolesSeeder::class]);
    $this->a = makeCabinet('alpha');
    app()->forgetScopedInstances();
    // Requêtes « navigateur » : session par cookie, comme l'application.
    $this->withHeaders(['Referer' => 'http://app.tabibpro.localhost/', 'Origin' => 'http://app.tabibpro.localhost']);
});

function login2fa($t, string $email = 'doc@alpha.test', string $password = 'password')
{
    return $t->postJson('/api/auth/login', ['email' => $email, 'password' => $password]);
}

it('active la double authentification, puis l’exige à la connexion', function () {
    login2fa($this)->assertNoContent();

    $this->postJson('/api/account/two-factor', ['password' => 'mauvais'])->assertStatus(422);
    $setup = $this->postJson('/api/account/two-factor', ['password' => 'password'])->assertOk()->json();
    expect($setup['qr'])->toStartWith('data:image/svg+xml;base64,');
    $secret = str_replace(' ', '', $setup['secret']);
    $g = new Google2FA;

    $this->postJson('/api/account/two-factor/confirm', ['code' => '000000'])->assertStatus(422);
    $codes = $this->postJson('/api/account/two-factor/confirm', ['code' => $g->getCurrentOtp($secret)])->assertOk()->json('recovery_codes');
    expect($codes)->toHaveCount(8);
    expect($this->a->doctor->fresh()->getRawOriginal('two_factor_secret'))->not->toContain($secret); // chiffré en base

    $this->postJson('/api/auth/logout')->assertNoContent();
    $this->flushSession();
    app('auth')->forgetGuards();

    login2fa($this)->assertOk()->assertJson(['two_factor' => true]);
    $this->getJson('/api/me')->assertUnauthorized(); // pas encore connecté
    $this->postJson('/api/auth/two-factor-challenge', ['code' => '123456'])->assertStatus(422);
    Cache::flush(); // le code courant a pu être consommé à la confirmation (anti-rejeu)
    $this->travel(31)->seconds();
    $this->postJson('/api/auth/two-factor-challenge', ['code' => $g->getCurrentOtp($secret)])->assertNoContent();
    $this->getJson('/api/me')->assertOk()->assertJsonPath('user.two_factor_enabled', true);
});

it('accepte un code de secours une seule fois', function () {
    $this->a->doctor->forceFill(['two_factor_secret' => (new Google2FA)->generateSecretKey(32), 'two_factor_confirmed_at' => now(),
        'two_factor_recovery_codes' => json_encode(['abcde-fghij', 'klmno-pqrst'])])->save();

    login2fa($this)->assertOk()->assertJson(['two_factor' => true]);
    $this->postJson('/api/auth/two-factor-challenge', ['recovery_code' => 'ABCDE-FGHIJ'])->assertNoContent();
    $this->postJson('/api/auth/logout');
    $this->flushSession();
    app('auth')->forgetGuards();

    login2fa($this)->assertOk();
    $this->postJson('/api/auth/two-factor-challenge', ['recovery_code' => 'abcde-fghij'])->assertStatus(422);
    expect(json_decode($this->a->doctor->fresh()->two_factor_recovery_codes))->toBe(['klmno-pqrst']);
});

it('refuse l’étape 2 sans étape 1 et journalise les échecs', function () {
    $this->postJson('/api/auth/two-factor-challenge', ['code' => '123456'])->assertStatus(422);
    login2fa($this, 'doc@alpha.test', 'faux')->assertStatus(422);
    expect(\DB::table('audit_logs')->where('action', 'login_failed')->count())->toBe(1);
});

it('change le mot de passe avec l’ancien', function () {
    login2fa($this)->assertNoContent();
    $this->putJson('/api/account/password', ['password' => 'faux', 'new_password' => 'Nouveau2026x', 'new_password_confirmation' => 'Nouveau2026x'])->assertStatus(422);
    $this->putJson('/api/account/password', ['password' => 'password', 'new_password' => 'court', 'new_password_confirmation' => 'court'])->assertStatus(422);
    $this->putJson('/api/account/password', ['password' => 'password', 'new_password' => 'Nouveau2026x', 'new_password_confirmation' => 'Nouveau2026x'])->assertNoContent();
    expect(\Hash::check('Nouveau2026x', $this->a->doctor->fresh()->password))->toBeTrue();
});

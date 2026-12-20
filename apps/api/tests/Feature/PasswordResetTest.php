<?php

use App\Mail\ResetPasswordMail;
use Database\Seeders\ReferenceSeeder;
use Database\Seeders\RolesSeeder;
use Illuminate\Support\Facades\Mail;

beforeEach(function () {
    $this->seed([ReferenceSeeder::class, RolesSeeder::class]);
    $this->a = makeCabinet('alpha');
    app()->forgetScopedInstances();
    $this->withHeaders(['Referer' => 'http://app.tabibpro.localhost/', 'Origin' => 'http://app.tabibpro.localhost']);
    Mail::fake();
});

it('envoie un lien et permet de choisir un nouveau mot de passe une seule fois', function () {
    $this->postJson('/api/auth/forgot-password', ['email' => 'DOC@alpha.test'])->assertNoContent();

    $url = null;
    Mail::assertSent(ResetPasswordMail::class, function ($m) use (&$url) {
        $url = $m->url;

        return $m->hasTo('doc@alpha.test');
    });
    expect($url)->toStartWith('http://app.tabibpro.localhost/mot-de-passe/');
    $token = basename(parse_url($url, PHP_URL_PATH));

    $body = ['token' => $token, 'email' => 'doc@alpha.test', 'password' => 'NouveauMdp2026', 'password_confirmation' => 'NouveauMdp2026'];
    $this->postJson('/api/auth/reset-password', [...$body, 'password' => 'court', 'password_confirmation' => 'court'])->assertStatus(422);
    $this->postJson('/api/auth/reset-password', $body)->assertNoContent();
    $this->postJson('/api/auth/reset-password', $body)->assertStatus(422); // lien à usage unique

    $this->postJson('/api/auth/login', ['email' => 'doc@alpha.test', 'password' => 'password'])->assertStatus(422);
    $this->postJson('/api/auth/login', ['email' => 'doc@alpha.test', 'password' => 'NouveauMdp2026'])->assertNoContent();
});

it('répond pareil pour un email inconnu, sans rien envoyer', function () {
    $this->postJson('/api/auth/forgot-password', ['email' => 'inconnu@nulle-part.test'])->assertNoContent();
    Mail::assertNothingSent();
});

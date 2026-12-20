<?php

use Database\Seeders\ReferenceSeeder;
use Database\Seeders\RolesSeeder;

beforeEach(function () {
    $this->seed([ReferenceSeeder::class, RolesSeeder::class]);
    makeCabinet('alpha');
    app()->forgetScopedInstances();
    $this->withHeaders(['Referer' => 'http://app.tabibpro.localhost/', 'Origin' => 'http://app.tabibpro.localhost']);
});

it('bloque le forçage d’un compte sans bloquer les collègues derrière la même IP', function () {
    foreach (range(1, 5) as $_) {
        $this->postJson('/api/auth/login', ['email' => 'doc@alpha.test', 'password' => 'faux'])->assertStatus(422);
    }
    $this->postJson('/api/auth/login', ['email' => 'doc@alpha.test', 'password' => 'password'])->assertStatus(429);

    // même IP, autre compte, et les autres routes publiques ne partagent pas le compteur
    $this->postJson('/api/auth/login', ['email' => 'sec@alpha.test', 'password' => 'password'])->assertNoContent();
    $this->postJson('/api/auth/forgot-password', ['email' => 'sec@alpha.test'])->assertNoContent();
});

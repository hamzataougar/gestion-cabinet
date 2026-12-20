<?php

use App\Mail\InvitationMail;
use App\Models\User;
use Database\Seeders\ReferenceSeeder;
use Database\Seeders\RolesSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

beforeEach(function () {
    $this->seed([ReferenceSeeder::class, RolesSeeder::class]);
    $this->a = makeCabinet('alpha');
    app(\App\Support\CurrentCabinet::class)->set(null);
    app()->forgetScopedInstances();
    $this->admin = User::create(['first_name' => 'Équipe', 'last_name' => 'Tabib', 'email' => 'admin@tabibpro.test', 'password' => 'password', 'is_platform_admin' => true]);
    $this->withHeaders(['Referer' => 'http://app.tabibpro.localhost/', 'Origin' => 'http://app.tabibpro.localhost']);
    Mail::fake();
});

function newCabinet(array $over = []): array
{
    return [...['name' => 'Cabinet Dr Karim Alaoui', 'slug' => 'dr-alaoui', 'city_id' => DB::table('cities')->value('id'),
        'owner_email' => 'Karim@Alaoui.test', 'license_plan' => 'license_solo', 'price_paid' => 9900, 'contract_months' => 12, 'credits' => 200], ...$over];
}

it('réserve le back-office à l’équipe Tabib Pro', function () {
    $this->actingAs($this->a->doctor)->getJson('/api/admin/overview')->assertForbidden();
    $this->actingAs($this->a->doctor)->postJson('/api/admin/cabinets', newCabinet())->assertForbidden();
});

it('ouvre un cabinet complet, que le titulaire active en acceptant l’invitation', function () {
    $this->actingAs($this->admin)->postJson('/api/admin/cabinets', newCabinet(['slug' => 'API']))->assertStatus(422);
    $this->actingAs($this->admin)->postJson('/api/admin/cabinets', newCabinet(['slug' => 'alpha']))->assertStatus(422); // déjà pris
    $this->actingAs($this->admin)->postJson('/api/admin/cabinets', newCabinet())->assertCreated();

    $row = collect($this->getJson('/api/admin/overview')->assertOk()->json('cabinets'))->firstWhere('slug', 'dr-alaoui');
    expect($row['credits'])->toBe(200)
        ->and($row['owner'])->toBeNull()
        ->and($row['pending_invitation']['email'])->toBe('karim@alaoui.test')
        ->and($row['site'])->toBe(['status' => 'draft', 'url' => 'http://dr-alaoui.tabibpro.localhost'])
        ->and($row['license']['max_practitioners'])->toBe(1)
        ->and($row['contract']['expired'])->toBeFalse();

    $url = null;
    Mail::assertSent(InvitationMail::class, function ($m) use (&$url) { $url = $m->url; return $m->hasTo('karim@alaoui.test'); });
    $token = basename($url);

    auth()->forgetGuards();
    $this->postJson("/api/invitations/$token/accept", ['first_name' => 'Karim', 'last_name' => 'Alaoui',
        'password' => 'Cabinet2026x', 'password_confirmation' => 'Cabinet2026x'])->assertNoContent();
    $karim = User::where('email', 'karim@alaoui.test')->firstOrFail();
    app()->forgetScopedInstances();

    $me = $this->actingAs($karim)->getJson('/api/me')->assertOk()->json();
    expect($me['cabinet']['name'])->toBe('Cabinet Dr Karim Alaoui')
        ->and($me['roles'])->toContain('owner', 'practitioner')
        ->and($me['permissions'])->toContain('settings.manage');
    $cabinetId = DB::table('cabinets')->where('slug', 'dr-alaoui')->value('id');
    $practitioner = DB::table('practitioners')->where('cabinet_id', $cabinetId)->first();
    expect(DB::table('schedules')->where('practitioner_id', $practitioner->id)->count())->toBe(10)
        ->and(DB::table('appointment_types')->where('cabinet_id', $cabinetId)->count())->toBe(1)
        ->and(DB::table('cabinet_user')->where('user_id', $karim->id)->value('is_owner'))->toBe(1);
    // isolation : le nouveau titulaire ne voit rien du cabinet alpha
    expect($this->getJson('/api/patients')->assertOk()->json('data'))->toBeEmpty();
});

it('recharge les crédits, renouvelle le forfait et suspend un cabinet', function () {
    $ulid = $this->a->cabinet->ulid;
    $this->actingAs($this->admin)->postJson("/api/admin/cabinets/$ulid/credits", ['amount' => 500, 'type' => 'purchase'])->assertOk()->assertJson(['credits' => 500]);
    $this->postJson("/api/admin/cabinets/$ulid/credits", ['amount' => -800, 'type' => 'adjustment'])->assertOk()->assertJson(['credits' => 0]);
    expect(DB::table('credit_transactions')->where('cabinet_id', $this->a->cabinet->id)->count())->toBe(2);

    $ends = $this->postJson("/api/admin/cabinets/$ulid/renew", ['months' => 12])->assertOk()->json('ends_on');
    expect($ends)->toBe(\App\Support\Tz::now()->startOfDay()->addMonths(12)->toDateString());
    expect($this->postJson("/api/admin/cabinets/$ulid/renew", ['months' => 12])->json('ends_on'))->toBe(\App\Support\Tz::now()->startOfDay()->addMonths(24)->toDateString());

    $this->patchJson("/api/admin/cabinets/$ulid/status", ['status' => 'suspended'])->assertOk();
    app()->forgetScopedInstances();
    $this->actingAs($this->a->doctor)->getJson('/api/me')->assertForbidden();
    $this->actingAs($this->admin)->patchJson("/api/admin/cabinets/$ulid/status", ['status' => 'active'])->assertOk();
    app()->forgetScopedInstances();
    $this->actingAs($this->a->doctor)->getJson('/api/me')->assertOk();
});

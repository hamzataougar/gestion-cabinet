<?php

use App\Models\Faq;
use App\Models\Post;
use App\Models\PractitionerProfile;
use App\Models\Service;
use App\Models\Site;
use App\Models\SiteBlock;
use App\Models\SitePage;
use App\Models\SiteTemplate;
use App\Models\SiteVersion;
use App\Support\CurrentCabinet;
use Database\Seeders\ReferenceSeeder;
use Database\Seeders\RolesSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;

function withSite(object $c): object
{
    app(CurrentCabinet::class)->set($c->cabinet);
    $c->site = Site::create(['site_template_id' => SiteTemplate::value('id'), 'status' => 'draft', 'locales' => ['fr'], 'default_locale' => 'fr', 'theme' => ['primary' => '#1E6F65']]);
    $page = SitePage::create(['site_id' => $c->site->id, 'type' => 'home', 'slug' => '/', 'title_fr' => 'Accueil']);
    $c->hero = SiteBlock::create(['site_page_id' => $page->id, 'type' => 'hero', 'content' => ['fr' => ['title' => 'Bienvenue', 'image' => 'garde.jpg']]]);
    $c->service = Service::create(['name_fr' => 'Échographie']);

    return $c;
}

beforeEach(function () {
    $this->seed([ReferenceSeeder::class, RolesSeeder::class]);
    $this->a = withSite(makeCabinet('alpha'));
    $this->b = withSite(makeCabinet('beta'));
    app()->forgetScopedInstances();
});

it('modifie les textes autorisés d’un bloc, sans toucher au reste', function () {
    Sanctum::actingAs($this->a->doctor);
    $this->patchJson("/api/site/blocks/{$this->a->hero->id}", ['content' => ['fr' => ['title' => 'Médecine de famille', 'text' => 'Sur rendez-vous', 'image' => 'pirate.jpg'], 'ar' => ['title' => 'طب الأسرة']]])
        ->assertOk();
    expect($this->a->hero->fresh()->content)->toEqual(['fr' => ['title' => 'Médecine de famille', 'image' => 'garde.jpg', 'text' => 'Sur rendez-vous'], 'ar' => ['title' => 'طب الأسرة']]);
    $this->patchJson("/api/site/blocks/{$this->b->hero->id}", ['is_visible' => false])->assertNotFound(); // bloc d'un autre cabinet
});

it('gère soins et FAQ, avec l’ordre d’affichage, dans le seul cabinet courant', function () {
    Sanctum::actingAs($this->a->doctor);
    $this->postJson('/api/site/services', ['name_fr' => 'Vaccination', 'is_public' => true])->assertOk()->assertJsonCount(2, 'services');
    $ids = Service::withoutGlobalScopes()->where('cabinet_id', $this->a->cabinet->id)->orderBy('id')->pluck('id')->reverse()->values()->all();
    $this->putJson('/api/site/order/services', ['ids' => [...$ids, $this->b->service->id]])->assertOk()->assertJsonPath('services.0.name_fr', 'Vaccination');
    expect($this->b->service->fresh()->sort_order)->toBe(0);
    $this->deleteJson("/api/site/services/{$this->b->service->id}")->assertNotFound();

    $this->postJson('/api/site/faqs', ['question_fr' => 'Parking ?', 'answer_fr' => 'Oui, en face.', 'is_published' => true])->assertOk()->assertJsonPath('faqs.0.question_fr', 'Parking ?');
});

it('crée un article avec une adresse unique et un temps de lecture', function () {
    Sanctum::actingAs($this->a->doctor);
    $post = ['title' => 'Le diabète en été', 'body' => str_repeat('mot ', 450), 'locale' => 'fr', 'post_category_id' => null, 'status' => 'published'];
    $u1 = $this->postJson('/api/site/posts', $post)->assertOk()->json('created');
    $u2 = $this->postJson('/api/site/posts', ['status' => 'draft'] + $post)->assertOk()->json('created');
    $p1 = Post::withoutGlobalScopes()->where('ulid', $u1)->first();
    $p2 = Post::withoutGlobalScopes()->where('ulid', $u2)->first();
    expect($p1->slug)->toBe('le-diabete-en-ete')->and($p2->slug)->toBe('le-diabete-en-ete-2')
        ->and($p1->reading_minutes)->toBe(2);
    expect($p1->published_at)->not->toBeNull();
    expect($p2->published_at)->toBeNull();
});

it('publie une version puis la restaure', function () {
    Sanctum::actingAs($this->a->doctor);
    $this->postJson('/api/site/publish', ['online' => true])->assertOk()->assertJsonPath('status', 'published');
    $this->patchJson("/api/site/blocks/{$this->a->hero->id}", ['content' => ['fr' => ['title' => 'Erreur']]])->assertOk();
    $this->deleteJson("/api/site/services/{$this->a->service->id}")->assertOk();

    $this->postJson('/api/site/versions/1/restore')->assertOk()->assertJsonPath('services.0.name_fr', 'Échographie');
    expect($this->a->hero->fresh()->content['fr']['title'])->toBe('Bienvenue')
        ->and(SiteVersion::count())->toBe(1);
    $this->postJson('/api/site/publish', ['online' => false])->assertOk()->assertJsonPath('status', 'draft');
});

it('recadre la photo du médecin et refuse les couleurs hors palette', function () {
    Storage::fake('public');
    Sanctum::actingAs($this->a->doctor);
    $this->post("/api/site/profiles/{$this->a->practitioner->ulid}/photo", ['photo' => UploadedFile::fake()->image('moi.png', 1200, 900)], ['Accept' => 'application/json'])->assertOk();
    $path = PractitionerProfile::find($this->a->practitioner->id)->photo_path;
    Storage::disk('public')->assertExists($path);
    expect(getimagesizefromstring(Storage::disk('public')->get($path))[0])->toBe(800);

    $this->patchJson('/api/site/settings', ['theme_primary' => '#FF0000', 'locales' => ['fr']])->assertStatus(422);
    $this->patchJson('/api/site/settings', ['theme_primary' => '#1F5F8B', 'locales' => ['ar'], 'google_business_url' => 'https://evil.example/x'])->assertStatus(422);
    $this->patchJson('/api/site/settings', ['theme_primary' => '#1F5F8B', 'locales' => ['ar']])->assertOk()->assertJsonPath('locales', ['fr', 'ar']);
});

it('interdit l’édition du site au secrétariat', function () {
    Sanctum::actingAs($this->a->secretary);
    $this->postJson('/api/site/services', ['name_fr' => 'X', 'is_public' => true])->assertForbidden();
});

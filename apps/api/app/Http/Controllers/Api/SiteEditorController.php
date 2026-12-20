<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Faq;
use App\Models\Post;
use App\Models\PostCategory;
use App\Models\Practitioner;
use App\Models\PractitionerProfile;
use App\Models\Service;
use App\Models\Site;
use App\Models\SiteBlock;
use App\Models\SiteVersion;
use App\Support\Audit;
use App\Support\Tz;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Édition du site par le cabinet. Les changements sont visibles tout de suite (cache vidé) ;
 * « Publier » met le site en ligne et garde une version restaurable.
 * Pages, blocs, versions et profils n'ont pas de cabinet_id : l'appartenance est vérifiée ici.
 */
class SiteEditorController extends Controller
{
    /** Palette maîtrisée : contraste AA garanti sur fond clair, pas de couleur libre. */
    public const THEMES = ['#1E6F65', '#1F5F8B', '#3D5A80', '#6B4E9B', '#9B3D5A', '#8A5A2B'];

    /** Clés de texte modifiables par type de bloc (le reste du contenu n'est pas exposé). */
    private const BLOCK_FIELDS = ['hero' => ['eyebrow', 'title', 'text'], 'services' => ['title', 'text'], 'practitioner' => ['title'],
        'booking' => ['title'], 'hours' => ['title'], 'posts' => ['title'], 'text' => ['title', 'text'], 'faq' => ['title'], 'contact' => ['title', 'text']];

    private function site(): Site
    {
        return Site::firstOrFail();
    }

    private function done()
    {
        \App\Support\SiteCache::flush(); // le site public reflète tout de suite le changement

        return app(SiteController::class)->show();
    }

    public function updateSettings(Request $request)
    {
        $data = $request->validate([
            'theme_primary' => 'required|in:'.implode(',', self::THEMES), 'seo_title' => 'nullable|string|max:70', 'seo_description' => 'nullable|string|max:170',
            'google_business_url' => ['nullable', 'url', 'max:255', 'regex:#^https://(www\.)?(google\.[a-z.]+|maps\.app\.goo\.gl|g\.page)/#'],
            'locales' => 'required|array|min:1', 'locales.*' => 'in:fr,ar',
        ], ['google_business_url.regex' => 'Collez le lien de votre fiche Google (google.com/maps, maps.app.goo.gl ou g.page).']);
        $site = $this->site();
        $site->update(['theme' => ['primary' => $data['theme_primary']] + ($site->theme ?? []), 'seo_title' => $data['seo_title'] ?? null, 'seo_description' => $data['seo_description'] ?? null,
            'google_business_url' => $data['google_business_url'] ?? null, 'locales' => array_values(array_unique(['fr', ...$data['locales']]))]);

        return $this->done();
    }

    public function updateBlock(Request $request, int $block)
    {
        $b = SiteBlock::whereKey($block)->whereHas('sitePage', fn ($q) => $q->where('site_id', $this->site()->id))->firstOrFail();
        $fields = self::BLOCK_FIELDS[$b->type] ?? ['title'];
        $rules = ['is_visible' => 'sometimes|boolean'];
        foreach (['fr', 'ar'] as $l) {
            foreach ($fields as $f) {
                $rules["content.$l.$f"] = 'nullable|string|max:'.($f === 'text' ? 600 : 160);
            }
        }
        $data = $request->validate($rules);
        if (isset($data['content'])) {
            $content = $b->content ?? [];
            foreach (['fr', 'ar'] as $l) {
                foreach ($fields as $f) {
                    $v = trim((string) ($data['content'][$l][$f] ?? ''));
                    if ($v === '') {
                        unset($content[$l][$f]);
                    } else {
                        $content[$l][$f] = $v;
                    }
                }
            }
            $b->content = array_filter($content, fn ($x) => ! empty($x));
        }
        if (array_key_exists('is_visible', $data)) {
            $b->is_visible = $data['is_visible'];
        }
        $b->save();

        return $this->done();
    }

    // ---------- Médecin

    public function updateProfile(Request $request, Practitioner $practitioner)
    {
        $data = $request->validate([
            'bio_fr' => 'nullable|string|max:2000', 'bio_ar' => 'nullable|string|max:2000',
            'languages' => 'array|max:8', 'languages.*' => 'string|max:30',
            'education' => 'array|max:12', 'education.*' => 'string|max:160',
        ]);
        PractitionerProfile::updateOrCreate(['practitioner_id' => $practitioner->id], [
            'bio_fr' => $data['bio_fr'] ?? null, 'bio_ar' => $data['bio_ar'] ?? null,
            'languages' => array_values(array_filter(array_map('trim', $data['languages'] ?? []))),
            'education' => array_values(array_filter(array_map('trim', $data['education'] ?? []))),
        ]);

        return $this->done();
    }

    /** Photo recadrée en carré 800 px, réencodée (supprime les métadonnées EXIF, dont la géolocalisation). */
    public function uploadPhoto(Request $request, Practitioner $practitioner)
    {
        $request->validate(['photo' => 'required|image|mimes:jpeg,png,webp|max:6144|dimensions:min_width=300,min_height=300']);
        $src = imagecreatefromstring(file_get_contents($request->file('photo')->getRealPath()));
        abort_unless($src, 422, 'Image illisible.');
        $side = min(imagesx($src), imagesy($src));
        $out = imagecreatetruecolor(800, 800);
        imagecopyresampled($out, $src, 0, 0, intdiv(imagesx($src) - $side, 2), intdiv(imagesy($src) - $side, 2), 800, 800, $side, $side);
        ob_start();
        imagejpeg($out, null, 85);
        $path = 'cabinets/'.$practitioner->cabinet_id.'/praticiens/'.$practitioner->ulid.'-'.Str::lower(Str::random(6)).'.jpg';
        Storage::disk('public')->put($path, ob_get_clean());

        $profile = PractitionerProfile::firstOrNew(['practitioner_id' => $practitioner->id]);
        if ($profile->photo_path) {
            Storage::disk('public')->delete($profile->photo_path);
        }
        $profile->photo_path = $path;
        $profile->save();

        return $this->done();
    }

    // ---------- Soins et FAQ

    public function storeService(Request $request)
    {
        Service::create($this->serviceData($request) + ['sort_order' => (int) Service::max('sort_order') + 1, 'is_active' => true]);

        return $this->done();
    }

    public function updateService(Request $request, Service $service)
    {
        $service->update($this->serviceData($request));

        return $this->done();
    }

    public function destroyService(Service $service)
    {
        $service->delete();

        return $this->done();
    }

    private function serviceData(Request $request): array
    {
        return $request->validate(['name_fr' => 'required|string|max:150', 'name_ar' => 'nullable|string|max:150',
            'description_fr' => 'nullable|string|max:400', 'description_ar' => 'nullable|string|max:400', 'is_public' => 'required|boolean']);
    }

    public function storeFaq(Request $request)
    {
        Faq::create($this->faqData($request) + ['sort_order' => (int) Faq::max('sort_order') + 1]);

        return $this->done();
    }

    public function updateFaq(Request $request, Faq $faq)
    {
        $faq->update($this->faqData($request));

        return $this->done();
    }

    public function destroyFaq(Faq $faq)
    {
        $faq->delete();

        return $this->done();
    }

    private function faqData(Request $request): array
    {
        return $request->validate(['question_fr' => 'required|string|max:255', 'answer_fr' => 'required|string|max:1500',
            'question_ar' => 'nullable|string|max:255', 'answer_ar' => 'nullable|string|max:1500', 'is_published' => 'required|boolean']);
    }

    /** Ordre d'affichage : la liste complète des identifiants, dans l'ordre voulu. */
    public function reorder(Request $request, string $kind)
    {
        $model = ['services' => Service::class, 'faqs' => Faq::class][$kind] ?? abort(404);
        $ids = $request->validate(['ids' => 'required|array', 'ids.*' => 'integer'])['ids'];
        DB::transaction(function () use ($model, $ids) {
            foreach ($ids as $i => $id) {
                $model::whereKey($id)->update(['sort_order' => $i]); // périmètre cabinet : un id étranger ne correspond à rien
            }
        });

        return $this->done();
    }

    // ---------- Articles

    public function showPost(Post $post)
    {
        return $post->only(['ulid', 'title', 'slug', 'excerpt', 'body', 'locale', 'post_category_id', 'seo_title', 'seo_description'])
            + ['status' => $post->status->value, 'published_at' => Tz::local($post->published_at),
                'categories' => PostCategory::orderBy('name_fr')->get(['id', 'name_fr'])];
    }

    public function storePost(Request $request)
    {
        $post = Post::create($this->postData($request) + ['author_id' => Practitioner::where('user_id', $request->user()->id)->value('id')]);
        Audit::log('create', $post);

        return $this->done() + ['created' => $post->ulid];
    }

    public function updatePost(Request $request, Post $post)
    {
        $post->update($this->postData($request, $post));

        return $this->done();
    }

    public function destroyPost(Post $post)
    {
        $post->delete();

        return $this->done();
    }

    private function postData(Request $request, ?Post $post = null): array
    {
        $data = $request->validate([
            'title' => 'required|string|max:200', 'excerpt' => 'nullable|string|max:300', 'body' => 'required|string|max:30000',
            'locale' => 'required|in:fr,ar', 'post_category_id' => 'nullable|integer', 'status' => 'required|in:draft,published',
            'seo_title' => 'nullable|string|max:70', 'seo_description' => 'nullable|string|max:170',
        ]);
        if ($data['post_category_id'] && ! PostCategory::whereKey($data['post_category_id'])->exists()) {
            throw ValidationException::withMessages(['post_category_id' => 'Catégorie inconnue.']);
        }
        $base = Str::slug($data['title']) ?: 'article';
        $slug = $base;
        for ($i = 2; Post::withTrashed()->where('slug', $slug)->when($post, fn ($q) => $q->whereKeyNot($post->id))->exists(); $i++) {
            $slug = "$base-$i";
        }

        return $data + [
            'slug' => $post && Str::slug($post->title) === Str::slug($data['title']) ? $post->slug : $slug, // l'adresse ne change que si le titre change
            'reading_minutes' => max(1, (int) round(str_word_count(strip_tags($data['body'])) / 200)),
            'published_at' => $data['status'] === 'published' ? ($post?->published_at ?? now()) : $post?->published_at,
        ];
    }

    // ---------- Publication et versions

    private function snapshot(Site $site): array
    {
        return [
            'blocks' => SiteBlock::whereHas('sitePage', fn ($q) => $q->where('site_id', $site->id))->get(['id', 'content', 'is_visible'])->toArray(),
            'services' => Service::get(['id', 'name_fr', 'name_ar', 'description_fr', 'description_ar', 'is_public', 'sort_order'])->toArray(),
            'faqs' => Faq::get(['id', 'question_fr', 'answer_fr', 'question_ar', 'answer_ar', 'is_published', 'sort_order'])->toArray(),
            'site' => $site->only(['theme', 'seo_title', 'seo_description', 'locales']),
        ];
    }

    public function publish(Request $request)
    {
        $data = $request->validate(['online' => 'required|boolean']);
        $site = $this->site();
        DB::transaction(function () use ($site, $data, $request) {
            if ($data['online']) {
                $v = SiteVersion::create(['site_id' => $site->id, 'version' => (int) SiteVersion::where('site_id', $site->id)->max('version') + 1,
                    'snapshot' => $this->snapshot($site), 'published_by' => $request->user()->id, 'published_at' => now()]);
                $site->update(['status' => 'published', 'published_at' => now(), 'current_version_id' => $v->id]);
            } else {
                $site->update(['status' => 'draft']);
            }
        });
        Audit::log('update', $site, null, ['online' => $data['online']]);

        return $this->done();
    }

    /** Revient au contenu d'une version publiée (textes des blocs, soins, FAQ, apparence). */
    public function restore(int $version)
    {
        $site = $this->site();
        $snap = SiteVersion::where('site_id', $site->id)->where('version', $version)->firstOrFail()->snapshot;
        DB::transaction(function () use ($site, $snap) {
            foreach ($snap['blocks'] ?? [] as $b) {
                SiteBlock::whereKey($b['id'])->whereHas('sitePage', fn ($q) => $q->where('site_id', $site->id))
                    ->update(['content' => json_encode($b['content']), 'is_visible' => $b['is_visible']]);
            }
            foreach (['services' => Service::class, 'faqs' => Faq::class] as $k => $model) {
                $keep = collect($snap[$k] ?? [])->pluck('id');
                $model::whereNotIn('id', $keep)->delete();
                foreach ($snap[$k] ?? [] as $row) {
                    $existing = $model === Service::class ? Service::withTrashed()->find($row['id']) : Faq::find($row['id']);
                    if ($existing) {
                        $existing->fill(collect($row)->except('id')->all())->save();
                        if (method_exists($existing, 'restore') && $existing->trashed()) {
                            $existing->restore();
                        }
                    } else {
                        $model::create(collect($row)->except('id')->all());
                    }
                }
            }
            $site->update($snap['site'] ?? []);
        });

        return $this->done();
    }
}

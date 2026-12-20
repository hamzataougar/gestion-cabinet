<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Faq;
use App\Models\Practitioner;
use App\Models\PractitionerProfile;
use App\Models\Service;
use App\Models\Post;
use App\Models\Site;
use App\Models\SiteAnalyticsDaily;
use App\Support\Tz;

/** Module « Mon site ». */
class SiteController extends Controller
{
    public function show()
    {
        $site = Site::with(['siteTemplate', 'siteDomains', 'sitePages' => fn ($q) => $q->orderBy('sort_order'), 'sitePages.siteBlocks' => fn ($q) => $q->orderBy('sort_order')])->first();
        abort_unless($site, 404);
        $since = Tz::now()->subDays(29)->toDateString();

        return [
            'ulid' => $site->ulid, 'status' => $site->status->value, 'template' => $site->siteTemplate->name,
            'themes' => SiteEditorController::THEMES, 'google_business_url' => $site->google_business_url,
            'url' => 'http://'.($site->siteDomains->firstWhere('is_primary', true) ?? $site->siteDomains->first())?->hostname,
            'locales' => $site->locales, 'theme' => $site->theme, 'seo_title' => $site->seo_title, 'seo_description' => $site->seo_description,
            'published_at' => Tz::local($site->published_at),
            'domains' => $site->siteDomains->map(fn ($d) => ['hostname' => $d->hostname, 'type' => $d->type->value, 'is_primary' => $d->is_primary, 'ssl_status' => $d->ssl_status->value]),
            'pages' => $site->sitePages->map(fn ($p) => [
                'id' => $p->id, 'type' => $p->type->value, 'slug' => $p->slug, 'title_fr' => $p->title_fr, 'title_ar' => $p->title_ar,
                'in_menu' => $p->in_menu, 'is_published' => $p->is_published,
                'blocks' => $p->siteBlocks->map(fn ($b) => ['id' => $b->id, 'type' => $b->type, 'content' => $b->content, 'is_visible' => $b->is_visible]),
            ]),
            'versions' => $site->siteVersions()->orderByDesc('version')->limit(10)->get(['version', 'published_at'])
                ->map(fn ($v) => ['version' => $v->version, 'published_at' => Tz::local($v->published_at)]),
            'posts' => Post::with('postCategory')->orderByDesc('published_at')->get()->map(fn ($p) => [
                'ulid' => $p->ulid, 'title' => $p->title, 'category' => $p->postCategory?->name_fr, 'status' => $p->status->value,
                'reading_minutes' => $p->reading_minutes, 'published_at' => Tz::local($p->published_at),
            ]),
            'faqs' => Faq::orderBy('sort_order')->get(['id', 'question_fr', 'answer_fr', 'question_ar', 'answer_ar', 'is_published']),
            'categories' => \App\Models\PostCategory::orderBy('name_fr')->get(['id', 'name_fr']),
            'services' => Service::orderBy('sort_order')->get(['id', 'name_fr', 'name_ar', 'description_fr', 'description_ar', 'is_public']),
            'practitioners' => Practitioner::where('is_active', true)->get()->map(function ($p) {
                $pr = PractitionerProfile::find($p->id);

                return ['ulid' => $p->ulid, 'name' => $p->fullName(), 'bio_fr' => $pr?->bio_fr, 'bio_ar' => $pr?->bio_ar,
                    'languages' => $pr?->languages ?? [], 'education' => $pr?->education ?? [],
                    'photo' => $pr?->photo_path ? asset('storage/'.$pr->photo_path) : null];
            }),
            'analytics' => SiteAnalyticsDaily::where('site_id', $site->id)->where('date', '>=', $since)->orderBy('date')
                ->get(['date', 'page_views', 'visitors', 'booking_completed', 'whatsapp_clicks', 'phone_clicks'])
                ->map(fn ($a) => ['date' => $a->date->toDateString()] + $a->only(['page_views', 'visitors', 'booking_completed', 'whatsapp_clicks', 'phone_clicks'])),
        ];
    }
}

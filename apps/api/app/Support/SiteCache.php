<?php

namespace App\Support;

use App\Models\Site;
use App\Models\SiteDomain;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Throwable;

/** Vide le cache du site public : payload Laravel tout de suite, cache Next.js après la réponse. */
class SiteCache
{
    public static function flush(?Site $site = null): void
    {
        $site ??= Site::first();
        if (! $site) {
            return;
        }
        Cache::forget("site:{$site->id}:payload");
        $url = config('services.sites.revalidate_url');
        if (! $url) {
            return;
        }
        $hosts = SiteDomain::where('site_id', $site->id)->pluck('hostname')->all();
        dispatch(function () use ($url, $hosts) {
            try {
                Http::timeout(3)->withHeaders(['X-Revalidate-Secret' => (string) config('services.sites.revalidate_secret')])->post($url, ['hosts' => $hosts]);
            } catch (Throwable $e) {
                report($e); // au pire, le site se met à jour à l'expiration du cache (60 s)
            }
        })->afterResponse();
    }
}

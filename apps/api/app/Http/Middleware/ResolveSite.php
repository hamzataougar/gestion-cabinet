<?php

namespace App\Http\Middleware;

use App\Models\Cabinet;
use App\Models\Site;
use App\Models\SiteDomain;
use App\Support\CurrentCabinet;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * API publique des sites médecins : le cabinet est déduit du nom de domaine du site
 * (Host de la requête, ou X-Site-Host quand c'est le serveur Next.js qui appelle), jamais d'un identifiant fourni par le visiteur.
 */
class ResolveSite
{
    public function handle(Request $request, Closure $next): Response
    {
        // Appel du navigateur via le domaine du médecin (Host), ou du serveur Next.js (X-Site-Host).
        $host = strtolower(trim((string) ($request->header('X-Site-Host') ?: $request->getHost()), '. '));
        $host = preg_replace('/:\d+$/', '', $host);
        $domain = $host ? SiteDomain::where('hostname', $host)->first() : null;
        $site = $domain ? Site::withoutGlobalScopes()->find($domain->site_id) : null;
        if (! $site || $site->status->value !== 'published') {
            return response()->json(['message' => 'Site introuvable.'], 404);
        }
        $cabinet = Cabinet::find($site->cabinet_id);
        if (! $cabinet || ! in_array($cabinet->status->value, ['trial', 'active'], true)) {
            return response()->json(['message' => 'Site indisponible.'], 404);
        }
        app(CurrentCabinet::class)->set($cabinet);
        $request->attributes->set('site', $site);
        $request->attributes->set('site_domain', $domain);

        return $next($request);
    }
}

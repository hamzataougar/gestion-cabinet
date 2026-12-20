<?php

namespace App\Http\Middleware;

use App\Models\Cabinet;
use App\Support\CurrentCabinet;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Détermine le cabinet de la requête (en-tête X-Cabinet = ulid, sinon le premier cabinet actif de l'utilisateur)
 * et vérifie que l'utilisateur en est membre actif. Sans cabinet valide : 403.
 */
class SetCurrentCabinet
{
    /** Mode « optional » : sécurité du compte, accessible aussi à l'équipe de la plateforme, sans cabinet. */
    public function handle(Request $request, Closure $next, ?string $mode = null): Response
    {
        $user = $request->user();
        $query = Cabinet::query()
            ->whereIn('status', ['trial', 'active'])
            ->whereExists(fn ($q) => $q->from('cabinet_user')
                ->whereColumn('cabinet_user.cabinet_id', 'cabinets.id')
                ->where('cabinet_user.user_id', $user->id)
                ->where('cabinet_user.status', 'active'));

        // PDF et pièces jointes ouverts dans un onglet : pas d'en-tête possible, le cabinet est dans l'adresse (?cabinet=).
        $ulid = $request->header('X-Cabinet') ?: $request->query('cabinet');
        $cabinet = is_string($ulid) && $ulid !== '' ? (clone $query)->where('ulid', $ulid)->first() : $query->orderBy('id')->first();

        if (! $cabinet && $mode === 'optional') {
            return $next($request);
        }
        abort_if(! $cabinet, 403, 'Aucun cabinet accessible.');

        app(CurrentCabinet::class)->set($cabinet);
        $user->unsetRelation('roles')->unsetRelation('permissions');

        return $next($request);
    }
}

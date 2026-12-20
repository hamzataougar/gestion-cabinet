<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Back-office Tabib Pro : réservé aux comptes de l'équipe (users.is_platform_admin). */
class EnsurePlatformAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless($request->user()?->is_platform_admin, 403, 'Accès réservé à l’équipe Tabib Pro.');

        return $next($request);
    }
}

<?php

namespace App\Http\Middleware;

use App\Models\CabinetSetting;
use App\Models\User;
use App\Support\CurrentCabinet;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Double authentification obligatoire : partout en production (REQUIRE_TWO_FACTOR), ou pour un cabinet dont
 * le titulaire l'a exigée. Tant qu'elle n'est pas activée, seuls le profil et l'activation répondent.
 */
class RequireTwoFactor
{
    public static function required(): bool
    {
        $cabinet = app(CurrentCabinet::class)->id();

        return config('app.require_two_factor') || ($cabinet && (CabinetSetting::find($cabinet)?->settings['require_two_factor'] ?? false));
    }

    public static function missingFor(User $user): bool
    {
        return ! $user->two_factor_confirmed_at && self::required();
    }

    public function handle(Request $request, Closure $next): Response
    {
        if (self::missingFor($request->user())) {
            return response()->json(['message' => 'Activez la double authentification pour continuer.', 'code' => 'two_factor_required'], 403);
        }

        return $next($request);
    }
}

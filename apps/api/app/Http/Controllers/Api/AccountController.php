<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Middleware\RequireTwoFactor;
use App\Support\Audit;
use App\Support\TwoFactor;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

/** Sécurité du compte : mot de passe et double authentification. */
class AccountController extends Controller
{
    private function checkPassword(Request $request): void
    {
        $request->validate(['password' => 'required|string']);
        if (! Hash::check($request->input('password'), $request->user()->password)) {
            throw ValidationException::withMessages(['password' => 'Mot de passe incorrect.']);
        }
    }

    public function updatePassword(Request $request)
    {
        $this->checkPassword($request);
        $data = $request->validate(['new_password' => ['required', 'confirmed', 'different:password', Password::min(10)->letters()->numbers()]]);
        $request->user()->forceFill(['password' => $data['new_password']])->save();
        Audit::log('update', $request->user(), null, ['password' => true]);

        return response()->noContent();
    }

    /** Démarre l'activation : secret provisoire (non actif tant qu'un code n'a pas été confirmé). */
    public function setupTwoFactor(Request $request, TwoFactor $tf)
    {
        $this->checkPassword($request);
        $user = $request->user();
        abort_if($user->two_factor_confirmed_at, 409, 'La double authentification est déjà active.');
        $secret = $tf->newSecret();
        $user->forceFill(['two_factor_secret' => $secret, 'two_factor_recovery_codes' => null])->save();

        return ['qr' => $tf->qrSvg($user, $secret), 'secret' => trim(chunk_split($secret, 4, ' '))];
    }

    public function confirmTwoFactor(Request $request, TwoFactor $tf)
    {
        $data = $request->validate(['code' => 'required|string']);
        $user = $request->user();
        abort_if(! $user->two_factor_secret || $user->two_factor_confirmed_at, 409, 'Recommencez l’activation.');
        if (! $tf->verify($user, $data['code'])) {
            throw ValidationException::withMessages(['code' => 'Code incorrect. Vérifiez l’heure de votre téléphone.']);
        }
        $codes = $tf->newRecoveryCodes();
        $user->forceFill(['two_factor_confirmed_at' => now(), 'two_factor_recovery_codes' => json_encode($codes)])->save();
        Audit::log('update', $user, null, ['two_factor' => 'enabled']);

        return ['recovery_codes' => $codes];
    }

    public function regenerateRecoveryCodes(Request $request, TwoFactor $tf)
    {
        $this->checkPassword($request);
        abort_unless($request->user()->two_factor_confirmed_at, 409);
        $codes = $tf->newRecoveryCodes();
        $request->user()->forceFill(['two_factor_recovery_codes' => json_encode($codes)])->save();

        return ['recovery_codes' => $codes];
    }

    public function disableTwoFactor(Request $request)
    {
        abort_if(RequireTwoFactor::required(), 422, 'La double authentification est obligatoire pour ce cabinet.');
        $this->checkPassword($request);
        $request->user()->forceFill(['two_factor_secret' => null, 'two_factor_recovery_codes' => null, 'two_factor_confirmed_at' => null])->save();
        Audit::log('update', $request->user(), null, ['two_factor' => 'disabled']);

        return response()->noContent();
    }
}

<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Middleware\RequireTwoFactor;
use App\Models\Cabinet;
use App\Models\User;
use App\Support\Audit;
use App\Support\CurrentCabinet;
use App\Support\TwoFactor;
use Illuminate\Support\Facades\Hash;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    /**
     * Étape 1. Avec la double authentification, le mot de passe seul ne connecte pas :
     * l'utilisateur est mis en attente dans la session jusqu'au code (étape 2, challenge()).
     */
    public function login(Request $request)
    {
        $credentials = $request->validate(['email' => 'required|email', 'password' => 'required|string']);
        $user = User::where('email', mb_strtolower($credentials['email']))->first();

        if (! $user || ! Hash::check($credentials['password'], $user->password)) {
            Audit::log('login_failed', $user, null, ['email' => mb_strtolower($credentials['email'])]);
            throw ValidationException::withMessages(['email' => 'Email ou mot de passe incorrect.']);
        }
        if ($user->two_factor_confirmed_at) {
            $request->session()->put(['login.id' => $user->id, 'login.remember' => $request->boolean('remember'), 'login.at' => now()->timestamp]);

            return response()->json(['two_factor' => true]);
        }
        $this->complete($request, $user, $request->boolean('remember'));

        return response()->noContent();
    }

    /** Étape 2 : code de l'application d'authentification, ou code de secours (usage unique). */
    public function challenge(Request $request, TwoFactor $twoFactor)
    {
        $data = $request->validate(['code' => 'nullable|string|max:10', 'recovery_code' => 'nullable|string|max:40']);
        $id = $request->session()->get('login.id');
        $fresh = now()->timestamp - (int) $request->session()->get('login.at', 0) < 600;
        $user = $id && $fresh ? User::find($id) : null;
        if (! $user) {
            throw ValidationException::withMessages(['code' => 'Session expirée. Reconnectez-vous.']);
        }
        $ok = ! empty($data['code'])
            ? $twoFactor->verify($user, $data['code'])
            : (! empty($data['recovery_code']) && $twoFactor->useRecoveryCode($user, $data['recovery_code']));
        if (! $ok) {
            Audit::log('login_failed', $user, null, ['reason' => 'two_factor']);
            throw ValidationException::withMessages([empty($data['code']) ? 'recovery_code' : 'code' => 'Code incorrect.']);
        }
        $remember = (bool) $request->session()->pull('login.remember');
        $request->session()->forget(['login.id', 'login.at']);
        $this->complete($request, $user, $remember);

        return response()->noContent();
    }

    private function complete(Request $request, User $user, bool $remember): void
    {
        Auth::guard('web')->login($user, $remember);
        $request->session()->regenerate();
        $user->forceFill(['last_login_at' => now()])->save();
        Audit::log('login', $user);
    }

    public function logout(Request $request)
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return response()->noContent();
    }

    /** Profil, cabinets accessibles, cabinet courant et permissions dans ce cabinet. */
    public function me(Request $request)
    {
        $user = $request->user();
        $cabinet = app(CurrentCabinet::class)->get();
        $cabinets = Cabinet::query()->join('cabinet_user', 'cabinet_user.cabinet_id', '=', 'cabinets.id')
            ->where('cabinet_user.user_id', $user->id)->where('cabinet_user.status', 'active')->whereIn('cabinets.status', ['trial', 'active'])->orderBy('cabinets.id')
            ->get(['cabinets.ulid', 'cabinets.name', 'cabinet_user.is_owner']);

        return [
            'user' => [
                'ulid' => $user->ulid, 'first_name' => $user->first_name, 'last_name' => $user->last_name,
                'email' => $user->email, 'locale' => $user->locale, 'two_factor_enabled' => (bool) $user->two_factor_confirmed_at,
                'two_factor_required' => RequireTwoFactor::required(), // sans elle, l'application reste fermée
                'is_platform_admin' => (bool) $user->is_platform_admin,
            ],
            'cabinets' => $cabinets,
            'cabinet' => [
                'ulid' => $cabinet->ulid, 'name' => $cabinet->name, 'timezone' => $cabinet->timezone,
                'message_credit_balance' => $cabinet->message_credit_balance,
            ],
            'messaging' => \App\Messaging\Messenger::automatic() ? 'auto' : 'manual',
            'roles' => $user->getRoleNames(),
            'permissions' => $user->getAllPermissions()->pluck('name'),
        ];
    }
}

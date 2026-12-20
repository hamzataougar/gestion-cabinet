<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\Audit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\Validation\ValidationException;

class PasswordResetController extends Controller
{
    /** Même réponse que le compte existe ou non : on ne révèle pas quels emails sont inscrits. */
    public function send(Request $request)
    {
        $data = $request->validate(['email' => 'required|email|max:190']);
        Password::sendResetLink(['email' => mb_strtolower($data['email'])]);

        return response()->noContent();
    }

    public function reset(Request $request)
    {
        $data = $request->validate([
            'token' => 'required|string',
            'email' => 'required|email',
            'password' => ['required', 'confirmed', PasswordRule::min(10)->letters()->numbers()],
        ]);
        $data['email'] = mb_strtolower($data['email']);

        $status = Password::reset($data, function (User $user, string $password) {
            $user->forceFill(['password' => $password, 'remember_token' => Str::random(60)])->save();
            Audit::log('update', $user, null, ['password_reset' => true]);
        });

        if ($status !== Password::PASSWORD_RESET) {
            throw ValidationException::withMessages(['email' => 'Ce lien n’est plus valable. Faites une nouvelle demande.']);
        }

        return response()->noContent();
    }
}

<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Mail\InvitationMail;
use App\Models\Cabinet;
use App\Models\CabinetUser;
use App\Models\Invitation;
use App\Models\OnlineBookingSetting;
use App\Models\Practitioner;
use App\Models\Schedule;
use App\Models\User;
use App\Support\Audit;
use App\Support\CurrentCabinet;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

/** Équipe du cabinet : invitations par e-mail, rôles, désactivation. Le titulaire ne peut être ni rétrogradé ni désactivé. */
class TeamController extends Controller
{
    public const ROLES = ['practitioner' => 'médecin', 'secretary' => 'secrétaire', 'nurse' => 'infirmier(ère)', 'accountant' => 'comptable'];

    private function seatsLeft(Cabinet $cabinet): ?int
    {
        $max = DB::table('licenses')->where('cabinet_id', $cabinet->id)->value('max_practitioners');

        return $max === null ? null : $max - Practitioner::where('is_active', true)->count()
            - DB::table('invitations')->where('cabinet_id', $cabinet->id)->where('role', 'practitioner')->whereNull('accepted_at')->where('expires_at', '>', now())->count();
    }

    public function invite(Request $request)
    {
        $cabinet = app(CurrentCabinet::class)->get();
        $data = $request->validate(['email' => 'required|email|max:190', 'role' => 'required|in:'.implode(',', array_keys(self::ROLES))]);
        $email = mb_strtolower($data['email']);

        $member = User::where('email', $email)->first();
        if ($member && CabinetUser::where('cabinet_id', $cabinet->id)->where('user_id', $member->id)->exists()) {
            throw ValidationException::withMessages(['email' => 'Cette personne fait déjà partie de l’équipe.']);
        }
        if ($data['role'] === 'practitioner' && ($left = $this->seatsLeft($cabinet)) !== null && $left <= 0) {
            throw ValidationException::withMessages(['role' => 'Votre licence ne permet pas d’ajouter un médecin. Contactez-nous pour l’étendre.']);
        }

        $token = Str::random(48);
        DB::table('invitations')->where('cabinet_id', $cabinet->id)->where('email', $email)->whereNull('accepted_at')->delete();
        $inv = Invitation::create(['cabinet_id' => $cabinet->id, 'email' => $email, 'role' => $data['role'], 'token_hash' => hash('sha256', $token),
            'invited_by' => $request->user()->id, 'expires_at' => now()->addDays(7)]);
        Mail::to($email)->send(new InvitationMail($cabinet->name, $request->user()->first_name.' '.$request->user()->last_name,
            self::ROLES[$data['role']], rtrim(config('app.url'), '/').'/invitation/'.$token));
        Audit::log('create', $inv, null, ['email' => $email, 'role' => $data['role']]);

        return app(SettingsController::class)->show();
    }

    public function revoke(int $invitation)
    {
        DB::table('invitations')->where('cabinet_id', app(CurrentCabinet::class)->id())->where('id', $invitation)->whereNull('accepted_at')->delete();

        return app(SettingsController::class)->show();
    }

    public function update(Request $request, string $user)
    {
        $cabinet = app(CurrentCabinet::class)->get();
        $data = $request->validate(['role' => 'sometimes|in:'.implode(',', array_keys(self::ROLES)), 'status' => 'sometimes|in:active,disabled',
            'job_title' => 'sometimes|nullable|string|max:80']);
        $target = User::where('ulid', $user)->firstOrFail();
        $link = CabinetUser::where('cabinet_id', $cabinet->id)->where('user_id', $target->id)->firstOrFail();
        if ($link->is_owner || $target->id === $request->user()->id) {
            abort_if(isset($data['role']) || isset($data['status']), 422, 'Vous ne pouvez pas modifier le rôle ou l’accès du titulaire ni le vôtre.');
        }

        DB::transaction(function () use ($data, $target, $link) {
            if (array_key_exists('job_title', $data)) {
                $link->update(['job_title' => $data['job_title']]);
            }
            if (isset($data['status'])) {
                $link->update(['status' => $data['status']]); // effet immédiat : SetCurrentCabinet exige un lien actif
                Practitioner::where('user_id', $target->id)->update(['is_active' => $data['status'] === 'active']);
            }
            if (isset($data['role'])) {
                $target->syncRoles([$data['role']]);
            }
        });
        Audit::log('update', $target, null, $data);

        return app(SettingsController::class)->show();
    }

    // ---------- Public : acceptation de l'invitation ----------

    private function pending(string $token): Invitation
    {
        $inv = Invitation::where('token_hash', hash('sha256', $token))->whereNull('accepted_at')->where('expires_at', '>', now())->first();
        abort_unless($inv, 404, 'Invitation invalide ou expirée.');

        return $inv;
    }

    public function showInvitation(string $token)
    {
        $inv = $this->pending($token);

        return ['email' => $inv->email, 'role' => $inv->role, 'cabinet' => Cabinet::find($inv->cabinet_id)?->name,
            'existing_account' => User::where('email', $inv->email)->exists()];
    }

    public function accept(Request $request, string $token)
    {
        $inv = $this->pending($token);
        $user = User::where('email', $inv->email)->first();
        $data = $user
            ? $request->validate(['password' => 'required|string'])
            : $request->validate(['first_name' => 'required|string|max:80', 'last_name' => 'required|string|max:80',
                'password' => ['required', 'confirmed', Password::min(10)->letters()->numbers()]]);
        if ($user && ! Hash::check($data['password'], $user->password)) {
            throw ValidationException::withMessages(['password' => 'Mot de passe incorrect pour ce compte.']);
        }

        DB::transaction(function () use (&$user, $inv, $data) {
            $user ??= User::create(['first_name' => $data['first_name'], 'last_name' => $data['last_name'], 'email' => $inv->email,
                'password' => $data['password'], 'email_verified_at' => now()]);
            $cabinet = Cabinet::find($inv->cabinet_id);
            app(CurrentCabinet::class)->set($cabinet);
            $owner = $inv->role === 'owner'; // cabinet ouvert depuis le back-office : le titulaire est aussi médecin
            CabinetUser::create(['cabinet_id' => $cabinet->id, 'user_id' => $user->id, 'status' => 'active', 'joined_at' => now(), 'is_owner' => $owner]);
            $user->assignRole($owner ? ['owner', 'practitioner'] : $inv->role);
            if (($owner || $inv->role === 'practitioner') && ! Practitioner::where('user_id', $user->id)->exists()) {
                $p = Practitioner::create(['user_id' => $user->id, 'title' => 'Dr', 'first_name' => $user->first_name, 'last_name' => $user->last_name]);
                if ($owner) { // horaires de départ, modifiables dans les paramètres
                    foreach (range(1, 5) as $d) {
                        Schedule::create(['practitioner_id' => $p->id, 'weekday' => $d, 'start_time' => '09:00', 'end_time' => '13:00']);
                        Schedule::create(['practitioner_id' => $p->id, 'weekday' => $d, 'start_time' => '15:00', 'end_time' => '19:00']);
                    }
                    OnlineBookingSetting::create(['practitioner_id' => $p->id, 'is_enabled' => true, 'requires_confirmation' => true]);
                }
            }
            $inv->update(['accepted_at' => now()]);
        });

        if ($user->two_factor_confirmed_at) { // le mot de passe seul ne suffit pas : passage par l'écran de connexion
            return response()->json(['login_required' => true]);
        }
        if ($request->hasSession()) { // connexion directe depuis l'application (cookie de session)
            Auth::guard('web')->login($user);
            $request->session()->regenerate();
        }

        return response()->noContent();
    }
}

<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Cabinet;
use App\Support\Audit;
use App\Support\CabinetProvisioner;
use App\Support\SiteCache;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * Back-office de la plateforme : ouverture des cabinets clients, licence, forfait annuel, crédits de messages.
 * Hors du middleware « cabinet » : requêtes en DB:: (sans filtre par cabinet), chaque écriture est tracée.
 */
class AdminController extends Controller
{
    public function overview()
    {
        $owners = DB::table('cabinet_user')->join('users', 'users.id', '=', 'cabinet_user.user_id')->where('cabinet_user.is_owner', true)
            ->get(['cabinet_user.cabinet_id', 'users.first_name', 'users.last_name', 'users.email', 'users.two_factor_confirmed_at'])->keyBy('cabinet_id');
        $invites = DB::table('invitations')->where('role', 'owner')->whereNull('accepted_at')->get(['cabinet_id', 'email', 'expires_at'])->keyBy('cabinet_id');
        $licenses = DB::table('licenses')->join('plans', 'plans.id', '=', 'licenses.plan_id')
            ->get(['licenses.cabinet_id', 'plans.code', 'plans.name', 'licenses.purchased_on', 'licenses.price_paid', 'licenses.max_practitioners'])->keyBy('cabinet_id');
        $contracts = DB::table('service_contracts')->orderBy('ends_on')->get(['cabinet_id', 'ends_on', 'status'])->keyBy('cabinet_id');
        $sites = DB::table('sites')->join('site_domains', fn ($j) => $j->on('site_domains.site_id', '=', 'sites.id')->where('site_domains.is_primary', true))
            ->get(['sites.cabinet_id', 'sites.status', 'site_domains.hostname'])->keyBy('cabinet_id');
        $lastLogin = DB::table('cabinet_user')->join('users', 'users.id', '=', 'cabinet_user.user_id')
            ->groupBy('cabinet_user.cabinet_id')->selectRaw('cabinet_user.cabinet_id, max(users.last_login_at) as at')->pluck('at', 'cabinet_id');
        $appts = DB::table('appointments')->where('starts_at', '>=', now()->subDays(30))->groupBy('cabinet_id')->selectRaw('cabinet_id, count(*) n')->pluck('n', 'cabinet_id');

        $cabinets = DB::table('cabinets')->leftJoin('cities', 'cities.id', '=', 'cabinets.city_id')->whereNull('cabinets.deleted_at')
            ->orderByDesc('cabinets.id')->get(['cabinets.id', 'cabinets.ulid', 'cabinets.name', 'cabinets.slug', 'cabinets.status',
                'cabinets.message_credit_balance', 'cabinets.created_at', 'cities.name_fr as city'])
            ->map(function ($c) use ($owners, $invites, $licenses, $contracts, $sites, $lastLogin, $appts) {
                $o = $owners[$c->id] ?? null;
                $site = $sites[$c->id] ?? null;
                $contract = $contracts[$c->id] ?? null;

                return [
                    'ulid' => $c->ulid, 'name' => $c->name, 'slug' => $c->slug, 'city' => $c->city, 'status' => $c->status,
                    'credits' => (int) $c->message_credit_balance, 'created_at' => $c->created_at,
                    'owner' => $o ? ['name' => trim("$o->first_name $o->last_name"), 'email' => $o->email, 'two_factor' => (bool) $o->two_factor_confirmed_at] : null,
                    'pending_invitation' => ! $o && isset($invites[$c->id]) ? ['email' => $invites[$c->id]->email, 'expires_at' => $invites[$c->id]->expires_at] : null,
                    'license' => $licenses[$c->id] ?? null,
                    'contract' => $contract ? ['ends_on' => $contract->ends_on, 'expired' => $contract->ends_on < \App\Support\Tz::now()->startOfDay()->toDateString()] : null,
                    'site' => $site ? ['status' => $site->status, 'url' => 'http://'.$site->hostname] : null,
                    'last_login_at' => $lastLogin[$c->id] ?? null,
                    'appointments_30d' => (int) ($appts[$c->id] ?? 0),
                ];
            });

        return [
            'cabinets' => $cabinets,
            'messaging' => \App\Messaging\Messenger::automatic() ? 'auto' : 'manual',
            'plans' => DB::table('plans')->where('is_active', true)->whereIn('type', ['license', 'credit_pack'])->get(['code', 'name', 'type', 'credits']),
            'cities' => DB::table('cities')->orderBy('name_fr')->get(['id', 'name_fr']),
            'base_domain' => config('services.sites.base_domain'),
        ];
    }

    public function store(Request $request, CabinetProvisioner $provisioner)
    {
        $data = $request->validate([
            'name' => 'required|string|max:150',
            'slug' => ['required', 'string', 'min:3', 'max:60', 'regex:/^[a-z0-9]+(-[a-z0-9]+)*$/', Rule::notIn(['app', 'api', 'mail', 'www', 'admin']),
                Rule::unique('cabinets', 'slug')],
            'city_id' => 'required|exists:cities,id',
            'phone' => 'nullable|string|max:20',
            'owner_email' => 'required|email|max:190',
            'license_plan' => ['required', Rule::exists('plans', 'code')->where('type', 'license')],
            'price_paid' => 'required|numeric|min:0|max:1000000',
            'contract_months' => 'required|integer|min:1|max:36',
            'credits' => 'required|integer|min:0|max:100000',
            'notes' => 'nullable|string|max:1000',
        ]);
        abort_if(DB::table('site_domains')->where('hostname', CabinetProvisioner::hostFor($data['slug']))->exists(), 422, 'Cette adresse de site est déjà prise.');

        $cabinet = $provisioner->create($data, $request->user());
        Audit::log('create', $cabinet, null, ['admin' => true, 'license' => $data['license_plan']]);

        return response()->json(['ulid' => $cabinet->ulid], 201);
    }

    public function credits(Request $request, string $ulid, CabinetProvisioner $provisioner)
    {
        $cabinet = $this->cabinet($ulid);
        $data = $request->validate(['amount' => 'required|integer|between:-100000,100000|not_in:0', 'type' => 'required|in:purchase,bonus,adjustment']);
        $balance = $provisioner->addCredits($cabinet, (int) $data['amount'], $data['type'], $request->user());
        Audit::log('update', $cabinet, null, ['credits' => $data['amount'], 'type' => $data['type']]);

        return ['credits' => $balance];
    }

    /** Renouvelle le forfait annuel : prolonge à partir de la fin actuelle (ou d'aujourd'hui s'il a expiré). */
    public function renew(Request $request, string $ulid)
    {
        $cabinet = $this->cabinet($ulid);
        $data = $request->validate(['months' => 'required|integer|min:1|max:36']);
        $contract = DB::table('service_contracts')->where('cabinet_id', $cabinet->id)->orderByDesc('ends_on')->first();
        $from = $contract && $contract->ends_on >= \App\Support\Tz::now()->startOfDay()->toDateString() ? \Carbon\Carbon::parse($contract->ends_on) : \App\Support\Tz::now()->startOfDay();
        $ends = $from->copy()->addMonths((int) $data['months'])->toDateString();
        if ($contract) {
            DB::table('service_contracts')->where('id', $contract->id)->update(['ends_on' => $ends, 'status' => 'active', 'updated_at' => now()]);
        } else {
            DB::table('service_contracts')->insert(['cabinet_id' => $cabinet->id, 'plan_id' => DB::table('plans')->where('code', 'annual_service')->value('id'),
                'starts_on' => \App\Support\Tz::now()->startOfDay()->toDateString(), 'ends_on' => $ends, 'status' => 'active', 'created_at' => now(), 'updated_at' => now()]);
        }
        Audit::log('update', $cabinet, null, ['contract_ends_on' => $ends]);

        return ['ends_on' => $ends];
    }

    /** Suspendre coupe l'accès au tableau de bord et met le site hors ligne ; réactiver rétablit les deux. */
    public function status(Request $request, string $ulid)
    {
        $cabinet = $this->cabinet($ulid);
        $data = $request->validate(['status' => 'required|in:active,suspended']);
        $cabinet->update(['status' => $data['status']]);
        Audit::log('update', $cabinet, null, ['status' => $data['status']]);
        $this->flushSite($cabinet);

        return ['status' => $data['status']];
    }

    public function resendInvitation(Request $request, string $ulid, CabinetProvisioner $provisioner)
    {
        $cabinet = $this->cabinet($ulid);
        $email = DB::table('invitations')->where('cabinet_id', $cabinet->id)->where('role', 'owner')->whereNull('accepted_at')->orderByDesc('id')->value('email');
        abort_unless($email, 422, 'Le titulaire a déjà accepté son invitation.');
        $provisioner->invite($cabinet, $email, $request->user());

        return response()->noContent();
    }

    private function cabinet(string $ulid): Cabinet
    {
        return Cabinet::where('ulid', $ulid)->firstOrFail();
    }

    private function flushSite(Cabinet $cabinet): void
    {
        $site = \App\Models\Site::withoutGlobalScopes()->where('cabinet_id', $cabinet->id)->first();
        if ($site) {
            SiteCache::flush($site);
        }
    }
}

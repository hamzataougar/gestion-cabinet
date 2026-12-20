<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Patient;
use App\Models\User;
use App\Support\CurrentCabinet;
use App\Support\Tz;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Journal des accès, en lecture seule : « qui a ouvert ce dossier, et quand ? » (loi 09-08). */
class AuditController extends Controller
{
    public function index(Request $request)
    {
        $data = $request->validate(['patient' => 'nullable|string', 'user' => 'nullable|string', 'action' => 'nullable|in:view,create,update,delete,export,print,login,login_failed',
            'from' => 'nullable|date_format:Y-m-d', 'to' => 'nullable|date_format:Y-m-d']);
        $id = app(CurrentCabinet::class)->id();
        $members = DB::table('cabinet_user')->where('cabinet_id', $id)->pluck('user_id');

        // La connexion précède le choix du cabinet : on la rattache par l'utilisateur.
        $q = DB::table('audit_logs')->where(fn ($w) => $w->where('audit_logs.cabinet_id', $id)
            ->orWhere(fn ($x) => $x->whereNull('audit_logs.cabinet_id')->where('subject_type', 'User')->whereIn('subject_id', $members)->whereIn('action', ['login', 'login_failed'])));
        if (! empty($data['patient'])) {
            $q->where('patient_id', Patient::withTrashed()->where('ulid', $data['patient'])->firstOrFail()->id);
        }
        if (! empty($data['user'])) {
            $q->where('user_id', User::whereIn('id', $members)->where('ulid', $data['user'])->firstOrFail()->id);
        }
        if (! empty($data['action'])) {
            $q->where('action', $data['action']);
        }
        if (! empty($data['from'])) {
            $q->where('audit_logs.created_at', '>=', CarbonImmutable::parse($data['from'], Tz::zone())->startOfDay()->utc());
        }
        if (! empty($data['to'])) {
            $q->where('audit_logs.created_at', '<=', CarbonImmutable::parse($data['to'], Tz::zone())->endOfDay()->utc());
        }
        $page = $q->orderByDesc('audit_logs.id')->paginate(50);
        $rows = collect($page->items());
        $users = User::whereIn('id', $rows->pluck('user_id')->merge($rows->where('subject_type', 'User')->pluck('subject_id'))->filter()->unique())->get()->keyBy('id');
        $patients = Patient::withTrashed()->whereIn('id', $rows->pluck('patient_id')->filter()->unique())->get()->keyBy('id');

        return [
            'data' => $rows->map(function ($r) use ($users, $patients) {
                $u = $users[$r->user_id] ?? ($r->subject_type === 'User' ? ($users[$r->subject_id] ?? null) : null);
                $p = $patients[$r->patient_id] ?? null;

                return ['id' => $r->id, 'at' => Tz::local(CarbonImmutable::parse($r->created_at, 'UTC')), 'action' => $r->action, 'subject' => $r->subject_type,
                    'user' => $u ? trim("$u->first_name $u->last_name") : null, 'patient' => $p ? ['ulid' => $p->ulid, 'name' => "$p->first_name $p->last_name"] : null, 'ip' => $r->ip_address];
            }),
            'users' => User::whereIn('id', $members)->orderBy('last_name')->get()->map(fn ($u) => ['ulid' => $u->ulid, 'name' => "$u->first_name $u->last_name"]),
            'meta' => ['total' => $page->total(), 'page' => $page->currentPage(), 'last_page' => $page->lastPage()],
        ];
    }
}

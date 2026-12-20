<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ContactMessage;
use App\Models\CreditTransaction;
use App\Models\MessageLog;
use App\Models\ReminderRule;
use App\Support\CurrentCabinet;
use App\Support\Tz;
use Illuminate\Http\Request;

/** Rappels WhatsApp/SMS, crédits et messages reçus depuis le site. */
class CommunicationController extends Controller
{
    public function index(Request $request)
    {
        $logs = MessageLog::with(['patient', 'appointment'])->orderByDesc('created_at')->limit(50)->get();

        return [
            'credits' => app(CurrentCabinet::class)->get()->message_credit_balance,
            'stats' => MessageLog::where('created_at', '>=', now()->subDays(30))->selectRaw('status, count(*) n')->groupBy('status')->pluck('n', 'status'),
            'logs' => $logs->map(fn ($l) => [
                'id' => $l->id, 'channel' => $l->channel->value, 'status' => $l->status->value, 'template_key' => $l->template_key,
                'direction' => $l->direction->value, 'error' => $l->error, 'created_at' => Tz::local($l->created_at),
                'appointment' => $l->appointment ? ['starts_at' => Tz::local($l->appointment->starts_at), 'status' => $l->appointment->status->value] : null,
                'sent_at' => Tz::local($l->sent_at), 'read_at' => Tz::local($l->read_at), 'patient' => Presenters::patientSummary($l->patient),
            ]),
            'transactions' => CreditTransaction::where('type', '!=', 'usage')->orderByDesc('created_at')->limit(10)->get()
                ->map(fn ($t) => ['type' => $t->type->value, 'amount' => $t->amount, 'balance_after' => $t->balance_after, 'created_at' => Tz::local($t->created_at)]),
            'rules' => ReminderRule::all()->map(fn ($r) => ['id' => $r->id, 'channel' => $r->channel->value, 'minutes_before' => $r->minutes_before, 'is_active' => $r->is_active]),
            'inbox' => ContactMessage::where('status', '!=', 'archived')->orderByRaw("status = 'new' desc")->orderByDesc('created_at')->limit(30)->get()->map(fn ($m) => [
                'id' => $m->id, 'name' => $m->name, 'phone' => $m->phone, 'email' => $m->email, 'subject' => $m->subject,
                'message' => $m->message, 'status' => $m->status->value, 'created_at' => Tz::local($m->created_at),
            ]),
        ];
    }

    public function updateContact(Request $request, ContactMessage $contactMessage)
    {
        $data = $request->validate(['status' => 'required|in:new,read,archived']);
        $contactMessage->update($data);

        return ['id' => $contactMessage->id, 'status' => $contactMessage->status->value];
    }
}

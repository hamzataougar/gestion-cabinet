<?php

namespace App\Support;

use App\Messaging\Gateway;
use App\Messaging\LogGateway;
use App\Messaging\Messenger;
use App\Models\MessageTemplate;
use App\Models\PhoneVerification;
use Illuminate\Validation\ValidationException;

/**
 * Code à 6 chiffres envoyé par WhatsApp pour vérifier le numéro d'un visiteur avant de réserver.
 * Envoi à la charge de la plateforme (pas de crédit du cabinet). Les patients sans WhatsApp passent par
 * une demande « non vérifiée », que le cabinet confirme par téléphone : c'est l'alternative au SMS.
 */
class PhoneCode
{
    public const MINUTES = 10;

    private const MAX_ATTEMPTS = 5;

    /** Actif si le réglage le demande et qu'un envoi réel est possible (ou en développement, où le code s'affiche). */
    public static function enabled(): bool
    {
        return Messenger::automatic() && config('app.booking_phone_verification') && (! app(Gateway::class) instanceof LogGateway || ! app()->isProduction());
    }

    private static function hash(string $phone, string $code): string
    {
        return hash_hmac('sha256', $phone.'|'.$code, config('app.key'));
    }

    /** Envoie un nouveau code ; l'ancien ne marche plus. Retourne le code seulement en local, sans fournisseur. */
    public static function send(string $phone, string $locale): ?string
    {
        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $tpl = MessageTemplate::whereNull('cabinet_id')->where('template_key', 'phone_verification')->where('channel', 'whatsapp')
            ->orderByRaw('locale = ? desc', [$locale])->firstOrFail();
        $gateway = app(Gateway::class);
        $gateway->sendCode(Phone::intl($phone), $tpl->provider_template_name, $tpl->locale, $code, Messenger::render($tpl->body, [$code]));

        PhoneVerification::where('phone', $phone)->whereNull('verified_at')->update(['expires_at' => now()]);
        PhoneVerification::create(['phone' => $phone, 'code_hash' => self::hash($phone, $code), 'attempts' => 0, 'expires_at' => now()->addMinutes(self::MINUTES)]);

        return $gateway instanceof LogGateway && app()->isLocal() ? $code : null;
    }

    /** Vérifie le code. Il reste valable jusqu'à l'expiration tant que la réservation n'a pas abouti (créneau pris, etc.). */
    public static function check(string $phone, string $code): PhoneVerification
    {
        $v = PhoneVerification::where('phone', $phone)->whereNull('verified_at')->where('expires_at', '>', now())->latest('id')->first();
        // Compté avant la comparaison, en une requête : des essais simultanés ne contournent pas la limite.
        if (! $v || ! PhoneVerification::whereKey($v->id)->where('attempts', '<', self::MAX_ATTEMPTS)->increment('attempts')) {
            throw ValidationException::withMessages(['code' => 'Code expiré. Demandez un nouveau code.']);
        }
        if (! hash_equals($v->code_hash, self::hash($phone, $code))) {
            throw ValidationException::withMessages(['code' => 'Code incorrect.']);
        }
        PhoneVerification::whereKey($v->id)->update(['attempts' => 0]);

        return $v;
    }
}

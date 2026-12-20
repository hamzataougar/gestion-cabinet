<?php

namespace App\Support;

use App\Models\User;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;
use chillerlan\QRCode\Output\QRMarkupSVG;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use PragmaRX\Google2FA\Google2FA;

/** Double authentification TOTP (RFC 6238) : secret chiffré en base, codes de secours à usage unique. */
class TwoFactor
{
    public function __construct(private Google2FA $g = new Google2FA) {}

    public function newSecret(): string
    {
        return $this->g->generateSecretKey(32);
    }

    public function qrSvg(User $user, string $secret): string
    {
        $uri = $this->g->getQRCodeUrl('Tabib Pro', $user->email, $secret);

        return (new QRCode(new QROptions(['outputInterface' => QRMarkupSVG::class, 'outputBase64' => true, 'addQuietzone' => true])))->render($uri);
    }

    /** Fenêtre ±30 s ; un même code ne peut servir deux fois (rejeu). */
    public function verify(User $user, string $code, ?string $secret = null): bool
    {
        $code = preg_replace('/\D/', '', $code);
        $secret ??= $user->two_factor_secret;
        if (strlen($code) !== 6 || ! $secret) {
            return false;
        }
        $key = "2fa-used:{$user->id}:$code";
        if (Cache::has($key) || ! $this->g->verifyKey($secret, $code, 1)) {
            return false;
        }
        Cache::put($key, true, 120);

        return true;
    }

    /** @return string[] */
    public function newRecoveryCodes(): array
    {
        return collect(range(1, 8))->map(fn () => Str::lower(Str::random(5).'-'.Str::random(5)))->all();
    }

    public function useRecoveryCode(User $user, string $code): bool
    {
        $codes = json_decode((string) $user->two_factor_recovery_codes, true) ?: [];
        $code = Str::lower(trim($code));
        foreach ($codes as $i => $c) {
            if (hash_equals($c, $code)) {
                unset($codes[$i]);
                $user->forceFill(['two_factor_recovery_codes' => json_encode(array_values($codes))])->save();

                return true;
            }
        }

        return false;
    }
}

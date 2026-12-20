<?php

namespace App\Support;

/** Numéros marocains : stockés au format national (0612345678), envoyés au format international (212612345678). */
class Phone
{
    public static function local(string $raw): string
    {
        $d = preg_replace('/\D/', '', $raw);
        if (str_starts_with($d, '00212')) {
            return '0'.substr($d, 5);
        }
        if (str_starts_with($d, '212') && strlen($d) === 12) {
            return '0'.substr($d, 3);
        }

        return $d;
    }

    public static function intl(string $raw): string
    {
        return '212'.substr(self::local($raw), 1);
    }

    public static function isValid(string $raw): bool
    {
        return (bool) preg_match('/^0[5-7]\d{8}$/', self::local($raw));
    }

    /** 05… est un fixe : pas de WhatsApp. */
    public static function isMobile(?string $raw): bool
    {
        return $raw !== null && (bool) preg_match('/^0[67]\d{8}$/', self::local($raw));
    }
}

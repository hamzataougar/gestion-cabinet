<?php

namespace App\Support;

use Carbon\CarbonImmutable;
use DateTimeInterface;

/** Les dates sont stockées en UTC et présentées dans le fuseau du cabinet. */
class Tz
{
    public static function zone(): string
    {
        return app(CurrentCabinet::class)->get()?->timezone ?? 'Africa/Casablanca';
    }

    public static function now(): CarbonImmutable
    {
        return CarbonImmutable::now(self::zone());
    }

    public static function local(?DateTimeInterface $d): ?string
    {
        return $d ? CarbonImmutable::instance($d)->setTimezone(self::zone())->toIso8601String() : null;
    }
}

<?php

namespace App\Models\Concerns;

use Illuminate\Support\Str;

/**
 * Identifiant public non devinable (ULID) utilisé dans les URL et l'API.
 * L'id auto-incrémenté reste interne et n'est jamais exposé.
 */
trait HasPublicUlid
{
    public static function bootHasPublicUlid(): void
    {
        static::creating(function ($model) {
            if (empty($model->ulid)) {
                $model->ulid = (string) Str::ulid();
            }
        });
    }

    public function getRouteKeyName(): string
    {
        return 'ulid';
    }
}

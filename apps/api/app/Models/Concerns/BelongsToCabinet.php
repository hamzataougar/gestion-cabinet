<?php

namespace App\Models\Concerns;

use App\Models\Cabinet;
use App\Support\CurrentCabinet;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Isolation entre cabinets.
 * - Toute requête est filtrée sur le cabinet courant.
 * - cabinet_id est rempli automatiquement à la création.
 * - Sans cabinet courant (requête web), aucune ligne n'est renvoyée : on échoue fermé.
 * La console (seeders, commandes) n'est pas filtrée tant qu'aucun cabinet n'est défini.
 */
trait BelongsToCabinet
{
    public static function bootBelongsToCabinet(): void
    {
        static::addGlobalScope('cabinet', function (Builder $builder) {
            $current = app(CurrentCabinet::class);
            if ($current->id() !== null) {
                $builder->where($builder->getModel()->qualifyColumn('cabinet_id'), $current->id());
            } elseif (! app()->runningInConsole() || $current->isEnforced()) {
                $builder->whereRaw('1 = 0');
            }
        });

        static::creating(function ($model) {
            $current = app(CurrentCabinet::class);
            if (empty($model->cabinet_id) && $current->id() !== null) {
                $model->cabinet_id = $current->id();
            }
        });
    }

    public function cabinet(): BelongsTo
    {
        return $this->belongsTo(Cabinet::class, 'cabinet_id');
    }
}

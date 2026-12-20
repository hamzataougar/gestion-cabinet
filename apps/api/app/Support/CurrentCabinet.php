<?php

namespace App\Support;

use App\Models\Cabinet;

/** Cabinet de la requête en cours (enregistré en singleton « scoped » : remis à zéro à chaque requête). */
class CurrentCabinet
{
    private ?Cabinet $cabinet = null;

    private bool $enforced = false;

    public function set(?Cabinet $cabinet): void
    {
        $this->cabinet = $cabinet;
        $this->enforced = true;
        if ($cabinet) {
            setPermissionsTeamId($cabinet->id);
        }
    }

    public function get(): ?Cabinet
    {
        return $this->cabinet;
    }

    public function id(): ?int
    {
        return $this->cabinet?->id;
    }

    public function isEnforced(): bool
    {
        return $this->enforced;
    }
}

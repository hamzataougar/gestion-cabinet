<?php

namespace App\Models;

use App\Enums\ContractStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Table `service_contracts`. Généré depuis docs/database/schema.dbml. */
class ServiceContract extends Model
{
    use HasFactory;

    protected $fillable = [
        'cabinet_id',
        'plan_id',
        'starts_on',
        'ends_on',
        'auto_renew',
        'status',
        'last_reminder_at',
    ];

    protected function casts(): array
    {
        return [
            'starts_on' => 'date',
            'ends_on' => 'date',
            'auto_renew' => 'boolean',
            'status' => ContractStatus::class,
            'last_reminder_at' => 'datetime',
        ];
    }

    public function cabinet(): BelongsTo
    {
        return $this->belongsTo(Cabinet::class, 'cabinet_id');
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class, 'plan_id');
    }
}

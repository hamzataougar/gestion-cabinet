<?php

namespace App\Models;

use App\Enums\ConsentType;
use App\Models\Concerns\BelongsToCabinet;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Table `consents`. Généré depuis docs/database/schema.dbml. */
class Consent extends Model
{
    use HasFactory, BelongsToCabinet;

    const UPDATED_AT = null;

    protected $fillable = [
        'cabinet_id',
        'patient_id',
        'type',
        'given_at',
        'withdrawn_at',
        'collected_via',
        'proof',
    ];

    protected function casts(): array
    {
        return [
            'type' => ConsentType::class,
            'given_at' => 'datetime',
            'withdrawn_at' => 'datetime',
        ];
    }

    public function cabinet(): BelongsTo
    {
        return $this->belongsTo(Cabinet::class, 'cabinet_id');
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class, 'patient_id')->withTrashed();
    }
}

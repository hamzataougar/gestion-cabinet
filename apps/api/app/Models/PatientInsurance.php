<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCabinet;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Table `patient_insurances`. Généré depuis docs/database/schema.dbml. */
class PatientInsurance extends Model
{
    use HasFactory, BelongsToCabinet;

    protected $fillable = [
        'cabinet_id',
        'patient_id',
        'insurer_id',
        'membership_number',
        'relation',
        'insured_name',
        'valid_until',
        'is_primary',
    ];

    protected function casts(): array
    {
        return [
            'valid_until' => 'date',
            'is_primary' => 'boolean',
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

    public function insurer(): BelongsTo
    {
        return $this->belongsTo(Insurer::class, 'insurer_id');
    }

    public function amoClaims(): HasMany
    {
        return $this->hasMany(AmoClaim::class, 'patient_insurance_id');
    }
}

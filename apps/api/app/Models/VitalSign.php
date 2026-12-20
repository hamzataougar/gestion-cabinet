<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCabinet;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Table `vital_signs`. Généré depuis docs/database/schema.dbml. */
class VitalSign extends Model
{
    use HasFactory, BelongsToCabinet;

    const UPDATED_AT = null;

    protected $fillable = [
        'cabinet_id',
        'patient_id',
        'consultation_id',
        'measured_at',
        'weight_kg',
        'height_cm',
        'systolic',
        'diastolic',
        'heart_rate',
        'temperature_c',
        'spo2',
        'glycemia_g_l',
        'head_circumference_cm',
        'recorded_by',
    ];

    protected function casts(): array
    {
        return [
            'measured_at' => 'datetime',
            'weight_kg' => 'decimal:2',
            'height_cm' => 'decimal:1',
            'temperature_c' => 'decimal:1',
            'glycemia_g_l' => 'decimal:2',
            'head_circumference_cm' => 'decimal:1',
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

    public function consultation(): BelongsTo
    {
        return $this->belongsTo(Consultation::class, 'consultation_id');
    }

    public function recordedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}

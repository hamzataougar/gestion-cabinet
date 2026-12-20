<?php

namespace App\Models;

use App\Enums\RecordStatus;
use App\Models\Concerns\BelongsToCabinet;
use App\Models\Concerns\HasPublicUlid;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/** Table `consultations`. Généré depuis docs/database/schema.dbml. */
class Consultation extends Model
{
    use HasFactory, SoftDeletes, HasPublicUlid, BelongsToCabinet;

    protected $fillable = [
        'cabinet_id',
        'patient_id',
        'practitioner_id',
        'appointment_id',
        'started_at',
        'ended_at',
        'reason',
        'history',
        'examination',
        'diagnosis',
        'diagnosis_codes',
        'plan',
        'private_note',
        'status',
        'signed_at',
    ];

    protected function casts(): array
    {
        return [
            'started_at' => 'datetime',
            'ended_at' => 'datetime',
            'history' => 'encrypted',
            'examination' => 'encrypted',
            'diagnosis' => 'encrypted',
            'diagnosis_codes' => 'array',
            'plan' => 'encrypted',
            'private_note' => 'encrypted',
            'status' => RecordStatus::class,
            'signed_at' => 'datetime',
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

    public function practitioner(): BelongsTo
    {
        return $this->belongsTo(Practitioner::class, 'practitioner_id');
    }

    public function appointment(): BelongsTo
    {
        return $this->belongsTo(Appointment::class, 'appointment_id');
    }

    public function vitalSigns(): HasMany
    {
        return $this->hasMany(VitalSign::class, 'consultation_id');
    }

    public function documents(): HasMany
    {
        return $this->hasMany(Document::class, 'consultation_id');
    }

    public function prescriptions(): HasMany
    {
        return $this->hasMany(Prescription::class, 'consultation_id');
    }

    public function generatedDocuments(): HasMany
    {
        return $this->hasMany(GeneratedDocument::class, 'consultation_id');
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class, 'consultation_id');
    }

    public function amoClaims(): HasMany
    {
        return $this->hasMany(AmoClaim::class, 'consultation_id');
    }
}

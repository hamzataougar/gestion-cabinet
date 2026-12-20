<?php

namespace App\Models;

use App\Enums\Channel;
use App\Enums\PrescriptionStatus;
use App\Models\Concerns\BelongsToCabinet;
use App\Models\Concerns\HasPublicUlid;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/** Table `prescriptions`. Généré depuis docs/database/schema.dbml. */
class Prescription extends Model
{
    use HasFactory, SoftDeletes, HasPublicUlid, BelongsToCabinet;

    protected $fillable = [
        'cabinet_id',
        'patient_id',
        'practitioner_id',
        'consultation_id',
        'issued_on',
        'notes',
        'status',
        'verification_code',
        'pdf_path',
        'sent_at',
        'sent_via',
    ];

    protected function casts(): array
    {
        return [
            'issued_on' => 'date',
            'status' => PrescriptionStatus::class,
            'sent_at' => 'datetime',
            'sent_via' => Channel::class,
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

    public function consultation(): BelongsTo
    {
        return $this->belongsTo(Consultation::class, 'consultation_id');
    }

    public function prescriptionItems(): HasMany
    {
        return $this->hasMany(PrescriptionItem::class, 'prescription_id');
    }
}

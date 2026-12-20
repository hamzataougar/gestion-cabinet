<?php

namespace App\Models;

use App\Enums\HistoryType;
use App\Models\Concerns\BelongsToCabinet;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/** Table `medical_histories`. Généré depuis docs/database/schema.dbml. */
class MedicalHistory extends Model
{
    use HasFactory, SoftDeletes, BelongsToCabinet;

    protected $fillable = [
        'cabinet_id',
        'patient_id',
        'type',
        'label',
        'details',
        'severity',
        'started_on',
        'ended_on',
        'is_active',
        'recorded_by',
    ];

    protected function casts(): array
    {
        return [
            'type' => HistoryType::class,
            'details' => 'encrypted',
            'started_on' => 'date',
            'ended_on' => 'date',
            'is_active' => 'boolean',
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

    public function recordedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}

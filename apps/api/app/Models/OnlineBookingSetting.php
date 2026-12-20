<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCabinet;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Table `online_booking_settings`. Généré depuis docs/database/schema.dbml. */
class OnlineBookingSetting extends Model
{
    use HasFactory, BelongsToCabinet;

    const CREATED_AT = null;

    protected $fillable = [
        'cabinet_id',
        'practitioner_id',
        'is_enabled',
        'requires_confirmation',
        'min_notice_hours',
        'max_days_ahead',
        'cancellation_deadline_hours',
        'allow_new_patients',
        'message_fr',
        'message_ar',
    ];

    protected function casts(): array
    {
        return [
            'is_enabled' => 'boolean',
            'requires_confirmation' => 'boolean',
            'allow_new_patients' => 'boolean',
        ];
    }

    public function cabinet(): BelongsTo
    {
        return $this->belongsTo(Cabinet::class, 'cabinet_id');
    }

    public function practitioner(): BelongsTo
    {
        return $this->belongsTo(Practitioner::class, 'practitioner_id');
    }
}

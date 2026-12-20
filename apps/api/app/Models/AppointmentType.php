<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCabinet;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Table `appointment_types`. Généré depuis docs/database/schema.dbml. */
class AppointmentType extends Model
{
    use HasFactory, BelongsToCabinet;

    protected $fillable = [
        'cabinet_id',
        'practitioner_id',
        'name_fr',
        'name_ar',
        'duration_minutes',
        'color',
        'default_price',
        'is_bookable_online',
        'new_patients_only',
        'sort_order',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'default_price' => 'decimal:2',
            'is_bookable_online' => 'boolean',
            'new_patients_only' => 'boolean',
            'is_active' => 'boolean',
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

    public function appointments(): HasMany
    {
        return $this->hasMany(Appointment::class, 'appointment_type_id');
    }
}

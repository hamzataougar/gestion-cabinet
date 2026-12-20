<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCabinet;
use App\Models\Concerns\HasPublicUlid;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/** Table `practitioners`. Généré depuis docs/database/schema.dbml. */
class Practitioner extends Model
{
    use HasFactory, SoftDeletes, HasPublicUlid, BelongsToCabinet;

    protected $fillable = [
        'cabinet_id',
        'user_id',
        'specialty_id',
        'title',
        'first_name',
        'last_name',
        'inpe',
        'order_number',
        'signature_path',
        'stamp_path',
        'agenda_color',
        'default_fee',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'default_fee' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    public function cabinet(): BelongsTo
    {
        return $this->belongsTo(Cabinet::class, 'cabinet_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function specialty(): BelongsTo
    {
        return $this->belongsTo(Specialty::class, 'specialty_id');
    }

    public function appointmentTypes(): HasMany
    {
        return $this->hasMany(AppointmentType::class, 'practitioner_id');
    }

    public function schedules(): HasMany
    {
        return $this->hasMany(Schedule::class, 'practitioner_id');
    }

    public function scheduleExceptions(): HasMany
    {
        return $this->hasMany(ScheduleException::class, 'practitioner_id');
    }

    public function appointments(): HasMany
    {
        return $this->hasMany(Appointment::class, 'practitioner_id');
    }

    public function consultations(): HasMany
    {
        return $this->hasMany(Consultation::class, 'practitioner_id');
    }

    public function prescriptions(): HasMany
    {
        return $this->hasMany(Prescription::class, 'practitioner_id');
    }

    public function prescriptionTemplates(): HasMany
    {
        return $this->hasMany(PrescriptionTemplate::class, 'practitioner_id');
    }

    public function generatedDocuments(): HasMany
    {
        return $this->hasMany(GeneratedDocument::class, 'practitioner_id');
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class, 'practitioner_id');
    }

    public function posts(): HasMany
    {
        return $this->hasMany(Post::class, 'author_id');
    }

    public function insurers(): BelongsToMany
    {
        return $this->belongsToMany(Insurer::class, 'practitioner_insurer');
    }

    public function services(): BelongsToMany
    {
        return $this->belongsToMany(Service::class, 'practitioner_service');
    }

    public function fullName(): string
    {
        return trim($this->title.' '.$this->first_name.' '.$this->last_name);
    }
}

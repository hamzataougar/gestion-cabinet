<?php

namespace App\Models;

use App\Enums\AppointmentSource;
use App\Enums\Sex;
use App\Models\Concerns\BelongsToCabinet;
use App\Models\Concerns\HasPublicUlid;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;

/** Table `patients`. Généré depuis docs/database/schema.dbml. */
class Patient extends Model
{
    use HasFactory, SoftDeletes, HasPublicUlid, BelongsToCabinet;

    protected $fillable = [
        'cabinet_id',
        'file_number',
        'first_name',
        'last_name',
        'first_name_ar',
        'last_name_ar',
        'sex',
        'birth_date',
        'cin',
        'cin_hash',
        'phone',
        'phone_secondary',
        'email',
        'preferred_locale',
        'address',
        'city_id',
        'profession',
        'blood_group',
        'emergency_contact_name',
        'emergency_contact_phone',
        'referring_doctor',
        'notes',
        'source',
    ];

    protected function casts(): array
    {
        return [
            'sex' => Sex::class,
            'birth_date' => 'date',
            'cin' => 'encrypted',
            'notes' => 'encrypted',
            'source' => AppointmentSource::class,
        ];
    }

    public static function normalizeCin(string $cin): string
    {
        return strtoupper(preg_replace('/\s+/', '', $cin));
    }

    /** Empreinte avec clé : retrouve un patient par CIN sans déchiffrer, et sans être devinable hors du serveur. */
    public static function hashCin(string $cin): string
    {
        return hash_hmac('sha256', self::normalizeCin($cin), config('app.key'));
    }

    /** Prochain numéro de dossier. Compte aussi les dossiers archivés : leur numéro n'est jamais réattribué. À appeler dans une transaction. */
    public static function nextFileNumber(): string
    {
        return sprintf('P%05d', (int) static::withTrashed()->lockForUpdate()->max(DB::raw('cast(substring(file_number, 2) as unsigned)')) + 1);
    }

    public function cabinet(): BelongsTo
    {
        return $this->belongsTo(Cabinet::class, 'cabinet_id');
    }

    public function city(): BelongsTo
    {
        return $this->belongsTo(City::class, 'city_id');
    }

    public function appointments(): HasMany
    {
        return $this->hasMany(Appointment::class, 'patient_id');
    }

    public function patientInsurances(): HasMany
    {
        return $this->hasMany(PatientInsurance::class, 'patient_id');
    }

    public function consents(): HasMany
    {
        return $this->hasMany(Consent::class, 'patient_id');
    }

    public function consultations(): HasMany
    {
        return $this->hasMany(Consultation::class, 'patient_id');
    }

    public function medicalHistories(): HasMany
    {
        return $this->hasMany(MedicalHistory::class, 'patient_id');
    }

    public function vitalSigns(): HasMany
    {
        return $this->hasMany(VitalSign::class, 'patient_id');
    }

    public function currentTreatments(): HasMany
    {
        return $this->hasMany(CurrentTreatment::class, 'patient_id');
    }

    public function documents(): HasMany
    {
        return $this->hasMany(Document::class, 'patient_id');
    }

    public function prescriptions(): HasMany
    {
        return $this->hasMany(Prescription::class, 'patient_id');
    }

    public function generatedDocuments(): HasMany
    {
        return $this->hasMany(GeneratedDocument::class, 'patient_id');
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class, 'patient_id');
    }

    public function amoClaims(): HasMany
    {
        return $this->hasMany(AmoClaim::class, 'patient_id');
    }

    public function messageLogs(): HasMany
    {
        return $this->hasMany(MessageLog::class, 'patient_id');
    }

    public function auditLogs(): HasMany
    {
        return $this->hasMany(AuditLog::class, 'patient_id');
    }
}

<?php

namespace App\Models;

use App\Enums\CabinetStatus;
use App\Models\Concerns\HasPublicUlid;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/** Table `cabinets`. Généré depuis docs/database/schema.dbml. */
class Cabinet extends Model
{
    use HasFactory, SoftDeletes, HasPublicUlid;

    protected $fillable = [
        'name',
        'slug',
        'legal_name',
        'ice',
        'address',
        'city_id',
        'postal_code',
        'phone',
        'whatsapp_phone',
        'email',
        'latitude',
        'longitude',
        'logo_path',
        'timezone',
        'default_locale',
        'status',
        'trial_ends_at',
        'message_credit_balance',
    ];

    protected function casts(): array
    {
        return [
            'latitude' => 'decimal:6',
            'longitude' => 'decimal:6',
            'status' => CabinetStatus::class,
            'trial_ends_at' => 'datetime',
        ];
    }

    public function city(): BelongsTo
    {
        return $this->belongsTo(City::class, 'city_id');
    }

    public function cabinetUser(): HasMany
    {
        return $this->hasMany(CabinetUser::class, 'cabinet_id');
    }

    public function invitations(): HasMany
    {
        return $this->hasMany(Invitation::class, 'cabinet_id');
    }

    public function practitioners(): HasMany
    {
        return $this->hasMany(Practitioner::class, 'cabinet_id');
    }

    public function services(): HasMany
    {
        return $this->hasMany(Service::class, 'cabinet_id');
    }

    public function appointmentTypes(): HasMany
    {
        return $this->hasMany(AppointmentType::class, 'cabinet_id');
    }

    public function schedules(): HasMany
    {
        return $this->hasMany(Schedule::class, 'cabinet_id');
    }

    public function scheduleExceptions(): HasMany
    {
        return $this->hasMany(ScheduleException::class, 'cabinet_id');
    }

    public function onlineBookingSettings(): HasMany
    {
        return $this->hasMany(OnlineBookingSetting::class, 'cabinet_id');
    }

    public function appointments(): HasMany
    {
        return $this->hasMany(Appointment::class, 'cabinet_id');
    }

    public function patients(): HasMany
    {
        return $this->hasMany(Patient::class, 'cabinet_id');
    }

    public function patientInsurances(): HasMany
    {
        return $this->hasMany(PatientInsurance::class, 'cabinet_id');
    }

    public function consents(): HasMany
    {
        return $this->hasMany(Consent::class, 'cabinet_id');
    }

    public function consultations(): HasMany
    {
        return $this->hasMany(Consultation::class, 'cabinet_id');
    }

    public function medicalHistories(): HasMany
    {
        return $this->hasMany(MedicalHistory::class, 'cabinet_id');
    }

    public function vitalSigns(): HasMany
    {
        return $this->hasMany(VitalSign::class, 'cabinet_id');
    }

    public function currentTreatments(): HasMany
    {
        return $this->hasMany(CurrentTreatment::class, 'cabinet_id');
    }

    public function documents(): HasMany
    {
        return $this->hasMany(Document::class, 'cabinet_id');
    }

    public function prescriptions(): HasMany
    {
        return $this->hasMany(Prescription::class, 'cabinet_id');
    }

    public function prescriptionTemplates(): HasMany
    {
        return $this->hasMany(PrescriptionTemplate::class, 'cabinet_id');
    }

    public function documentTemplates(): HasMany
    {
        return $this->hasMany(DocumentTemplate::class, 'cabinet_id');
    }

    public function generatedDocuments(): HasMany
    {
        return $this->hasMany(GeneratedDocument::class, 'cabinet_id');
    }

    public function acts(): HasMany
    {
        return $this->hasMany(Act::class, 'cabinet_id');
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class, 'cabinet_id');
    }

    public function dailyClosings(): HasMany
    {
        return $this->hasMany(DailyClosing::class, 'cabinet_id');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class, 'cabinet_id');
    }

    public function amoClaims(): HasMany
    {
        return $this->hasMany(AmoClaim::class, 'cabinet_id');
    }

    public function messageTemplates(): HasMany
    {
        return $this->hasMany(MessageTemplate::class, 'cabinet_id');
    }

    public function reminderRules(): HasMany
    {
        return $this->hasMany(ReminderRule::class, 'cabinet_id');
    }

    public function messageLogs(): HasMany
    {
        return $this->hasMany(MessageLog::class, 'cabinet_id');
    }

    public function creditTransactions(): HasMany
    {
        return $this->hasMany(CreditTransaction::class, 'cabinet_id');
    }

    public function media(): HasMany
    {
        return $this->hasMany(Media::class, 'cabinet_id');
    }

    public function postCategories(): HasMany
    {
        return $this->hasMany(PostCategory::class, 'cabinet_id');
    }

    public function posts(): HasMany
    {
        return $this->hasMany(Post::class, 'cabinet_id');
    }

    public function faqs(): HasMany
    {
        return $this->hasMany(Faq::class, 'cabinet_id');
    }

    public function contactMessages(): HasMany
    {
        return $this->hasMany(ContactMessage::class, 'cabinet_id');
    }

    public function licenses(): HasMany
    {
        return $this->hasMany(License::class, 'cabinet_id');
    }

    public function serviceContracts(): HasMany
    {
        return $this->hasMany(ServiceContract::class, 'cabinet_id');
    }

    public function billingInvoices(): HasMany
    {
        return $this->hasMany(BillingInvoice::class, 'cabinet_id');
    }

    public function auditLogs(): HasMany
    {
        return $this->hasMany(AuditLog::class, 'cabinet_id');
    }
}

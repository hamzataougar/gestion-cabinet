<?php

namespace App\Models;

use App\Enums\DocTemplateType;
use App\Models\Concerns\BelongsToCabinet;
use App\Models\Concerns\HasPublicUlid;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/** Table `generated_documents`. Généré depuis docs/database/schema.dbml. */
class GeneratedDocument extends Model
{
    use HasFactory, SoftDeletes, HasPublicUlid, BelongsToCabinet;

    protected $fillable = [
        'cabinet_id',
        'patient_id',
        'practitioner_id',
        'consultation_id',
        'document_template_id',
        'type',
        'content',
        'issued_on',
        'verification_code',
        'pdf_path',
    ];

    protected function casts(): array
    {
        return [
            'type' => DocTemplateType::class,
            'content' => 'encrypted',
            'issued_on' => 'date',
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

    public function documentTemplate(): BelongsTo
    {
        return $this->belongsTo(DocumentTemplate::class, 'document_template_id');
    }
}

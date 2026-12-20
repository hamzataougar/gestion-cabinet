<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Table `drugs`. Généré depuis docs/database/schema.dbml. */
class Drug extends Model
{
    use HasFactory;

    public $timestamps = false;

    protected $fillable = [
        'official_code',
        'name',
        'dci',
        'dosage',
        'form',
        'presentation',
        'public_price',
        'is_reimbursable',
        'laboratory',
        'is_active',
        'source_version',
    ];

    protected function casts(): array
    {
        return [
            'public_price' => 'decimal:2',
            'is_reimbursable' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function currentTreatments(): HasMany
    {
        return $this->hasMany(CurrentTreatment::class, 'drug_id');
    }

    public function prescriptionItems(): HasMany
    {
        return $this->hasMany(PrescriptionItem::class, 'drug_id');
    }
}

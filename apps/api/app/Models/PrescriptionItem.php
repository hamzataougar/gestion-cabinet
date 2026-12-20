<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Table `prescription_items`. Généré depuis docs/database/schema.dbml. */
class PrescriptionItem extends Model
{
    use HasFactory;

    public $timestamps = false;

    protected $fillable = [
        'prescription_id',
        'drug_id',
        'drug_label',
        'dosage',
        'duration_days',
        'quantity',
        'instructions',
        'is_substitutable',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'is_substitutable' => 'boolean',
        ];
    }

    public function prescription(): BelongsTo
    {
        return $this->belongsTo(Prescription::class, 'prescription_id');
    }

    public function drug(): BelongsTo
    {
        return $this->belongsTo(Drug::class, 'drug_id');
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Table `insurers`. Généré depuis docs/database/schema.dbml. */
class Insurer extends Model
{
    use HasFactory;

    public $timestamps = false;

    protected $fillable = [
        'code',
        'name',
        'kind',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function patientInsurances(): HasMany
    {
        return $this->hasMany(PatientInsurance::class, 'insurer_id');
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class, 'insurer_id');
    }
}

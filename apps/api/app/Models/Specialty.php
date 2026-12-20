<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Table `specialties`. Généré depuis docs/database/schema.dbml. */
class Specialty extends Model
{
    use HasFactory;

    public $timestamps = false;

    protected $fillable = [
        'code',
        'name_fr',
        'name_ar',
    ];

    protected function casts(): array
    {
        return [

        ];
    }

    public function practitioners(): HasMany
    {
        return $this->hasMany(Practitioner::class, 'specialty_id');
    }
}

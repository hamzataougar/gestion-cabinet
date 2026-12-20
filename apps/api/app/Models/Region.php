<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Table `regions`. Généré depuis docs/database/schema.dbml. */
class Region extends Model
{
    use HasFactory;

    public $timestamps = false;

    protected $fillable = [
        'name_fr',
        'name_ar',
    ];

    protected function casts(): array
    {
        return [

        ];
    }

    public function cities(): HasMany
    {
        return $this->hasMany(City::class, 'region_id');
    }
}

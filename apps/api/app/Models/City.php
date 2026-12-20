<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Table `cities`. Généré depuis docs/database/schema.dbml. */
class City extends Model
{
    use HasFactory;

    public $timestamps = false;

    protected $fillable = [
        'region_id',
        'name_fr',
        'name_ar',
    ];

    protected function casts(): array
    {
        return [

        ];
    }

    public function region(): BelongsTo
    {
        return $this->belongsTo(Region::class, 'region_id');
    }

    public function cabinets(): HasMany
    {
        return $this->hasMany(Cabinet::class, 'city_id');
    }

    public function patients(): HasMany
    {
        return $this->hasMany(Patient::class, 'city_id');
    }
}

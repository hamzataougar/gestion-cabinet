<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Table `practitioner_profiles`. Généré depuis docs/database/schema.dbml. */
class PractitionerProfile extends Model
{
    use HasFactory;

    const CREATED_AT = null;

    protected $primaryKey = 'practitioner_id';

    public $incrementing = false;

    protected $fillable = [
        'practitioner_id',
        'photo_path',
        'bio_fr',
        'bio_ar',
        'education',
        'languages',
    ];

    protected function casts(): array
    {
        return [
            'education' => 'array',
            'languages' => 'array',
        ];
    }

    public function practitioner(): BelongsTo
    {
        return $this->belongsTo(Practitioner::class, 'practitioner_id');
    }
}

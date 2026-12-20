<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCabinet;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/** Table `services`. Généré depuis docs/database/schema.dbml. */
class Service extends Model
{
    use HasFactory, SoftDeletes, BelongsToCabinet;

    protected $fillable = [
        'cabinet_id',
        'name_fr',
        'name_ar',
        'description_fr',
        'description_ar',
        'is_public',
        'sort_order',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_public' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function cabinet(): BelongsTo
    {
        return $this->belongsTo(Cabinet::class, 'cabinet_id');
    }
}

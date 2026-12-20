<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Table `cabinet_settings`. Généré depuis docs/database/schema.dbml. */
class CabinetSetting extends Model
{
    use HasFactory;

    const CREATED_AT = null;

    protected $primaryKey = 'cabinet_id';

    public $incrementing = false;

    protected $fillable = [
        'cabinet_id',
        'slot_minutes',
        'invoice_prefix',
        'invoice_next_number',
        'prescription_layout',
        'settings',
    ];

    protected function casts(): array
    {
        return [
            'prescription_layout' => 'array',
            'settings' => 'array',
        ];
    }

    public function cabinet(): BelongsTo
    {
        return $this->belongsTo(Cabinet::class, 'cabinet_id');
    }
}

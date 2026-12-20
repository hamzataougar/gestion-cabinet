<?php

namespace App\Models;

use App\Enums\Channel;
use App\Models\Concerns\BelongsToCabinet;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Table `reminder_rules`. Généré depuis docs/database/schema.dbml. */
class ReminderRule extends Model
{
    use HasFactory, BelongsToCabinet;

    public $timestamps = false;

    protected $fillable = [
        'cabinet_id',
        'channel',
        'minutes_before',
        'template_key',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'channel' => Channel::class,
            'is_active' => 'boolean',
        ];
    }

    public function cabinet(): BelongsTo
    {
        return $this->belongsTo(Cabinet::class, 'cabinet_id');
    }
}

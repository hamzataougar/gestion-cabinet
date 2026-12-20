<?php

namespace App\Models;

use App\Enums\Channel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Table `message_templates`. Généré depuis docs/database/schema.dbml. */
class MessageTemplate extends Model
{
    use HasFactory;

    protected $fillable = [
        'cabinet_id',
        'template_key',
        'channel',
        'locale',
        'body',
        'provider_template_name',
    ];

    protected function casts(): array
    {
        return [
            'channel' => Channel::class,
        ];
    }

    public function cabinet(): BelongsTo
    {
        return $this->belongsTo(Cabinet::class, 'cabinet_id');
    }
}

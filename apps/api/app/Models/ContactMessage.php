<?php

namespace App\Models;

use App\Enums\ContactStatus;
use App\Models\Concerns\BelongsToCabinet;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Table `contact_messages`. Généré depuis docs/database/schema.dbml. */
class ContactMessage extends Model
{
    use HasFactory, BelongsToCabinet;

    const UPDATED_AT = null;

    protected $fillable = [
        'cabinet_id',
        'site_id',
        'name',
        'email',
        'phone',
        'subject',
        'message',
        'status',
        'ip_hash',
        'read_by',
        'read_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => ContactStatus::class,
            'read_at' => 'datetime',
        ];
    }

    public function cabinet(): BelongsTo
    {
        return $this->belongsTo(Cabinet::class, 'cabinet_id');
    }

    public function site(): BelongsTo
    {
        return $this->belongsTo(Site::class, 'site_id');
    }

    public function readBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'read_by');
    }
}

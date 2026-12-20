<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCabinet;
use App\Models\Concerns\HasPublicUlid;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/** Table `media`. Généré depuis docs/database/schema.dbml. */
class Media extends Model
{
    use HasFactory, SoftDeletes, HasPublicUlid, BelongsToCabinet;

    const UPDATED_AT = null;

    protected $table = 'media';

    protected $fillable = [
        'cabinet_id',
        'disk',
        'path',
        'mime_type',
        'size_bytes',
        'width',
        'height',
        'alt_fr',
        'alt_ar',
        'uploaded_by',
    ];

    protected function casts(): array
    {
        return [

        ];
    }

    public function cabinet(): BelongsTo
    {
        return $this->belongsTo(Cabinet::class, 'cabinet_id');
    }

    public function uploadedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function posts(): HasMany
    {
        return $this->hasMany(Post::class, 'cover_media_id');
    }
}

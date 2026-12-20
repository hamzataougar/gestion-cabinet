<?php

namespace App\Models;

use App\Enums\PublishStatus;
use App\Models\Concerns\BelongsToCabinet;
use App\Models\Concerns\HasPublicUlid;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/** Table `posts`. Généré depuis docs/database/schema.dbml. */
class Post extends Model
{
    use HasFactory, SoftDeletes, HasPublicUlid, BelongsToCabinet;

    protected $fillable = [
        'cabinet_id',
        'author_id',
        'post_category_id',
        'locale',
        'title',
        'slug',
        'excerpt',
        'body',
        'cover_media_id',
        'reading_minutes',
        'status',
        'published_at',
        'seo_title',
        'seo_description',
    ];

    protected function casts(): array
    {
        return [
            'status' => PublishStatus::class,
            'published_at' => 'datetime',
        ];
    }

    public function cabinet(): BelongsTo
    {
        return $this->belongsTo(Cabinet::class, 'cabinet_id');
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(Practitioner::class, 'author_id');
    }

    public function postCategory(): BelongsTo
    {
        return $this->belongsTo(PostCategory::class, 'post_category_id');
    }

    public function coverMedia(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'cover_media_id');
    }
}

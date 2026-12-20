<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCabinet;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Table `post_categories`. Généré depuis docs/database/schema.dbml. */
class PostCategory extends Model
{
    use HasFactory, BelongsToCabinet;

    public $timestamps = false;

    protected $fillable = [
        'cabinet_id',
        'name_fr',
        'name_ar',
        'slug',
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

    public function posts(): HasMany
    {
        return $this->hasMany(Post::class, 'post_category_id');
    }
}

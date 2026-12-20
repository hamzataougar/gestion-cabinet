<?php

namespace App\Models;

use App\Enums\PageType;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Table `site_pages`. Généré depuis docs/database/schema.dbml. */
class SitePage extends Model
{
    use HasFactory;

    protected $fillable = [
        'site_id',
        'type',
        'slug',
        'title_fr',
        'title_ar',
        'seo_title',
        'seo_description',
        'in_menu',
        'sort_order',
        'is_published',
    ];

    protected function casts(): array
    {
        return [
            'type' => PageType::class,
            'in_menu' => 'boolean',
            'is_published' => 'boolean',
        ];
    }

    public function site(): BelongsTo
    {
        return $this->belongsTo(Site::class, 'site_id');
    }

    public function siteBlocks(): HasMany
    {
        return $this->hasMany(SiteBlock::class, 'site_page_id');
    }
}

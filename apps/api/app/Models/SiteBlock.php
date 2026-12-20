<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Table `site_blocks`. Généré depuis docs/database/schema.dbml. */
class SiteBlock extends Model
{
    use HasFactory;

    protected $fillable = [
        'site_page_id',
        'type',
        'content',
        'settings',
        'sort_order',
        'is_visible',
    ];

    protected function casts(): array
    {
        return [
            'content' => 'array',
            'settings' => 'array',
            'is_visible' => 'boolean',
        ];
    }

    public function sitePage(): BelongsTo
    {
        return $this->belongsTo(SitePage::class, 'site_page_id');
    }
}

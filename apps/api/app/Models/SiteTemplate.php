<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Table `site_templates`. Généré depuis docs/database/schema.dbml. */
class SiteTemplate extends Model
{
    use HasFactory;

    public $timestamps = false;

    protected $fillable = [
        'code',
        'name',
        'default_theme',
        'default_pages',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'default_theme' => 'array',
            'default_pages' => 'array',
            'is_active' => 'boolean',
        ];
    }

    public function sites(): HasMany
    {
        return $this->hasMany(Site::class, 'site_template_id');
    }
}

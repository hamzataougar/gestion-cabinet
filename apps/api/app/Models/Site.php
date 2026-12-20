<?php

namespace App\Models;

use App\Enums\SiteStatus;
use App\Models\Concerns\BelongsToCabinet;
use App\Models\Concerns\HasPublicUlid;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Table `sites`. Généré depuis docs/database/schema.dbml. */
class Site extends Model
{
    use HasFactory, HasPublicUlid, BelongsToCabinet;

    protected $fillable = [
        'cabinet_id',
        'site_template_id',
        'status',
        'locales',
        'default_locale',
        'theme',
        'logo_media_id',
        'favicon_media_id',
        'seo_title',
        'seo_description',
        'google_business_url',
        'current_version_id',
        'published_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => SiteStatus::class,
            'locales' => 'array',
            'theme' => 'array',
            'published_at' => 'datetime',
        ];
    }

    public function cabinet(): BelongsTo
    {
        return $this->belongsTo(Cabinet::class, 'cabinet_id');
    }

    public function siteTemplate(): BelongsTo
    {
        return $this->belongsTo(SiteTemplate::class, 'site_template_id');
    }

    public function logoMedia(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'logo_media_id');
    }

    public function faviconMedia(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'favicon_media_id');
    }

    public function currentVersion(): BelongsTo
    {
        return $this->belongsTo(SiteVersion::class, 'current_version_id');
    }

    public function siteDomains(): HasMany
    {
        return $this->hasMany(SiteDomain::class, 'site_id');
    }

    public function sitePages(): HasMany
    {
        return $this->hasMany(SitePage::class, 'site_id');
    }

    public function siteVersions(): HasMany
    {
        return $this->hasMany(SiteVersion::class, 'site_id');
    }

    public function contactMessages(): HasMany
    {
        return $this->hasMany(ContactMessage::class, 'site_id');
    }

    public function siteAnalyticsDaily(): HasMany
    {
        return $this->hasMany(SiteAnalyticsDaily::class, 'site_id');
    }
}

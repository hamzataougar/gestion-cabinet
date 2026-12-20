<?php

namespace App\Models;

use App\Enums\DomainType;
use App\Enums\SslStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Table `site_domains`. Généré depuis docs/database/schema.dbml. */
class SiteDomain extends Model
{
    use HasFactory;

    protected $fillable = [
        'site_id',
        'hostname',
        'type',
        'is_primary',
        'verification_token',
        'verified_at',
        'ssl_status',
        'ssl_checked_at',
    ];

    protected function casts(): array
    {
        return [
            'type' => DomainType::class,
            'is_primary' => 'boolean',
            'verified_at' => 'datetime',
            'ssl_status' => SslStatus::class,
            'ssl_checked_at' => 'datetime',
        ];
    }

    public function site(): BelongsTo
    {
        return $this->belongsTo(Site::class, 'site_id');
    }
}

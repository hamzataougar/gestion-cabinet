<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Table `site_analytics_daily`. Généré depuis docs/database/schema.dbml. */
class SiteAnalyticsDaily extends Model
{
    use HasFactory;

    public $timestamps = false;

    protected $table = 'site_analytics_daily';

    protected $fillable = [
        'site_id',
        'date',
        'page_views',
        'visitors',
        'booking_started',
        'booking_completed',
        'phone_clicks',
        'whatsapp_clicks',
    ];

    protected function casts(): array
    {
        return [
            'date' => 'date',
        ];
    }

    public function site(): BelongsTo
    {
        return $this->belongsTo(Site::class, 'site_id');
    }
}

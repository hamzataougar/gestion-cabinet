<?php

namespace App\Models;

use App\Enums\PlanType;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Table `plans`. Généré depuis docs/database/schema.dbml. */
class Plan extends Model
{
    use HasFactory;

    public $timestamps = false;

    protected $fillable = [
        'code',
        'name',
        'type',
        'price',
        'period_months',
        'credits',
        'limits',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'type' => PlanType::class,
            'price' => 'decimal:2',
            'limits' => 'array',
            'is_active' => 'boolean',
        ];
    }

    public function licenses(): HasMany
    {
        return $this->hasMany(License::class, 'plan_id');
    }

    public function serviceContracts(): HasMany
    {
        return $this->hasMany(ServiceContract::class, 'plan_id');
    }

    public function billingInvoiceItems(): HasMany
    {
        return $this->hasMany(BillingInvoiceItem::class, 'plan_id');
    }
}

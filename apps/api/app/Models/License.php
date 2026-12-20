<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Table `licenses`. Généré depuis docs/database/schema.dbml. */
class License extends Model
{
    use HasFactory;

    const UPDATED_AT = null;

    protected $fillable = [
        'cabinet_id',
        'plan_id',
        'purchased_on',
        'price_paid',
        'max_practitioners',
        'billing_invoice_id',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'purchased_on' => 'date',
            'price_paid' => 'decimal:2',
        ];
    }

    public function cabinet(): BelongsTo
    {
        return $this->belongsTo(Cabinet::class, 'cabinet_id');
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class, 'plan_id');
    }

    public function billingInvoice(): BelongsTo
    {
        return $this->belongsTo(BillingInvoice::class, 'billing_invoice_id');
    }
}

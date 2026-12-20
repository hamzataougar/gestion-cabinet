<?php

namespace App\Models;

use App\Enums\CreditTxType;
use App\Models\Concerns\BelongsToCabinet;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Table `credit_transactions`. Généré depuis docs/database/schema.dbml. */
class CreditTransaction extends Model
{
    use HasFactory, BelongsToCabinet;

    const UPDATED_AT = null;

    protected $fillable = [
        'cabinet_id',
        'type',
        'amount',
        'balance_after',
        'message_log_id',
        'billing_invoice_id',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'type' => CreditTxType::class,
        ];
    }

    public function cabinet(): BelongsTo
    {
        return $this->belongsTo(Cabinet::class, 'cabinet_id');
    }

    public function messageLog(): BelongsTo
    {
        return $this->belongsTo(MessageLog::class, 'message_log_id');
    }

    public function billingInvoice(): BelongsTo
    {
        return $this->belongsTo(BillingInvoice::class, 'billing_invoice_id');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}

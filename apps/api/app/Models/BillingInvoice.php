<?php

namespace App\Models;

use App\Enums\BillingStatus;
use App\Enums\PaymentMethod;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Table `billing_invoices`. Généré depuis docs/database/schema.dbml. */
class BillingInvoice extends Model
{
    use HasFactory;

    protected $fillable = [
        'number',
        'cabinet_id',
        'issued_on',
        'due_on',
        'total_excl_tax',
        'vat_rate',
        'vat_amount',
        'total_incl_tax',
        'status',
        'paid_at',
        'payment_method',
        'payment_reference',
        'pdf_path',
    ];

    protected function casts(): array
    {
        return [
            'issued_on' => 'date',
            'due_on' => 'date',
            'total_excl_tax' => 'decimal:2',
            'vat_rate' => 'decimal:2',
            'vat_amount' => 'decimal:2',
            'total_incl_tax' => 'decimal:2',
            'status' => BillingStatus::class,
            'paid_at' => 'datetime',
            'payment_method' => PaymentMethod::class,
        ];
    }

    public function cabinet(): BelongsTo
    {
        return $this->belongsTo(Cabinet::class, 'cabinet_id');
    }

    public function creditTransactions(): HasMany
    {
        return $this->hasMany(CreditTransaction::class, 'billing_invoice_id');
    }

    public function licenses(): HasMany
    {
        return $this->hasMany(License::class, 'billing_invoice_id');
    }

    public function billingInvoiceItems(): HasMany
    {
        return $this->hasMany(BillingInvoiceItem::class, 'billing_invoice_id');
    }
}

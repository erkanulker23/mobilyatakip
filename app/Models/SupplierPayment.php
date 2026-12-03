<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class SupplierPayment extends BaseModel
{
    protected $table = 'supplier_payments';

    protected $fillable = [
        'supplierId',
        'kasaId',
        'amount',
        'paymentDate',
        'paymentType',
        'reference',
        'notes',
        'purchaseId',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'paymentDate' => 'date',
    ];

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class, 'supplierId');
    }

    public function kasa(): BelongsTo
    {
        return $this->belongsTo(Kasa::class, 'kasaId');
    }

    public function purchase(): BelongsTo
    {
        return $this->belongsTo(Purchase::class, 'purchaseId');
    }

    public function customerPayment(): HasOne
    {
        return $this->hasOne(CustomerPayment::class, 'linkedSupplierPaymentId');
    }

    public function sales(): BelongsToMany
    {
        return $this->belongsToMany(Sale::class, 'supplier_payment_sales', 'supplierPaymentId', 'saleId');
    }

    /**
     * Referans / Not: biri yoksa diğeri; ikisi de varsa ikisini birleştir.
     */
    public function displayDescription(): string
    {
        $reference = trim((string) ($this->reference ?? ''));
        $notes = trim((string) ($this->notes ?? ''));

        if ($reference !== '' && $notes !== '' && strcasecmp($reference, $notes) !== 0) {
            return $reference.' · '.$notes;
        }

        return $reference !== '' ? $reference : $notes;
    }
}

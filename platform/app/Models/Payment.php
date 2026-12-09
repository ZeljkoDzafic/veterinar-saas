<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Payment extends BaseModel
{
    protected $table = 'payments';

    protected $fillable = [
        'organization_id',
        'invoice_id',
        'owner_id',
        'payment_number',
        'amount',
        'currency',
        'method',
        'status',
        'transaction_id',
        'provider',
        'provider_response',
        'paid_at',
        'metadata',
    ];

    protected $casts = [
        'provider_response' => 'array',
        'paid_at' => 'datetime',
        'metadata' => 'array',
    ];

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(Owner::class);
    }

    public function complete(?string $transactionId = null): void
    {
        $this->update([
            'status' => 'completed',
            'paid_at' => now(),
            'transaction_id' => $transactionId ?? $this->transaction_id,
        ]);

        $this->invoice->recordPayment($this->amount, $this->owner?->user ??
            User::whereHas('organizations', fn ($q) => $q->where('organizations.id', $this->organization_id))->first());
    }
}

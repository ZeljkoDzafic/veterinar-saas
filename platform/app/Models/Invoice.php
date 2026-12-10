<?php

namespace App\Models;

use App\Domain\Events\OutboxEventRecorder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Invoice extends BaseModel
{
    use SoftDeletes;

    protected $table = 'invoices';

    protected $fillable = [
        'organization_id',
        'owner_id',
        'animal_id',
        'appointment_id',
        'invoice_number',
        'fiscal_number',
        'type',
        'status',
        'issue_date',
        'due_date',
        'paid_at',
        'subtotal',
        'vat_amount',
        'total',
        'paid_amount',
        'currency',
        'fiscalization_jurisdiction',
        'fiscalization_response',
        'fiscalization_qr',
        'fiscalization_errors',
        'line_items',
        'notes',
        'created_by',
        'issued_by',
    ];

    protected $casts = [
        'issue_date' => 'date',
        'due_date' => 'date',
        'paid_at' => 'datetime',
        'line_items' => 'array',
        'notes' => 'array',
        'fiscalization_response' => 'array',
        'fiscalization_errors' => 'array',
    ];

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(Owner::class);
    }

    public function animal(): BelongsTo
    {
        return $this->belongsTo(Animal::class);
    }

    public function appointment(): BelongsTo
    {
        return $this->belongsTo(Appointment::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function issuer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'issued_by');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function fiscalizationLog(): HasMany
    {
        return $this->hasMany(FiscalizationLog::class);
    }

    public function isPaid(): bool
    {
        return $this->status === 'paid';
    }

    public function isOverdue(): bool
    {
        return $this->status !== 'paid' && $this->due_date->isPast();
    }

    public function getBalance(): float
    {
        return round($this->total - $this->paid_amount, 2);
    }

    public function issue(User $user): void
    {
        $this->update([
            'status' => 'issued',
            'issued_by' => $user->id,
            'issue_date' => now(),
        ]);

        app(OutboxEventRecorder::class)->record(
            $this->organization_id !== null ? (string) $this->organization_id : null,
            'billing.issued',
            self::class,
            $this->id,
            [
                'invoice_number' => $this->invoice_number,
                'total' => (float) $this->total,
                'currency' => $this->currency,
                'issued_by' => $user->id,
            ]
        );
    }

    public function recordPayment(float $amount, User $user): void
    {
        $newPaid = $this->paid_amount + $amount;
        $status = $newPaid >= $this->total ? 'paid' : 'partially_paid';

        $this->update([
            'paid_amount' => $newPaid,
            'status' => $status,
            'paid_at' => $status === 'paid' ? now() : $this->paid_at,
        ]);
    }
}

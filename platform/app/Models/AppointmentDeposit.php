<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Depozit za termin (E-02). Stanje mijenja ISKLJUČIVO `DepositService` (jedno mjesto, audit). Iznosi su u valuti
 * `currency`; ništa se ne fiskalizuje ovdje.
 *
 * @property int $id
 * @property int $organization_id
 * @property int $appointment_id
 * @property int $owner_id
 * @property string $amount
 * @property string $currency
 * @property string $status
 */
class AppointmentDeposit extends BaseModel
{
    public const PENDING = 'pending';

    public const PAID = 'paid';

    public const APPLIED = 'applied';

    public const REFUND_PENDING = 'refund_pending';

    public const REFUNDED = 'refunded';

    public const FORFEITED = 'forfeited';

    public const EXPIRED = 'expired';

    public const CANCELLED = 'cancelled';

    public const STATUSES = [self::PENDING, self::PAID, self::APPLIED, self::REFUND_PENDING, self::REFUNDED, self::FORFEITED, self::EXPIRED, self::CANCELLED];

    protected $table = 'appointment_deposits';

    protected $fillable = [
        'organization_id', 'appointment_id', 'owner_id', 'service_id', 'amount', 'currency', 'status', 'due_at', 'refund_deadline_at',
        'forfeit_on_no_show', 'paid_at', 'payment_method', 'provider', 'provider_reference', 'refund_amount', 'refunded_at',
        'forfeited_at', 'resolution', 'applied_invoice_id', 'recorded_by_user_id',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'refund_amount' => 'decimal:2',
        'due_at' => 'datetime',
        'refund_deadline_at' => 'datetime',
        'paid_at' => 'datetime',
        'refunded_at' => 'datetime',
        'forfeited_at' => 'datetime',
        'forfeit_on_no_show' => 'boolean',
    ];

    /** @return BelongsTo<Appointment, $this> */
    public function appointment(): BelongsTo
    {
        return $this->belongsTo(Appointment::class);
    }

    /** @return BelongsTo<Owner, $this> */
    public function owner(): BelongsTo
    {
        return $this->belongsTo(Owner::class);
    }

    /** @return BelongsTo<Service, $this> */
    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    /** @return BelongsTo<Invoice, $this> */
    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class, 'applied_invoice_id');
    }
}

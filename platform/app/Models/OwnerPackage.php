<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Kupljeni paket vlasnika: stanje (iskorišteno/ukupno), istek i veza na račun. Snimak naziva i usluga ostaje i ako se
 * katalog kasnije promijeni. Stanje mijenja isključivo `PackageService`.
 *
 * @property int $id
 * @property int $sessions_total
 * @property int $sessions_used
 * @property string $status
 */
class OwnerPackage extends BaseModel
{
    public const PENDING_PAYMENT = 'pending_payment';

    public const ACTIVE = 'active';

    public const EXHAUSTED = 'exhausted';

    public const EXPIRED = 'expired';

    public const REFUNDED = 'refunded';

    public const CANCELLED = 'cancelled';

    public const STATUSES = [self::PENDING_PAYMENT, self::ACTIVE, self::EXHAUSTED, self::EXPIRED, self::REFUNDED, self::CANCELLED];

    protected $table = 'owner_packages';

    protected $fillable = [
        'organization_id', 'owner_id', 'service_package_id', 'name', 'service_ids', 'sessions_total', 'sessions_used', 'price_paid',
        'currency', 'status', 'refundable', 'refund_window_days', 'purchased_at', 'activated_at', 'expires_at', 'invoice_id',
        'refunded_at', 'refund_amount', 'created_by_user_id',
    ];

    protected $casts = [
        'service_ids' => 'array',
        'price_paid' => 'decimal:2',
        'refund_amount' => 'decimal:2',
        'refundable' => 'boolean',
        'purchased_at' => 'datetime',
        'activated_at' => 'datetime',
        'expires_at' => 'datetime',
        'refunded_at' => 'datetime',
    ];

    /** @return BelongsTo<Owner, $this> */
    public function owner(): BelongsTo
    {
        return $this->belongsTo(Owner::class);
    }

    /** @return BelongsTo<Invoice, $this> */
    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    /** @return HasMany<OwnerPackageRedemption, $this> */
    public function redemptions(): HasMany
    {
        return $this->hasMany(OwnerPackageRedemption::class);
    }

    public function sessionsLeft(): int
    {
        return max(0, $this->sessions_total - $this->sessions_used);
    }
}

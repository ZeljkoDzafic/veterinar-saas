<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Jedinstven interni zapis uplate PRETPLATE platforme, nezavisan od provajdera (docs/PAYMENTS.md). Status prelazi iskljucivo kroz
 * App\Domain\Billing\SubscriptionPayments\SubscriptionPayments.
 *
 * @property int $id
 * @property int $organization_id
 * @property string $plan_code
 * @property int $period_months
 * @property string $driver
 * @property string $status
 * @property int $amount_minor
 * @property string $currency
 * @property string $reference_number
 * @property string|null $provider_reference
 * @property CarbonImmutable|null $due_on
 * @property CarbonImmutable|null $paid_at
 * @property int|null $confirmed_by_user_id
 * @property string|null $confirmation_note
 * @property CarbonImmutable|null $last_reminded_at
 * @property int $refunded_amount_minor
 */
class SubscriptionPayment extends BaseModel
{
    public const PENDING = 'pending';

    public const PAID = 'paid';

    public const FAILED = 'failed';

    public const CANCELLED = 'cancelled';

    public const REFUNDED = 'refunded';

    /** @var list<string> */
    protected $fillable = [
        'organization_id', 'plan_code', 'period_months', 'driver', 'status', 'amount_minor', 'currency', 'reference_number', 'provider_reference',
        'due_on', 'paid_at', 'confirmed_by_user_id', 'confirmation_note', 'last_reminded_at', 'refunded_amount_minor', 'created_by_user_id',
    ];

    protected function casts(): array
    {
        return [
            'amount_minor' => 'integer',
            'refunded_amount_minor' => 'integer',
            'period_months' => 'integer',
            'due_on' => 'immutable_date',
            'paid_at' => 'immutable_datetime',
            'last_reminded_at' => 'immutable_datetime',
        ];
    }

    /**
     * @return BelongsTo<Organization, $this>
     */
    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }
}

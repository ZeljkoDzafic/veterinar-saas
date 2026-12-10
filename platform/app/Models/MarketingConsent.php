<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Marketinški pristanak vlasnika prema jednoj ambulanti po namjeni. Opoziv postavlja revoked_at;
 * red se ne briše jer je dokaz da je pristanak postojao i kada je povučen.
 *
 * @property int $id
 * @property int $organization_id
 * @property int $owner_id
 * @property string $purpose
 * @property string $source
 * @property string $notice_version
 * @property Carbon $granted_at
 * @property Carbon|null $revoked_at
 */
class MarketingConsent extends BaseModel
{
    public const PURPOSE_BIRTHDAY = 'birthday_greeting';

    public const PURPOSE_RECALL = 'recall';

    public const SOURCE_PORTAL = 'owner_portal';

    public const SOURCE_PRACTICE = 'in_practice';

    public const SOURCE_UNSUBSCRIBE = 'unsubscribe_link';

    protected $table = 'marketing_consents';

    protected $fillable = [
        'organization_id', 'owner_id', 'purpose', 'source', 'notice_version',
        'recorded_by_user_id', 'granted_at', 'revoked_at', 'revoke_source', 'revoked_by_user_id',
    ];

    protected $casts = [
        'granted_at' => 'datetime',
        'revoked_at' => 'datetime',
    ];

    /**
     * @param  Builder<MarketingConsent>  $query
     * @return Builder<MarketingConsent>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->whereNull('revoked_at');
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(Owner::class);
    }
}

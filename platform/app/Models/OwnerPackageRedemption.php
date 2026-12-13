<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Jedna iskorištena seansa paketa na terminu (poništiva: `reversed_at`). */
class OwnerPackageRedemption extends BaseModel
{
    protected $table = 'owner_package_redemptions';

    protected $fillable = ['organization_id', 'owner_package_id', 'appointment_id', 'redeemed_at', 'reversed_at', 'reversed_reason', 'redeemed_by_user_id'];

    protected $casts = ['redeemed_at' => 'datetime', 'reversed_at' => 'datetime'];

    public function package(): BelongsTo
    {
        return $this->belongsTo(OwnerPackage::class, 'owner_package_id');
    }

    public function appointment(): BelongsTo
    {
        return $this->belongsTo(Appointment::class);
    }
}

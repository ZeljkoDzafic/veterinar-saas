<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/** Vakcinacija, tretman, dehelmintizacija ili pregled stada/grla (izvjestaj o posjeti u `notes`). */
class HerdHealthEvent extends BaseModel
{
    use SoftDeletes;

    public const TYPES = ['vaccination', 'treatment', 'deworming', 'inspection'];

    protected $table = 'herd_health_events';

    protected $fillable = [
        'organization_id', 'farm_id', 'farm_herd_id', 'herd_animal_id', 'event_type', 'title',
        'product_name', 'performed_at', 'next_due_at', 'performed_by', 'performed_by_name',
        'withdrawal_confirmation_id', 'notes', 'owner_visible',
    ];

    protected $casts = [
        'performed_at' => 'datetime',
        'next_due_at' => 'date',
        'owner_visible' => 'boolean',
    ];

    public function farm(): BelongsTo
    {
        return $this->belongsTo(Farm::class);
    }

    public function herd(): BelongsTo
    {
        return $this->belongsTo(FarmHerd::class, 'farm_herd_id');
    }

    public function herdAnimal(): BelongsTo
    {
        return $this->belongsTo(HerdAnimal::class);
    }

    public function withdrawalConfirmation(): BelongsTo
    {
        return $this->belongsTo(WithdrawalConfirmation::class);
    }
}

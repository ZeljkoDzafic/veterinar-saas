<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Deworming extends BaseModel
{
    use SoftDeletes;

    protected $table = 'deworming';

    protected $fillable = [
        'organization_id',
        'animal_id',
        'owner_id',
        'encounter_id',
        'product_id',
        'batch_id',
        'administered_by',
        'product_name',
        'active_ingredient',
        'dose_given',
        'dose_unit',
        'route',
        'administered_at',
        'next_due_at',
        'notes',
    ];

    protected $casts = [
        'administered_at' => 'datetime',
        'next_due_at' => 'date',
    ];

    public function animal(): BelongsTo
    {
        return $this->belongsTo(Animal::class);
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(Owner::class);
    }

    public function encounter(): BelongsTo
    {
        return $this->belongsTo(Encounter::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(InventoryItem::class, 'product_id');
    }

    public function batch(): BelongsTo
    {
        return $this->belongsTo(InventoryBatch::class);
    }

    public function administrator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'administered_by');
    }

    public function isDue(): bool
    {
        return $this->next_due_at !== null && $this->next_due_at->isPast();
    }
}

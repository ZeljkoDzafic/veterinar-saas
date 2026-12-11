<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Otprema zalihe između organizacija iste grupacije (TG-09). Namjerno NIJE `BaseModel`: red je vidljiv
 * pošiljaocu (`organization_id`) i primaocu (`receiver_organization_id`), pa tenant scope po jednoj koloni
 * ne vrijedi; granicu čini RLS (FORCE, dvije strane) i okidač `stock_transfers_guard`.
 */
class StockTransfer extends Model
{
    public const SHIPPED = 'shipped';

    public const RECEIVED = 'received';

    public const REJECTED = 'rejected';

    public const CANCELLED = 'cancelled';

    public const RETURNED = 'returned';

    protected $table = 'stock_transfers';

    protected $fillable = [
        'organization_id',
        'receiver_organization_id',
        'reference',
        'source_warehouse_id',
        'status',
        'lines',
        'note',
        'shipped_by',
        'shipped_at',
        'destination_warehouse_id',
        'received_by',
        'received_at',
        'receipt',
        'receipt_note',
        'closed_by',
        'closed_at',
    ];

    protected $casts = [
        'lines' => 'array',
        'receipt' => 'array',
        'shipped_at' => 'datetime',
        'received_at' => 'datetime',
        'closed_at' => 'datetime',
    ];

    /** Otpreme koje tekuća organizacija šalje ili prima. */
    public function scopeOfParty(Builder $query, int|string $organizationId): Builder
    {
        return $query->where(fn ($q) => $q->where('organization_id', $organizationId)->orWhere('receiver_organization_id', $organizationId));
    }

    public function sender(): BelongsTo
    {
        return $this->belongsTo(Organization::class, 'organization_id');
    }

    public function receiver(): BelongsTo
    {
        return $this->belongsTo(Organization::class, 'receiver_organization_id');
    }

    public function sourceWarehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class, 'source_warehouse_id');
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Skladiste jedne organizacije (centralno skladiste grupacije, apoteka ili ambulantno skladiste).
 * Tenant tabela: RLS po organization_id. Serija i rok trajanja ostaju na inventory_batches.
 */
class Warehouse extends BaseModel
{
    use SoftDeletes;

    public const KIND_CENTRAL = 'central';

    public const KIND_PHARMACY = 'pharmacy';

    public const KIND_UNIT = 'unit';

    public const KINDS = [self::KIND_CENTRAL, self::KIND_PHARMACY, self::KIND_UNIT];

    protected $table = 'warehouses';

    protected $fillable = [
        'organization_id',
        'name',
        'code',
        'kind',
        'is_default',
        'is_active',
        'address',
        'notes',
    ];

    protected $casts = [
        'is_default' => 'boolean',
        'is_active' => 'boolean',
    ];

    public function batches(): HasMany
    {
        return $this->hasMany(InventoryBatch::class);
    }
}

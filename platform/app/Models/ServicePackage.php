<?php

namespace App\Models;

use Illuminate\Database\Eloquent\SoftDeletes;

/** Katalog paketa usluga (E-02). Cijena je opciona (null = još nije određena, paket se ne može prodati). */
class ServicePackage extends BaseModel
{
    use SoftDeletes;

    protected $table = 'service_packages';

    protected $fillable = [
        'organization_id', 'name', 'description', 'service_ids', 'sessions', 'price', 'currency', 'vat_rate', 'validity_days',
        'refundable', 'refund_window_days', 'is_active',
    ];

    protected $casts = [
        'service_ids' => 'array',
        'price' => 'decimal:2',
        'vat_rate' => 'decimal:2',
        'refundable' => 'boolean',
        'is_active' => 'boolean',
    ];

    public function isSellable(): bool
    {
        return $this->is_active && $this->price !== null && $this->deleted_at === null;
    }
}

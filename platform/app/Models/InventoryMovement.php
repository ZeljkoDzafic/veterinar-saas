<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InventoryMovement extends BaseModel
{
    protected $table = 'inventory_movements';

    protected $fillable = [
        'organization_id',
        'inventory_item_id',
        'batch_id',
        'type',
        'quantity',
        'unit',
        'unit_cost',
        'source_location_id',
        'destination_location_id',
        'source_warehouse_id',
        'destination_warehouse_id',
        'transfer_ref',
        'related_animal_id',
        'related_encounter_id',
        'related_medication_id',
        'related_invoice_id',
        'performed_by',
        'verified_by',
        'reason',
        'metadata',
        'idempotency_key',
        'occurred_at',
    ];

    protected $casts = [
        'quantity' => 'decimal:3',
        'unit_cost' => 'decimal:4',
        'occurred_at' => 'datetime',
        'metadata' => 'array',
    ];

    public function inventoryItem(): BelongsTo
    {
        return $this->belongsTo(InventoryItem::class);
    }

    public function batch(): BelongsTo
    {
        return $this->belongsTo(InventoryBatch::class);
    }

    /** @deprecated Kretanja se vezuju za skladista (source_warehouse_id); rooms ostaju samo za stare redove. */
    public function sourceLocation(): BelongsTo
    {
        return $this->belongsTo(Room::class, 'source_location_id');
    }

    /** @deprecated Vidi sourceLocation(). */
    public function destinationLocation(): BelongsTo
    {
        return $this->belongsTo(Room::class, 'destination_location_id');
    }

    public function sourceWarehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class, 'source_warehouse_id');
    }

    public function destinationWarehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class, 'destination_warehouse_id');
    }

    public function relatedAnimal(): BelongsTo
    {
        return $this->belongsTo(Animal::class, 'related_animal_id');
    }

    public function relatedEncounter(): BelongsTo
    {
        return $this->belongsTo(Encounter::class, 'related_encounter_id');
    }

    public function relatedMedication(): BelongsTo
    {
        return $this->belongsTo(Medication::class, 'related_medication_id');
    }

    public function relatedInvoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class, 'related_invoice_id');
    }

    public function performer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'performed_by');
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function isReceipt(): bool
    {
        return $this->type === 'receipt';
    }

    public function isDispense(): bool
    {
        return $this->type === 'dispense';
    }

    public function isAdministration(): bool
    {
        return $this->type === 'administration';
    }
}

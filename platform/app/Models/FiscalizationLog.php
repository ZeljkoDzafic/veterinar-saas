<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FiscalizationLog extends BaseModel
{
    protected $table = 'fiscalization_log';

    protected $fillable = [
        'organization_id',
        'invoice_id',
        'jurisdiction',
        'request_type',
        'request_payload',
        'response_payload',
        'status',
        'error_code',
        'error_message',
        'fiscal_number',
        'qr_code',
        'requested_at',
        'responded_at',
    ];

    protected $casts = [
        'request_payload' => 'array',
        'response_payload' => 'array',
        'requested_at' => 'datetime',
        'responded_at' => 'datetime',
    ];

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }
}

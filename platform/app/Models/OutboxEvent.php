<?php

namespace App\Models;

class OutboxEvent extends BaseModel
{
    protected $table = 'outbox_events';

    protected $fillable = [
        'organization_id',
        'event_type',
        'aggregate_type',
        'aggregate_id',
        'payload',
        'status',
        'attempts',
        'last_error',
        'occurred_at',
        'processed_at',
    ];

    protected $casts = [
        'payload' => 'array',
        'occurred_at' => 'datetime',
        'processed_at' => 'datetime',
    ];
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ConsentAuditLog extends BaseModel
{
    protected $table = 'consent_audit_log';

    protected $fillable = [
        'consent_id',
        'action',
        'old_values',
        'new_values',
        'changed_by',
        'ip_address',
        'user_agent',
        'changed_at',
    ];

    protected $casts = [
        'old_values' => 'array',
        'new_values' => 'array',
        'changed_at' => 'datetime',
    ];

    public $timestamps = false;

    public function consent(): BelongsTo
    {
        return $this->belongsTo(Consent::class);
    }

    public function changer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'changed_by');
    }
}

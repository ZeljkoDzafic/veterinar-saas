<?php

namespace App\Models;

use App\Support\Audit\AuditLogger;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class AuditLog extends Model
{
    protected $table = 'audit_logs';

    protected $fillable = [
        'organization_id',
        'event_type',
        'entity_type',
        'entity_id',
        'user_id',
        'ip_address',
        'user_agent',
        'old_values',
        'new_values',
        'metadata',
        'correlation_id',
        'session_id',
        'occurred_at',
    ];

    protected $casts = [
        'old_values' => 'array',
        'new_values' => 'array',
        'metadata' => 'array',
        'occurred_at' => 'datetime',
    ];

    public $timestamps = false;

    protected static function booted(): void
    {
        // Application-level guard in addition to the DB trigger and revoked privileges.
        static::updating(fn () => throw new \LogicException('audit_logs is append-only'));
        static::deleting(fn () => throw new \LogicException('audit_logs is append-only'));
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function entity(): MorphTo
    {
        return $this->morphTo('entity', 'entity_type', 'entity_id');
    }

    /** Prefer App\Support\Audit\AuditLogger; kept as a thin delegate for existing callers. */
    public static function log(
        string $eventType,
        Model $entity,
        array $oldValues = [],
        array $newValues = [],
        array $metadata = []
    ): void {
        app(AuditLogger::class)->record($eventType, $entity, $metadata + ['changed_fields' => array_keys($newValues)]);
    }
}

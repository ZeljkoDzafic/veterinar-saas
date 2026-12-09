<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DocumentShare extends BaseModel
{
    protected $table = 'document_shares';

    protected $fillable = [
        'document_id',
        'token',
        'created_by',
        'allowed_emails',
        'expires_at',
        'max_access_count',
        'access_count',
        'last_accessed_at',
        'is_active',
    ];

    protected $casts = [
        'allowed_emails' => 'array',
        'expires_at' => 'datetime',
        'last_accessed_at' => 'datetime',
    ];

    public function document(): BelongsTo
    {
        return $this->belongsTo(Document::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function isValid(): bool
    {
        return $this->is_active
            && $this->expires_at->isFuture()
            && ($this->max_access_count === null || $this->access_count < $this->max_access_count);
    }

    public function recordAccess(): void
    {
        $this->increment('access_count');
        $this->update(['last_accessed_at' => now()]);
    }

    public function revoke(): void
    {
        $this->update(['is_active' => false]);
    }
}

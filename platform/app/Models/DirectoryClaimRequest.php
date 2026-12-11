<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DirectoryClaimRequest extends Model
{
    protected $table = 'directory_claim_requests';

    protected $fillable = [
        'directory_profile_id', 'status', 'method', 'contact_name', 'contact_email', 'contact_phone', 'message',
        'code_hash', 'code_expires_at', 'code_attempts', 'verified_at', 'reviewed_by', 'reviewed_at',
        'decision_note', 'created_organization_id',
    ];

    protected $hidden = ['code_hash'];

    protected $casts = [
        'code_expires_at' => 'datetime',
        'verified_at' => 'datetime',
        'reviewed_at' => 'datetime',
    ];

    public function profile(): BelongsTo
    {
        return $this->belongsTo(DirectoryProfile::class, 'directory_profile_id');
    }
}

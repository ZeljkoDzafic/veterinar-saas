<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DirectoryCorrectionRequest extends Model
{
    protected $table = 'directory_correction_requests';

    protected $fillable = ['directory_profile_id', 'kind', 'message', 'contact_email', 'status', 'handled_by', 'handled_at'];

    protected $casts = ['handled_at' => 'datetime'];

    public function profile(): BelongsTo
    {
        return $this->belongsTo(DirectoryProfile::class, 'directory_profile_id');
    }
}

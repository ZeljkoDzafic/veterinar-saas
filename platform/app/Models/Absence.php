<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Absence extends BaseModel
{
    protected $table = 'absences';

    protected $fillable = [
        'organization_id',
        'practitioner_id',
        'room_id',
        'type',
        'visibility',
        'start_date',
        'end_date',
        'start_time',
        'end_time',
        'reason',
        'is_recurring',
        'recurrence_rule',
    ];

    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
        'recurrence_rule' => 'array',
    ];

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function practitioner(): BelongsTo
    {
        return $this->belongsTo(Practitioner::class);
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VaccinationReminder extends BaseModel
{
    protected $table = 'vaccination_reminders';

    protected $fillable = [
        'organization_id',
        'animal_id',
        'vaccination_id',
        'vaccine_id',
        'due_date',
        'status',
        'sent_channels',
        'sent_at',
        'completed_at',
    ];

    protected $casts = [
        'due_date' => 'date',
        'sent_channels' => 'array',
        'sent_at' => 'datetime',
        'completed_at' => 'datetime',
    ];

    public function animal(): BelongsTo
    {
        return $this->belongsTo(Animal::class);
    }

    public function vaccination(): BelongsTo
    {
        return $this->belongsTo(Vaccination::class);
    }

    public function vaccine(): BelongsTo
    {
        return $this->belongsTo(Vaccine::class);
    }

    public function markSent(array $channels): void
    {
        $this->update([
            'status' => 'sent',
            'sent_channels' => $channels,
            'sent_at' => now(),
        ]);
    }

    public function markCompleted(): void
    {
        $this->update([
            'status' => 'completed',
            'completed_at' => now(),
        ]);
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;

class RecurrenceRule extends BaseModel
{
    protected $table = 'recurrence_rules';

    protected $fillable = [
        'organization_id',
        'frequency',
        'interval',
        'by_day',
        'by_month_day',
        'start_date',
        'end_date',
        'max_occurrences',
    ];

    protected $casts = [
        'by_day' => 'array',
        'start_date' => 'date',
        'end_date' => 'date',
    ];

    public function appointments(): HasMany
    {
        return $this->hasMany(Appointment::class);
    }

    public function generateOccurrences(\DateTime $from, \DateTime $to): array
    {
        $occurrences = [];
        $current = clone $this->start_date;
        $count = 0;

        while ($current <= $to && ($this->max_occurrences === null || $count < $this->max_occurrences)) {
            if ($current >= $from) {
                $occurrences[] = clone $current;
            }

            switch ($this->frequency) {
                case 'daily':
                    $current->modify("+{$this->interval} days");
                    break;
                case 'weekly':
                    $current->modify("+{$this->interval} weeks");
                    break;
                case 'biweekly':
                    $current->modify('+'.($this->interval * 2).' weeks');
                    break;
                case 'monthly':
                    $current->modify("+{$this->interval} months");
                    break;
            }
            $count++;
        }

        return $occurrences;
    }
}

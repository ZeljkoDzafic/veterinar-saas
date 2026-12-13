<?php

namespace App\Models;

use App\Domain\Samples\LabSampleNotifier;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Uzorak predat na analizu. Vlasnik ga vidi tek kad veterinar postavi `released_to_owner`
 * (RLS politika lab_samples_owner_select); rezultati i PDF nalaz su pomoc, ne dijagnoza.
 */
class LabSample extends BaseModel
{
    use SoftDeletes;

    public const STATUSES = ['received', 'in_progress', 'sent_to_lab', 'completed', 'cancelled'];

    protected $table = 'lab_samples';

    protected $fillable = [
        'organization_id', 'owner_id', 'animal_id', 'farm_id', 'farm_herd_id', 'herd_animal_id',
        'sample_code', 'sample_type', 'collected_at', 'collected_by', 'collected_by_name',
        'tests_requested', 'status', 'external_lab_name', 'sent_to_lab_at', 'reported_at',
        'results', 'result_document_id', 'veterinarian_note', 'released_to_owner', 'released_at',
        'owner_notified_at',
    ];

    protected $casts = [
        'tests_requested' => 'array',
        'results' => 'array',
        'collected_at' => 'datetime',
        'sent_to_lab_at' => 'datetime',
        'reported_at' => 'datetime',
        'released_at' => 'datetime',
        'owner_notified_at' => 'datetime',
        'released_to_owner' => 'boolean',
    ];

    protected static function booted(): void
    {
        parent::booted();

        static::saving(function (self $sample) {
            if ($sample->animal_id === null && $sample->herd_animal_id === null && $sample->farm_herd_id === null && $sample->farm_id === null) {
                throw new \InvalidArgumentException('Uzorak mora imati predmet: ljubimca, grlo, stado ili gazdinstvo.');
            }
        });

        static::saving(function (self $sample) {
            if ($sample->released_to_owner && $sample->released_at === null) {
                $sample->released_at = now();
            }
        });

        // Nalaz spreman + oslobodjen: obavijesti vlasnika tacno jednom.
        // Released sample: its PDF report becomes visible to the owner (visibility `owner`); unreleased stays private to staff.
        static::saved(function (self $sample) {
            if ($sample->released_to_owner && $sample->result_document_id !== null) {
                Document::query()->whereKey($sample->result_document_id)->where('visibility', '!=', 'owner')->update(['visibility' => 'owner']);
            }
        });

        static::saved(fn (self $sample) => app(LabSampleNotifier::class)->notifyIfReady($sample));
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(Owner::class);
    }

    public function animal(): BelongsTo
    {
        return $this->belongsTo(Animal::class);
    }

    public function farm(): BelongsTo
    {
        return $this->belongsTo(Farm::class);
    }

    public function herdAnimal(): BelongsTo
    {
        return $this->belongsTo(HerdAnimal::class);
    }

    public function document(): BelongsTo
    {
        return $this->belongsTo(Document::class, 'result_document_id');
    }

    /** @return list<array<string, mixed>> */
    public function abnormalResults(): array
    {
        return array_values(array_filter($this->results ?? [], fn ($r) => in_array($r['flag'] ?? null, ['H', 'L', 'HH', 'LL', 'A', 'P'], true)));
    }
}

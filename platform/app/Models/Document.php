<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Document extends BaseModel
{
    use SoftDeletes;

    protected $table = 'documents';

    protected $fillable = [
        'organization_id',
        'type',
        'owner_id',
        'animal_id',
        'encounter_id',
        'appointment_id',
        'clinical_record_id',
        'invoice_id',
        'vaccination_id',
        'filename',
        'original_filename',
        'mime_type',
        'file_size',
        'storage_disk',
        'storage_path',
        'checksum',
        'metadata',
        'visibility',
        'status',
        'uploaded_by',
        'processed_at',
        'processing_error',
    ];

    protected $casts = [
        'metadata' => 'array',
        'file_size' => 'integer',
        'processed_at' => 'datetime',
    ];

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(Owner::class);
    }

    public function animal(): BelongsTo
    {
        return $this->belongsTo(Animal::class);
    }

    public function encounter(): BelongsTo
    {
        return $this->belongsTo(Encounter::class);
    }

    public function appointment(): BelongsTo
    {
        return $this->belongsTo(Appointment::class);
    }

    public function clinicalRecord(): BelongsTo
    {
        return $this->belongsTo(ClinicalRecord::class);
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    public function vaccination(): BelongsTo
    {
        return $this->belongsTo(Vaccination::class);
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function shares(): HasMany
    {
        return $this->hasMany(DocumentShare::class);
    }

    public function getUrl(): string
    {
        return \Storage::disk($this->storage_disk)->url($this->storage_path);
    }

    public function getSignedUrl(int $minutes = 60): string
    {
        return \Storage::disk($this->storage_disk)->temporaryUrl(
            $this->storage_path,
            now()->addMinutes($minutes)
        );
    }

    public function createShare(int $expiresInMinutes = 60, array $allowedEmails = []): DocumentShare
    {
        return DocumentShare::create([
            'document_id' => $this->id,
            'token' => \Str::random(64),
            'created_by' => auth()->id(),
            'allowed_emails' => $allowedEmails,
            'expires_at' => now()->addMinutes($expiresInMinutes),
        ]);
    }
}

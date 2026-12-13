<?php

declare(strict_types=1);

namespace App\Domain\Documents;

use App\Models\Animal;
use App\Models\Document;
use App\Models\LabSample;
use App\Support\Audit\AuditLogger;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use InvalidArgumentException;

/**
 * Prilozi uz životinju (UI u kartonu): jedini put kojim panel dodaje datoteku životinji. Sve što `documents` traži
 * (naziv, MIME, veličina, kontrolni zbir, disk, putanja) popunjava se OVDJE iz stvarnog sadržaja datoteke, ne iz zahtjeva:
 *  - tip se određuje iz sadržaja (finfo), ne iz naziva ni klijentskog MIME-a; dozvoljeni su PDF, JPEG i PNG (ne SVG, HTML, ni
 *    izvršive datoteke), najviše `MAX_BYTES`;
 *  - datoteka ide na privatni disk `documents` pod nasumičnim nazivom (izvorni naziv se čuva samo kao oznaka, očišćen);
 *  - vlasnik i ambulanta dolaze iz životinje (ne iz zahtjeva); vidljivost je zadano `private`.
 * Antivirus pregled nije dio ovog koda (infrastruktura: ClamAV servis postoji u compose-u, a integracija nije spojena;
 * status ostaje `ready` samo jer nema pregleda). Audit bilježi ID-eve, nikad naziv ni sadržaj.
 */
final class AnimalAttachmentService
{
    public const DISK = 'documents';

    public const MAX_BYTES = 10 * 1024 * 1024;

    /** @var array<string, string> */
    public const MIME_EXTENSIONS = ['application/pdf' => 'pdf', 'image/jpeg' => 'jpg', 'image/png' => 'png'];

    public const TYPES = ['report', 'lab_result', 'certificate', 'consent_form', 'prescription', 'image', 'other'];

    public const VISIBILITIES = ['private', 'owner', 'organization'];

    public function __construct(private readonly AuditLogger $audit) {}

    /**
     * @throws InvalidArgumentException a stable reason code ('type', 'size', 'empty', 'kind', 'visibility')
     */
    public function attach(Animal $animal, UploadedFile $file, string $type, string $visibility = 'private', int|string|null $userId = null): Document
    {
        return $this->persist((int) $animal->organization_id, $animal->owner_id, $animal->id, 'animals/'.$animal->organization_id.'/'.$animal->id, $file, $type, $visibility, $userId, self::MIME_EXTENSIONS);
    }

    /**
     * OP-11: the PDF report of a lab sample, uploaded straight from the sample. PDF only. The document stays private to staff
     * until the sample is released to the owner (the owner policy needs visibility `owner`; LabSample keeps it in step), and
     * the sample points to it through `result_document_id`.
     *
     * @throws InvalidArgumentException
     */
    public function attachLabResult(LabSample $sample, UploadedFile $file, int|string|null $userId = null): Document
    {
        $document = $this->persist(
            (int) $sample->organization_id, $sample->owner_id, $sample->animal_id, 'samples/'.$sample->organization_id.'/'.$sample->id, $file, 'lab_result',
            $sample->released_to_owner ? 'owner' : 'private', $userId, ['application/pdf' => 'pdf'],
        );
        $sample->forceFill(['result_document_id' => $document->id])->save();

        return $document;
    }

    /**
     * @param  array<string, string>  $allowed  detected MIME => extension
     *
     * @throws InvalidArgumentException
     */
    private function persist(int $organizationId, ?int $ownerId, ?int $animalId, string $directory, UploadedFile $file, string $type, string $visibility, int|string|null $userId, array $allowed): Document
    {
        if (! in_array($type, self::TYPES, true)) {
            throw new InvalidArgumentException('kind');
        }
        if (! in_array($visibility, self::VISIBILITIES, true)) {
            throw new InvalidArgumentException('visibility');
        }
        $path = $file->getRealPath();
        $size = $path !== false ? (int) filesize($path) : 0;
        if ($size <= 0) {
            throw new InvalidArgumentException('empty');
        }
        if ($size > self::MAX_BYTES) {
            throw new InvalidArgumentException('size');
        }
        $mime = (string) (new \finfo(FILEINFO_MIME_TYPE))->file($path);
        $extension = $allowed[$mime] ?? null;
        if ($extension === null) {
            throw new InvalidArgumentException('type');
        }

        $name = (string) Str::uuid().'.'.$extension;
        $stored = $directory.'/'.$name;
        Storage::disk(self::DISK)->put($stored, (string) file_get_contents($path));

        $original = Str::limit(preg_replace('/[^\p{L}\p{N} ._()\-]+/u', '_', basename($file->getClientOriginalName())) ?: $name, 200, '');
        $document = Document::create([
            'organization_id' => $organizationId,
            'type' => $type,
            'owner_id' => $ownerId,
            'animal_id' => $animalId,
            'filename' => $name,
            'original_filename' => $original,
            'mime_type' => $mime,
            'file_size' => $size,
            'storage_disk' => self::DISK,
            'storage_path' => $stored,
            'checksum' => (string) hash_file('sha256', $path),
            'visibility' => $visibility,
            'status' => 'ready',
            'uploaded_by' => $userId,
            'processed_at' => now(),
        ]);
        $this->audit->record('document.attached', $document, ['animal_id' => $animalId, 'type' => $type, 'visibility' => $visibility, 'size' => $size], userId: $userId);

        return $document;
    }
}

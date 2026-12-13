<?php

declare(strict_types=1);

namespace App\Domain\Pets;

use App\Models\LostPetReport;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/**
 * TB-13: photo of a lost pet for the public report.
 *
 * Privacy (O-7 / O-8 stay open: who moderates, legal review of publishing):
 *  - the file is NEVER stored as uploaded: it is decoded and RE-ENCODED as a plain JPEG, which drops EXIF (GPS, device,
 *    time), ICC and every other metadata block; the original is discarded;
 *  - only JPEG and PNG are accepted, decided from the CONTENT (not the file name or the client MIME), at most
 *    `max_bytes` and `max_pixels` (decompression bomb guard), and downscaled to `max_side`;
 *  - the image lives on a private disk and is served only through the public route of an ACTIVE report (unguessable
 *    public id, no owner data in the response); it is deleted when the report is closed or the owner removes it;
 *  - the whole feature is off until `portal.lost_pets.photos_enabled` is switched on.
 * No GPS-capable metadata survives, so a photo can never carry coordinates (ADR-0009, Ustav §6).
 */
final class LostPetPhotoService
{
    public const DISK = 'local';

    public static function enabled(): bool
    {
        return (bool) config('portal.lost_pets.photos_enabled', false);
    }

    /** @throws LostPetPhotoException */
    public function store(LostPetReport $report, UploadedFile $file): void
    {
        if (! self::enabled()) {
            throw new LostPetPhotoException('disabled');
        }
        if ($report->status !== 'active') {
            throw new LostPetPhotoException('not_active');
        }
        $maxBytes = (int) config('portal.lost_pets.photo_max_bytes', 4 * 1024 * 1024);
        $raw = $file->isValid() && $file->getSize() !== false && $file->getSize() > 0 && $file->getSize() <= $maxBytes ? (string) file_get_contents($file->getRealPath()) : '';
        if ($raw === '') {
            throw new LostPetPhotoException('invalid');
        }

        $info = @getimagesizefromstring($raw);
        if ($info === false || ! in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG], true)) {
            throw new LostPetPhotoException('type');
        }
        if ((int) config('portal.lost_pets.photo_max_pixels', 16_000_000) < $info[0] * $info[1]) {
            throw new LostPetPhotoException('too_large');
        }

        $jpeg = $this->reencode($raw, $info[0], $info[1]);
        $path = 'lost-pets/'.$report->organization_id.'/'.$report->public_id.'.jpg';
        Storage::disk(self::DISK)->put($path, $jpeg);
        $report->forceFill(['photo_path' => $path, 'photo_updated_at' => now()])->save();
    }

    public function remove(LostPetReport $report): void
    {
        if ($report->photo_path !== null) {
            Storage::disk(self::DISK)->delete($report->photo_path);
            $report->forceFill(['photo_path' => null, 'photo_updated_at' => null])->save();
        }
    }

    /** @return string|null binary JPEG of an active report's photo (null = no photo or no longer public) */
    public function read(LostPetReport $report): ?string
    {
        if (! self::enabled() || $report->status !== 'active' || $report->photo_path === null || ! Storage::disk(self::DISK)->exists($report->photo_path)) {
            return null;
        }

        return Storage::disk(self::DISK)->get($report->photo_path);
    }

    private function reencode(string $raw, int $width, int $height): string
    {
        $source = @imagecreatefromstring($raw);
        if ($source === false) {
            throw new LostPetPhotoException('type');
        }

        $max = max(200, (int) config('portal.lost_pets.photo_max_side', 1280));
        $scale = min(1.0, $max / max($width, $height));
        $w = max(1, (int) round($width * $scale));
        $h = max(1, (int) round($height * $scale));

        $canvas = imagecreatetruecolor($w, $h);
        imagefill($canvas, 0, 0, (int) imagecolorallocate($canvas, 255, 255, 255)); // transparency becomes white
        imagecopyresampled($canvas, $source, 0, 0, 0, 0, $w, $h, $width, $height);

        ob_start();
        imagejpeg($canvas, null, 82);
        $jpeg = (string) ob_get_clean();

        return $jpeg;
    }
}

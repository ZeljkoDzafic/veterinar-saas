<?php

declare(strict_types=1);

namespace App\Support\Images;

/**
 * Turns an untrusted JPEG/PNG upload into a plain, downscaled JPEG. The type is decided from the CONTENT, the pixel
 * count is capped (decompression bomb guard) and the image is decoded and RE-ENCODED, so EXIF (GPS, device, time),
 * ICC and every other metadata block are dropped and the original bytes are never kept.
 */
final class SafeJpeg
{
    /**
     * @return string|null binary JPEG, or null when the bytes are not an acceptable JPEG/PNG
     */
    public static function fromUpload(string $raw, int $maxPixels, int $maxSide): ?string
    {
        $info = @getimagesizefromstring($raw);
        if ($info === false || ! in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG], true) || $maxPixels < $info[0] * $info[1]) {
            return null;
        }
        $source = @imagecreatefromstring($raw);
        if ($source === false) {
            return null;
        }

        $max = max(200, $maxSide);
        $scale = min(1.0, $max / max($info[0], $info[1]));
        $w = max(1, (int) round($info[0] * $scale));
        $h = max(1, (int) round($info[1] * $scale));

        $canvas = imagecreatetruecolor($w, $h);
        imagefill($canvas, 0, 0, (int) imagecolorallocate($canvas, 255, 255, 255)); // transparency becomes white
        imagecopyresampled($canvas, $source, 0, 0, 0, 0, $w, $h, $info[0], $info[1]);

        ob_start();
        imagejpeg($canvas, null, 82);

        return (string) ob_get_clean();
    }
}

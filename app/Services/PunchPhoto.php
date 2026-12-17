<?php

namespace App\Services;

use App\Models\Attendance;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use InvalidArgumentException;

/**
 * Check-in / check-out selfies. Security rules:
 *  - stored on the PRIVATE disk (never web-accessible); served only through authorised routes
 *  - the upload is fully re-encoded with GD, which strips EXIF/GPS and any hidden payload
 *  - only real JPEG/PNG images of sane size are accepted; random file names
 */
class PunchPhoto
{
    private const DISK = 'local';

    /** @return string stored path */
    public static function store(int $employeeId, string $date, string $type, string $base64): string
    {
        $raw = base64_decode($base64, true);
        if ($raw === false || $raw === '' || strlen($raw) > config('face.photo_max_bytes')) {
            throw new InvalidArgumentException('The photo is missing, corrupt or too large.');
        }

        $info = @getimagesizefromstring($raw);
        if (!$info || !in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG], true) || $info[0] > 4000 || $info[1] > 4000) {
            throw new InvalidArgumentException('The photo must be a normal JPEG or PNG image.');
        }

        $src = @imagecreatefromstring($raw);
        if (!$src) {
            throw new InvalidArgumentException('The photo could not be read.');
        }

        // Downscale (keeps the file small) and re-encode as JPEG, dropping all metadata.
        $w = imagesx($src);
        $h = imagesy($src);
        $max = (int) config('face.photo_max_width');
        if ($w > $max) {
            $scaled = imagescale($src, $max);
            imagedestroy($src);
            $src = $scaled;
        }

        ob_start();
        imagejpeg($src, null, 72);
        $jpeg = ob_get_clean();
        imagedestroy($src);

        $path = sprintf('attendance-photos/%d/%s-%s-%s.jpg', $employeeId, $date, $type, Str::random(24));
        Storage::disk(self::DISK)->put($path, $jpeg);

        return $path;
    }

    public static function delete(?string $path): void
    {
        if ($path) {
            Storage::disk(self::DISK)->delete($path);
        }
    }

    public static function deleteFor(Attendance $a): void
    {
        self::delete($a->check_in_photo);
        self::delete($a->check_out_photo);
    }

    /** Remove every photo of an employee (used when the employee is deleted). */
    public static function purgeEmployee(int $employeeId): void
    {
        Storage::disk(self::DISK)->deleteDirectory("attendance-photos/{$employeeId}");
    }

    /** Streamed response for an authorised viewer; 404 if there is no such photo. */
    public static function response(?string $path)
    {
        abort_unless($path && Storage::disk(self::DISK)->exists($path), 404);

        return Storage::disk(self::DISK)->response($path, null, [
            'Content-Type' => 'image/jpeg',
            'Cache-Control' => 'private, max-age=300',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}

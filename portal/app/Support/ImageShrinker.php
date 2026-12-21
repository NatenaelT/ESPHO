<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;

/**
 * Shrinks large photos (e.g. straight from a phone) before they are stored, so
 * uploads stay easy for people and pages stay fast. Uses GD when available and
 * leaves the file untouched otherwise. Also drops EXIF data (location etc.).
 */
final class ImageShrinker
{
    public static function shrink(UploadedFile $file, int $maxSide = 2000, int $quality = 82): void
    {
        if (! function_exists('imagecreatefromstring') || ! str_starts_with((string) $file->getMimeType(), 'image/')) {
            return;
        }
        $path = $file->getRealPath();
        $info = @getimagesize($path);
        if (! $info || ! in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true)) {
            return;
        }
        [$w, $h] = $info;
        if ($w <= $maxSide && $h <= $maxSide && $info[2] !== IMAGETYPE_JPEG) {
            return;
        }
        $src = @imagecreatefromstring((string) file_get_contents($path));
        if (! $src) {
            return;
        }
        if ($info[2] === IMAGETYPE_JPEG && function_exists('exif_read_data')) {
            $o = (int) (@exif_read_data($path)['Orientation'] ?? 1);
            $src = match ($o) { 3 => imagerotate($src, 180, 0), 6 => imagerotate($src, -90, 0), 8 => imagerotate($src, 90, 0), default => $src };
            [$w, $h] = [imagesx($src), imagesy($src)];
        }
        $scale = min(1, $maxSide / max($w, $h));
        $dst = imagecreatetruecolor(max(1, (int) round($w * $scale)), max(1, (int) round($h * $scale)));
        imagealphablending($dst, false);
        imagesavealpha($dst, true);
        imagecopyresampled($dst, $src, 0, 0, 0, 0, imagesx($dst), imagesy($dst), $w, $h);
        match ($info[2]) {
            IMAGETYPE_PNG => imagepng($dst, $path, 8),
            IMAGETYPE_WEBP => imagewebp($dst, $path, $quality),
            default => imagejpeg($dst, $path, $quality),
        };
        clearstatcache(true, $path);
    }
}

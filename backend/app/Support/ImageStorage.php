<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Stores uploaded images as WebP at their original pixel dimensions, lowering the
 * encoder quality until the file is at most half the size of the upload.
 */
class ImageStorage
{
    public const TARGET_RATIO = 0.5;

    /** @var list<int> */
    private const QUALITIES = [82, 74, 66, 58, 50, 42, 34];

    public static function storeAsWebp(UploadedFile $file, string $directory, string $disk = 'public'): string
    {
        $webp = self::encode($file);

        if ($webp === null) {
            return $file->store($directory, $disk);
        }

        $path = trim($directory, '/').'/'.Str::uuid().'.webp';
        Storage::disk($disk)->put($path, $webp);

        return $path;
    }

    private static function encode(UploadedFile $file): ?string
    {
        if (! function_exists('imagewebp') || ! function_exists('imagecreatefromstring')) {
            return null;
        }

        $original = @file_get_contents($file->getRealPath());
        if ($original === false || $original === '' || self::isAnimated($original)) {
            return null;
        }

        $image = @imagecreatefromstring($original);
        if ($image === false) {
            return null;
        }

        $image = self::orient($image, $file->getRealPath());
        imagepalettetotruecolor($image);
        imagealphablending($image, true);
        imagesavealpha($image, true);

        $limit = (int) floor(strlen($original) * self::TARGET_RATIO);
        $best = null;

        foreach (self::QUALITIES as $quality) {
            ob_start();
            $ok = imagewebp($image, null, $quality);
            $data = (string) ob_get_clean();
            if (! $ok || $data === '') {
                continue;
            }
            $best = $data;
            if (strlen($data) <= $limit) {
                break;
            }
        }

        return $best;
    }

    private static function isAnimated(string $bytes): bool
    {
        return str_starts_with($bytes, 'GIF8') && substr_count($bytes, "\x00\x21\xF9\x04") > 1
            || (str_starts_with($bytes, 'RIFF') && str_contains(substr($bytes, 0, 64), 'ANIM'));
    }

    private static function orient(\GdImage $image, string $path): \GdImage
    {
        if (! function_exists('exif_read_data')) {
            return $image;
        }

        $exif = @exif_read_data($path);
        $rotation = match ($exif['Orientation'] ?? 1) {
            3 => 180,
            6 => -90,
            8 => 90,
            default => 0,
        };

        if ($rotation === 0) {
            return $image;
        }

        return imagerotate($image, $rotation, 0) ?: $image;
    }
}

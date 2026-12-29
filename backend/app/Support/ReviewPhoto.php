<?php

namespace App\Support;

use GdImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Saves a customer's photo as a new, smaller WebP. The file they sent is never kept, so nothing
 * hidden in it (like the place it was taken) reaches the website.
 */
class ReviewPhoto
{
    private const MAX_SIDE = 1200;

    /** The path on the public disk, or null when the file cannot be read as a photo. */
    public static function store(UploadedFile $file): ?string
    {
        $image = @imagecreatefromstring($file->getContent());

        if (! $image) {
            return null;
        }

        $image = self::upright($image, $file);
        $scale = min(1, self::MAX_SIDE / max(imagesx($image), imagesy($image)));
        $width = max(1, (int) round(imagesx($image) * $scale));
        $height = max(1, (int) round(imagesy($image) * $scale));

        $small = imagecreatetruecolor($width, $height);
        imagealphablending($small, false);
        imagesavealpha($small, true);
        imagecopyresampled($small, $image, 0, 0, 0, 0, $width, $height, imagesx($image), imagesy($image));

        ob_start();
        $saved = imagewebp($small, null, 80);
        $webp = (string) ob_get_clean();
        $path = 'reviews/'.Str::random(40).'.webp';

        return $saved && $webp !== '' && Storage::disk('public')->put($path, $webp) ? $path : null;
    }

    /** Phones save photos sideways, with a note on how to turn them. */
    private static function upright(GdImage $image, UploadedFile $file): GdImage
    {
        if ($file->getMimeType() !== 'image/jpeg' || ! function_exists('exif_read_data')) {
            return $image;
        }

        $exif = @exif_read_data($file->getRealPath());
        $angle = match ($exif['Orientation'] ?? 1) {
            3 => 180,
            6 => -90,
            8 => 90,
            default => 0,
        };

        return $angle ? (imagerotate($image, $angle, 0) ?: $image) : $image;
    }
}

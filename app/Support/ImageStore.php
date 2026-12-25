<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Keeps images on the public disk (a Laravel Cloud bucket in production). Pages refer to
 * them as /media/{path}, so their address on this site never depends on where they live.
 */
class ImageStore
{
    /** Width of the copy shown on the page; the full image is linked from it. */
    private const DISPLAY_WIDTH = 1300;

    public static function url(string $path): string
    {
        return '/media/'.$path;
    }

    /**
     * Stores an uploaded photo and a smaller copy for the page.
     *
     * @return array{full: string, display: string} Site URLs of both copies.
     */
    public static function storeUpload(UploadedFile $file): array
    {
        $extension = strtolower($file->extension() ?: 'jpg');
        $name = 'uploads/'.now()->format('Y/m/').Str::random(16);
        $full = "{$name}.{$extension}";
        $contents = $file->getContent();

        Storage::disk('public')->put($full, $contents);

        $small = self::shrink($contents);
        $display = $small ? "{$name}_small.jpg" : $full;

        if ($small) {
            Storage::disk('public')->put($display, $small);
        }

        return ['full' => self::url($full), 'display' => self::url($display)];
    }

    /** Copies a remote image to the given path unless it is already there. */
    public static function copyFrom(string $url, string $path): bool
    {
        if (Storage::disk('public')->exists($path)) {
            return true;
        }

        $response = Http::timeout(60)->retry(2, 1000)->get($url);

        if (! $response->successful()) {
            return false;
        }

        return Storage::disk('public')->put($path, $response->body());
    }

    /** A JPEG no wider than the page needs, or null when the image is small enough already. */
    private static function shrink(string $contents): ?string
    {
        if (! function_exists('imagecreatefromstring') || ! ($image = @imagecreatefromstring($contents))) {
            return null;
        }

        if (imagesx($image) <= self::DISPLAY_WIDTH) {
            return null;
        }

        $orientation = function_exists('exif_read_data')
            ? (@exif_read_data('data://image/jpeg;base64,'.base64_encode($contents))['Orientation'] ?? 1)
            : 1;
        $image = match ($orientation) {
            3 => imagerotate($image, 180, 0),
            6 => imagerotate($image, -90, 0),
            8 => imagerotate($image, 90, 0),
            default => $image,
        };

        $resized = imagescale($image, min(self::DISPLAY_WIDTH, imagesx($image)));
        ob_start();
        imagejpeg($resized, null, 82);

        return ob_get_clean();
    }
}

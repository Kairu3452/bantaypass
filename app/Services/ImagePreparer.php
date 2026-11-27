<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Prepares uploaded images for display and stores them safely.
 *
 *  1. Re-checks the real image type from the file bytes (not the name).
 *  2. Rejects oversized pixel counts (decompression bombs).
 *  3. Fixes phone-camera rotation (EXIF), then center-crops to a fixed size.
 *  4. Re-encodes to a fresh WebP/JPEG. This drops EXIF/GPS metadata and any
 *     code hidden inside the original file.
 *  5. Saves under a random UUID name on the public disk, so the user's file
 *     name is never used on the server.
 */
class ImagePreparer
{
    private const MAX_PIXELS = 40_000_000;

    private const ALLOWED = [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP];

    public function store(UploadedFile $file, string $directory, int $width, int $height): string
    {
        return $this->storeFromPath($file->getRealPath(), $directory, $width, $height);
    }

    public function storeFromPath(string $path, string $directory, int $width, int $height): string
    {
        $info = @getimagesize($path);

        if ($info === false || ! in_array($info[2], self::ALLOWED, true)) {
            throw ValidationException::withMessages(['image' => 'The file is not a valid JPG, PNG, or WebP image.']);
        }

        if ($info[0] * $info[1] > self::MAX_PIXELS) {
            throw ValidationException::withMessages(['image' => 'The image is too large to process (over 40 megapixels).']);
        }

        $source = match ($info[2]) {
            IMAGETYPE_JPEG => @imagecreatefromjpeg($path),
            IMAGETYPE_PNG => @imagecreatefrompng($path),
            IMAGETYPE_WEBP => @imagecreatefromwebp($path),
        };

        if (! $source) {
            throw ValidationException::withMessages(['image' => 'The image could not be read. Try another file.']);
        }

        $source = $this->applyExifOrientation($source, $path, $info[2]);
        $canvas = $this->coverCrop($source, $width, $height);
        imagedestroy($source);

        [$binary, $extension] = $this->encode($canvas);
        imagedestroy($canvas);

        $name = trim($directory, '/').'/'.Str::uuid().'.'.$extension;
        Storage::disk('public')->put($name, $binary);

        return $name;
    }

    public function delete(?string $path): void
    {
        if ($path && Storage::disk('public')->exists($path)) {
            Storage::disk('public')->delete($path);
        }
    }

    private function coverCrop(\GdImage $source, int $width, int $height): \GdImage
    {
        $srcW = imagesx($source);
        $srcH = imagesy($source);
        $scale = max($width / $srcW, $height / $srcH);
        $cropW = (int) round($width / $scale);
        $cropH = (int) round($height / $scale);
        $srcX = (int) floor(($srcW - $cropW) / 2);
        $srcY = (int) floor(($srcH - $cropH) / 2);

        $canvas = imagecreatetruecolor($width, $height);
        imagealphablending($canvas, false);
        imagesavealpha($canvas, true);
        imagefill($canvas, 0, 0, imagecolorallocatealpha($canvas, 255, 255, 255, 127));
        imagecopyresampled($canvas, $source, 0, 0, $srcX, $srcY, $width, $height, $cropW, $cropH);

        return $canvas;
    }

    /**
     * @return array{0: string, 1: string}
     */
    private function encode(\GdImage $canvas): array
    {
        $quality = (int) config('bantaypass.images.quality', 82);
        ob_start();

        if (function_exists('imagewebp')) {
            imagewebp($canvas, null, $quality);

            return [ob_get_clean(), 'webp'];
        }

        // JPEG has no transparency: flatten onto white first.
        $flat = imagecreatetruecolor(imagesx($canvas), imagesy($canvas));
        imagefill($flat, 0, 0, imagecolorallocate($flat, 255, 255, 255));
        imagecopy($flat, $canvas, 0, 0, 0, 0, imagesx($canvas), imagesy($canvas));
        imagejpeg($flat, null, $quality);
        imagedestroy($flat);

        return [ob_get_clean(), 'jpg'];
    }

    private function applyExifOrientation(\GdImage $image, string $path, int $type): \GdImage
    {
        if ($type !== IMAGETYPE_JPEG || ! function_exists('exif_read_data')) {
            return $image;
        }

        $orientation = (int) (@exif_read_data($path)['Orientation'] ?? 1);
        $angle = match ($orientation) { 3 => 180, 6 => -90, 8 => 90, default => 0 };

        if ($angle === 0) {
            return $image;
        }

        $rotated = imagerotate($image, $angle, 0);
        imagedestroy($image);

        return $rotated;
    }
}

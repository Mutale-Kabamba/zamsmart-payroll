<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Zero-dependency PHP GD image optimizer.
 * Automatically resizes oversized uploads, fixes mobile EXIF rotation,
 * preserves PNG/WebP transparency, and compresses to crisp WebP/JPEG/PNG.
 * Gracefully falls back to storing the original file if GD cannot decode it.
 */
class ImageOptimizer
{
    public static function storeAvatar(UploadedFile $file, string $directory = 'avatars', ?string $disk = null, ?string $prefix = null): string
    {
        return self::store($file, $directory, $disk, maxW: 512, maxH: 512, quality: 82, preferWebp: true, prefix: $prefix);
    }

    public static function storeLogo(UploadedFile $file, string $directory = 'branding', ?string $disk = null): string
    {
        // Keep PNG/WebP transparency intact for logos.
        return self::store($file, $directory, $disk, maxW: 640, maxH: 240, quality: 86, preferWebp: true);
    }

    public static function store(
        UploadedFile $file,
        string $directory,
        ?string $disk = null,
        int $maxW = 1600,
        int $maxH = 1600,
        int $quality = 82,
        bool $preferWebp = true,
        ?string $prefix = null
    ): string {
        $diskName = $disk ?: config('filesystems.default', 'local');
        $directory = trim($directory, '/');

        if (! extension_loaded('gd')) {
            return $file->store($directory, $diskName);
        }

        try {
            $path = $file->getRealPath();
            $info = @getimagesize($path);
            if (! $info || empty($info[0]) || empty($info[1])) {
                return $file->store($directory, $diskName);
            }

            [$srcW, $srcH, $type] = $info;
            $src = match ($type) {
                IMAGETYPE_JPEG => @imagecreatefromjpeg($path),
                IMAGETYPE_PNG => @imagecreatefrompng($path),
                IMAGETYPE_WEBP => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($path) : false,
                default => false,
            };

            if (! $src) {
                return $file->store($directory, $diskName);
            }

            // Fix mobile camera EXIF rotation on JPEGs so portrait photos never save sideways.
            if ($type === IMAGETYPE_JPEG && function_exists('exif_read_data')) {
                $exif = @exif_read_data($path);
                $orientation = (int) ($exif['Orientation'] ?? 1);
                $rotated = match ($orientation) {
                    3 => imagerotate($src, 180, 0),
                    6 => imagerotate($src, -90, 0),
                    8 => imagerotate($src, 90, 0),
                    default => null,
                };
                if ($rotated) {
                    imagedestroy($src);
                    $src = $rotated;
                    $srcW = imagesx($src);
                    $srcH = imagesy($src);
                }
            }

            // Scale down proportionally if larger than maxW x maxH (never upscale).
            $ratio = min(1.0, $maxW / $srcW, $maxH / $srcH);
            $dstW = max(1, (int) round($srcW * $ratio));
            $dstH = max(1, (int) round($srcH * $ratio));

            $dst = imagecreatetruecolor($dstW, $dstH);
            $hasAlpha = in_array($type, [IMAGETYPE_PNG, IMAGETYPE_WEBP], true);

            if ($hasAlpha) {
                imagealphablending($dst, false);
                imagesavealpha($dst, true);
                $transparent = imagecolorallocatealpha($dst, 0, 0, 0, 127);
                imagefilledrectangle($dst, 0, 0, $dstW, $dstH, $transparent);
            }

            imagecopyresampled($dst, $src, 0, 0, 0, 0, $dstW, $dstH, $srcW, $srcH);

            // Encode output (prefer WebP when supported for smallest payload).
            $ext = 'jpg';
            ob_start();
            if ($preferWebp && function_exists('imagewebp')) {
                $ext = 'webp';
                imagewebp($dst, null, $quality);
            } elseif ($hasAlpha) {
                $ext = 'png';
                imagepng($dst, null, 6);
            } else {
                $ext = 'jpg';
                imagejpeg($dst, null, $quality);
            }
            $binary = (string) ob_get_clean();

            imagedestroy($src);
            imagedestroy($dst);

            if ($binary === '') {
                return $file->store($directory, $diskName);
            }

            $base = $prefix ? trim($prefix, '-').'-'.Str::random(6) : Str::random(24);
            $storedPath = "{$directory}/{$base}.{$ext}";
            Storage::disk($diskName)->put($storedPath, $binary);

            return $storedPath;
        } catch (\Throwable $e) {
            Log::warning('ImageOptimizer fallback to original upload: '.$e->getMessage());

            return $file->store($directory, $diskName);
        }
    }
}

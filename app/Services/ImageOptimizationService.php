<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ImageOptimizationService
{
    /**
     * Optimize (resize + compress to WebP/JPEG) and store an uploaded image.
     * Falls back cleanly to standard storage if the file is SVG, animated GIF,
     * GD is unavailable, or optimization does not reduce file size.
     */
    public function storeOptimized(
        UploadedFile $file,
        string $directory,
        int $maxWidth = 1400,
        int $maxHeight = 1750,
        int $quality = 82,
        string $disk = 'public'
    ): string {
        $directory = trim($directory, '/');

        try {
            if (!extension_loaded('gd')) {
                return $file->store($directory, $disk);
            }

            $mime = strtolower((string) $file->getMimeType());
            $ext = strtolower((string) $file->getClientOriginalExtension());

            // Never rasterize vector/icon formats
            if (in_array($ext, ['svg', 'ico'], true) || str_contains($mime, 'svg')) {
                return $file->store($directory, $disk);
            }

            $realPath = $file->getRealPath();
            if (!$realPath || !is_readable($realPath)) {
                return $file->store($directory, $disk);
            }

            // Preserve animated GIFs untouched
            if (($ext === 'gif' || $mime === 'image/gif') && $this->isAnimatedGif($realPath)) {
                return $file->store($directory, $disk);
            }

            $imageInfo = @getimagesize($realPath);
            $imageType = $imageInfo[2] ?? null;

            $image = $this->loadGdImage($realPath, $imageType);
            if (!$image) {
                return $file->store($directory, $disk);
            }

            // Auto-rotate JPEGs based on EXIF orientation (phone portrait photos)
            if ($imageType === IMAGETYPE_JPEG) {
                $image = $this->applyExifOrientation($image, $realPath);
            }

            $origW = imagesx($image);
            $origH = imagesy($image);
            if ($origW <= 0 || $origH <= 0) {
                imagedestroy($image);
                return $file->store($directory, $disk);
            }

            // Ensure truecolor + alpha preservation (required for WebP & clean resampling)
            if (!imageistruecolor($image) && function_exists('imagepalettetotruecolor')) {
                imagepalettetotruecolor($image);
            }
            imagealphablending($image, true);
            imagesavealpha($image, true);

            // Resize proportionally if larger than target bounds (never upscale)
            $ratio = min($maxWidth / $origW, $maxHeight / $origH, 1.0);
            $wasResized = $ratio < 1.0;

            if ($wasResized) {
                $newW = max(1, (int) round($origW * $ratio));
                $newH = max(1, (int) round($origH * $ratio));

                $resized = imagecreatetruecolor($newW, $newH);
                imagealphablending($resized, false);
                imagesavealpha($resized, true);
                $transparent = imagecolorallocatealpha($resized, 0, 0, 0, 127);
                imagefilledrectangle($resized, 0, 0, $newW, $newH, $transparent);
                imagecopyresampled($resized, $image, 0, 0, 0, 0, $newW, $newH, $origW, $origH);

                imagedestroy($image);
                $image = $resized;
            }

            // Encode to WebP (preferred: smallest size + alpha support) or JPEG fallback
            [$binary, $targetExt] = $this->encodeWithAdaptiveQuality($image, $quality);
            imagedestroy($image);

            if ($binary === null || strlen($binary) === 0) {
                return $file->store($directory, $disk);
            }

            // If not resized and already an optimized WebP/JPEG smaller than re-encoded output, keep original
            $originalSize = (int) $file->getSize();
            if (!$wasResized && $originalSize > 0 && strlen($binary) >= $originalSize && in_array($ext, ['webp', 'jpg', 'jpeg'], true)) {
                return $file->store($directory, $disk);
            }

            $filename = Str::uuid()->toString() . '.' . $targetExt;
            $relativePath = ($directory !== '' ? $directory . '/' : '') . $filename;

            Storage::disk($disk)->put($relativePath, $binary);

            return $relativePath;
        } catch (\Throwable $e) {
            Log::warning('ImageOptimizationService fallback to raw store: ' . $e->getMessage());
            return $file->store($directory, $disk);
        }
    }

    /**
     * Load a GD image resource from path using detected image type or binary string fallback.
     */
    protected function loadGdImage(string $path, ?int $imageType)
    {
        $image = match ($imageType) {
            IMAGETYPE_JPEG => function_exists('imagecreatefromjpeg') ? @imagecreatefromjpeg($path) : false,
            IMAGETYPE_PNG => function_exists('imagecreatefrompng') ? @imagecreatefrompng($path) : false,
            IMAGETYPE_WEBP => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($path) : false,
            IMAGETYPE_GIF => function_exists('imagecreatefromgif') ? @imagecreatefromgif($path) : false,
            IMAGETYPE_BMP => function_exists('imagecreatefrombmp') ? @imagecreatefrombmp($path) : false,
            defined('IMAGETYPE_AVIF') ? IMAGETYPE_AVIF : -1 => function_exists('imagecreatefromavif') ? @imagecreatefromavif($path) : false,
            default => false,
        };

        if (!$image) {
            $raw = @file_get_contents($path);
            if ($raw !== false) {
                $image = @imagecreatefromstring($raw);
            }
        }

        return $image ?: null;
    }

    /**
     * Correct image rotation using EXIF Orientation tag.
     */
    protected function applyExifOrientation($image, string $path)
    {
        if (!function_exists('exif_read_data')) {
            return $image;
        }

        $exif = @exif_read_data($path);
        $orientation = (int) ($exif['Orientation'] ?? 1);

        $angle = match ($orientation) {
            3 => 180,
            6 => -90,
            8 => 90,
            default => 0,
        };

        if ($angle !== 0) {
            $rotated = @imagerotate($image, $angle, 0);
            if ($rotated) {
                imagedestroy($image);
                return $rotated;
            }
        }

        return $image;
    }

    /**
     * Encode GD image to WebP (or JPEG fallback) with adaptive quality reduction
     * when the resulting file is still heavy (> 450 KB / > 800 KB).
     *
     * @return array{0: ?string, 1: string}
     */
    protected function encodeWithAdaptiveQuality($image, int $initialQuality): array
    {
        $canWebp = function_exists('imagewebp');

        if ($canWebp) {
            $binary = $this->encodeWebp($image, $initialQuality);
            if ($binary !== null && strlen($binary) > 450 * 1024 && $initialQuality > 72) {
                $smaller = $this->encodeWebp($image, 72);
                if ($smaller !== null && strlen($smaller) < strlen($binary)) {
                    $binary = $smaller;
                }
            }
            if ($binary !== null && strlen($binary) > 800 * 1024) {
                $smaller = $this->encodeWebp($image, 62);
                if ($smaller !== null && strlen($smaller) < strlen($binary)) {
                    $binary = $smaller;
                }
            }
            if ($binary !== null) {
                return [$binary, 'webp'];
            }
        }

        // JPEG fallback (flatten transparency onto white canvas)
        if (function_exists('imagejpeg')) {
            $w = imagesx($image);
            $h = imagesy($image);
            $flat = imagecreatetruecolor($w, $h);
            $white = imagecolorallocate($flat, 255, 255, 255);
            imagefilledrectangle($flat, 0, 0, $w, $h, $white);
            imagecopy($flat, $image, 0, 0, 0, 0, $w, $h);

            $binary = $this->encodeJpeg($flat, $initialQuality);
            if ($binary !== null && strlen($binary) > 450 * 1024 && $initialQuality > 72) {
                $smaller = $this->encodeJpeg($flat, 72);
                if ($smaller !== null && strlen($smaller) < strlen($binary)) {
                    $binary = $smaller;
                }
            }
            imagedestroy($flat);

            if ($binary !== null) {
                return [$binary, 'jpg'];
            }
        }

        return [null, 'jpg'];
    }

    protected function encodeWebp($image, int $quality): ?string
    {
        ob_start();
        $ok = @imagewebp($image, null, max(10, min(100, $quality)));
        $data = ob_get_clean();

        return ($ok && is_string($data) && strlen($data) > 0) ? $data : null;
    }

    protected function encodeJpeg($image, int $quality): ?string
    {
        ob_start();
        $ok = @imagejpeg($image, null, max(10, min(100, $quality)));
        $data = ob_get_clean();

        return ($ok && is_string($data) && strlen($data) > 0) ? $data : null;
    }

    /**
     * Detect whether a GIF file contains multiple animation frames.
     */
    protected function isAnimatedGif(string $path): bool
    {
        $fh = @fopen($path, 'rb');
        if (!$fh) {
            return false;
        }

        $count = 0;
        while (!feof($fh) && $count < 2) {
            $chunk = fread($fh, 1024 * 100);
            if ($chunk === false) {
                break;
            }
            $count += preg_match_all('#\x00\x21\xF9\x04.{4}\x00[\x2C\x21]#s', $chunk);
        }
        fclose($fh);

        return $count > 1;
    }
}

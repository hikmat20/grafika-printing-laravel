<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Menyimpan gambar unggahan dalam ukuran ringan: diperkecil ke lebar
 * maksimum lalu dikodekan ulang sebagai WebP (atau PNG bila diminta).
 */
class OptimizedImage
{
    public const MAX_WIDTH = 1600;

    public const QUALITY = 82;

    /**
     * @return string path relatif disk "public", mis. "uploads/xxx.webp"
     */
    public static function store(UploadedFile $file, string $dir, int $maxWidth = self::MAX_WIDTH, string $format = 'webp', int $quality = self::QUALITY): string
    {
        $path = $file->getRealPath();
        $info = @getimagesize($path);
        $mime = $info['mime'] ?? $file->getMimeType();

        // GIF bisa beranimasi; biarkan apa adanya.
        if ($mime === 'image/gif') {
            return $file->store($dir, 'public');
        }

        $binary = self::encode($path, $mime, $maxWidth, $format, $quality);
        if ($binary === null) {
            return $file->store($dir, 'public');
        }

        [$data, $extension] = $binary;
        $name = $dir.'/'.Str::random(40).'.'.$extension;
        Storage::disk('public')->put($name, $data);

        return $name;
    }

    /**
     * Baca file gambar, perkecil, lalu kodekan ulang.
     *
     * @return array{0: string, 1: string}|null [data biner, ekstensi]
     */
    public static function encode(string $path, string $mime, int $maxWidth = self::MAX_WIDTH, string $format = 'webp', int $quality = self::QUALITY): ?array
    {
        $source = match ($mime) {
            'image/jpeg' => @imagecreatefromjpeg($path),
            'image/png' => @imagecreatefrompng($path),
            'image/webp' => @imagecreatefromwebp($path),
            'image/avif' => function_exists('imagecreatefromavif') ? @imagecreatefromavif($path) : null,
            default => null,
        };
        if (! $source) {
            return null;
        }

        if ($mime === 'image/jpeg' && function_exists('exif_read_data')) {
            $orientation = (int) (@exif_read_data($path)['Orientation'] ?? 1);
            $source = match ($orientation) {
                3 => imagerotate($source, 180, 0),
                6 => imagerotate($source, -90, 0),
                8 => imagerotate($source, 90, 0),
                default => $source,
            };
        }

        $width = imagesx($source);
        $height = imagesy($source);
        if ($width > $maxWidth) {
            $newWidth = $maxWidth;
            $newHeight = max(1, (int) round($height * $maxWidth / $width));
            $resized = imagecreatetruecolor($newWidth, $newHeight);
            imagealphablending($resized, false);
            imagesavealpha($resized, true);
            imagecopyresampled($resized, $source, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);
            $source = $resized;
        }

        imagepalettetotruecolor($source);
        imagealphablending($source, true);
        imagesavealpha($source, true);

        ob_start();
        if ($format === 'png') {
            imagepng($source, null, 6);
        } else {
            imagewebp($source, null, $quality);
        }
        $data = (string) ob_get_clean();

        return [$data, $format === 'png' ? 'png' : 'webp'];
    }
}

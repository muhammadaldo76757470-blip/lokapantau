<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

class ImageSanitizer
{
    private const MAX_DIMENSION = 2000;

    private const JPEG_QUALITY = 85;

    /**
     * Dekode ulang gambar menjadi JPEG bersih (tanpa EXIF/GPS/metadata) dan simpan ke disk.
     */
    public function store(UploadedFile $file, string $directory, string $disk = 'public'): string
    {
        $contents = @file_get_contents($file->getRealPath());

        if ($contents === false) {
            throw new RuntimeException('Berkas gambar tidak dapat dibaca.');
        }

        $source = @imagecreatefromstring($contents);

        if ($source === false) {
            throw new RuntimeException('Berkas gambar tidak valid.');
        }

        $width = imagesx($source);
        $height = imagesy($source);

        if ($width > self::MAX_DIMENSION || $height > self::MAX_DIMENSION) {
            $scale = min(self::MAX_DIMENSION / $width, self::MAX_DIMENSION / $height);
            $newWidth = max(1, (int) round($width * $scale));
            $newHeight = max(1, (int) round($height * $scale));

            $resized = imagecreatetruecolor($newWidth, $newHeight);
            imagefill($resized, 0, 0, imagecolorallocate($resized, 255, 255, 255));
            imagecopyresampled($resized, $source, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);
            imagedestroy($source);

            $source = $resized;
            $width = $newWidth;
            $height = $newHeight;
        }

        // Ratakan ke latar putih untuk membuang kanal alpha dan seluruh metadata asli.
        $canvas = imagecreatetruecolor($width, $height);
        imagefill($canvas, 0, 0, imagecolorallocate($canvas, 255, 255, 255));
        imagecopy($canvas, $source, 0, 0, 0, 0, $width, $height);
        imagedestroy($source);

        ob_start();
        imagejpeg($canvas, null, self::JPEG_QUALITY);
        $jpeg = ob_get_clean();
        imagedestroy($canvas);

        if ($jpeg === false || $jpeg === '') {
            throw new RuntimeException('Gambar gagal diproses.');
        }

        $path = trim($directory, '/').'/'.Str::uuid()->toString().'.jpg';
        Storage::disk($disk)->put($path, $jpeg);

        return $path;
    }
}

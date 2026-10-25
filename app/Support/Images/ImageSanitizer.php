<?php

namespace App\Support\Images;

use App\Exceptions\InvalidImageException;
use finfo;
use GdImage;

/**
 * Validates an uploaded raster image by its actual content and re-encodes it to
 * WebP. Re-encoding keeps only pixel data, so EXIF/GPS metadata, embedded
 * profiles, and any bytes smuggled into the original file are discarded.
 */
class ImageSanitizer
{
    private const array ALLOWED_TYPES = [
        IMAGETYPE_JPEG => 'image/jpeg',
        IMAGETYPE_PNG => 'image/png',
        IMAGETYPE_WEBP => 'image/webp',
    ];

    /**
     * @param  array<string, int>  $variants  Variant name => longest edge in pixels.
     * @return array<string, array{bytes: string, width: int, height: int}>
     */
    public function sanitize(string $path, array $variants, int $quality, int $minWidth, int $maxSourcePixels): array
    {
        $info = @getimagesize($path);

        if ($info === false || ! isset(self::ALLOWED_TYPES[$info[2]])) {
            throw new InvalidImageException('File harus berupa gambar JPEG, PNG, atau WebP.');
        }

        [$width, $height, $type] = $info;

        $detectedMime = (new finfo(FILEINFO_MIME_TYPE))->file($path);

        if ($detectedMime !== self::ALLOWED_TYPES[$type]) {
            throw new InvalidImageException('Isi file tidak sesuai dengan format gambarnya.');
        }

        if ($width * $height > $maxSourcePixels) {
            throw new InvalidImageException('Resolusi gambar terlalu besar.');
        }

        if ($width < $minWidth) {
            throw new InvalidImageException("Lebar gambar minimal {$minWidth} piksel.");
        }

        $image = $this->decode($path, $type);

        if ($type === IMAGETYPE_JPEG) {
            $image = $this->applyExifOrientation($image, $path);
        }

        $output = [];

        foreach ($variants as $name => $longestEdge) {
            $resized = $this->fitWithin($image, $longestEdge);
            $output[$name] = $this->encodeWebp($resized, $quality);
        }

        return $output;
    }

    private function decode(string $path, int $type): GdImage
    {
        $image = match ($type) {
            IMAGETYPE_JPEG => @imagecreatefromjpeg($path),
            IMAGETYPE_PNG => @imagecreatefrompng($path),
            IMAGETYPE_WEBP => @imagecreatefromwebp($path),
            default => false,
        };

        if (! $image instanceof GdImage) {
            throw new InvalidImageException('Gambar rusak atau tidak dapat dibaca.');
        }

        imagepalettetotruecolor($image);
        imagealphablending($image, false);
        imagesavealpha($image, true);

        return $image;
    }

    /**
     * Bake the camera orientation into the pixels before the metadata is dropped.
     */
    private function applyExifOrientation(GdImage $image, string $path): GdImage
    {
        $exif = @exif_read_data($path);
        $orientation = is_array($exif) ? (int) ($exif['Orientation'] ?? 1) : 1;

        if (in_array($orientation, [2, 7], true)) {
            imageflip($image, IMG_FLIP_HORIZONTAL);
        } elseif (in_array($orientation, [4, 5], true)) {
            imageflip($image, IMG_FLIP_VERTICAL);
        }

        $angle = match ($orientation) {
            3 => 180,
            5, 6, 7 => -90,
            8 => 90,
            default => 0,
        };

        if ($angle === 0) {
            return $image;
        }

        $rotated = imagerotate($image, $angle, 0);

        return $rotated instanceof GdImage ? $rotated : $image;
    }

    private function fitWithin(GdImage $image, int $longestEdge): GdImage
    {
        $width = imagesx($image);
        $height = imagesy($image);
        $scale = min(1, $longestEdge / max($width, $height));

        if ($scale >= 1) {
            return $image;
        }

        $targetWidth = max(1, (int) round($width * $scale));
        $targetHeight = max(1, (int) round($height * $scale));

        $canvas = imagecreatetruecolor($targetWidth, $targetHeight);

        if (! $canvas instanceof GdImage) {
            throw new InvalidImageException('Gambar tidak dapat diproses.');
        }

        imagealphablending($canvas, false);
        imagesavealpha($canvas, true);
        imagecopyresampled($canvas, $image, 0, 0, 0, 0, $targetWidth, $targetHeight, $width, $height);

        return $canvas;
    }

    /**
     * @return array{bytes: string, width: int, height: int}
     */
    private function encodeWebp(GdImage $image, int $quality): array
    {
        ob_start();
        $encoded = imagewebp($image, null, $quality);
        $bytes = (string) ob_get_clean();

        if (! $encoded || $bytes === '') {
            throw new InvalidImageException('Gambar tidak dapat diproses.');
        }

        return ['bytes' => $bytes, 'width' => imagesx($image), 'height' => imagesy($image)];
    }
}

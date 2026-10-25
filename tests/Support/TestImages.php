<?php

namespace Tests\Support;

use GdImage;

/**
 * Builds real and deliberately malicious image files for upload tests.
 */
final class TestImages
{
    public static function jpeg(int $width = 1200, int $height = 800, string $exifSegment = '', string $appendix = ''): string
    {
        $bytes = self::encode(self::canvas($width, $height), 'jpeg');

        if ($exifSegment !== '') {
            // Insert an APP1 segment right after the SOI marker.
            $payload = "Exif\0\0".$exifSegment;
            $bytes = substr($bytes, 0, 2)."\xFF\xE1".pack('n', strlen($payload) + 2).$payload.substr($bytes, 2);
        }

        return self::write($bytes.$appendix, 'jpg');
    }

    public static function png(int $width = 1200, int $height = 800): string
    {
        return self::write(self::encode(self::canvas($width, $height), 'png'), 'png');
    }

    /**
     * Minimal big-endian TIFF block with an Orientation tag, followed by marker text
     * standing in for private metadata such as GPS coordinates.
     */
    public static function exifWithOrientation(int $orientation, string $marker = 'SECRET-GPS-MARKER'): string
    {
        return "MM\0*".pack('N', 8)
            .pack('n', 1)
            .pack('nnN', 0x0112, 3, 1).pack('n', $orientation)."\0\0"
            .pack('N', 0)
            .$marker;
    }

    /**
     * A PNG header that claims huge dimensions without containing the pixel data.
     */
    public static function pngBomb(int $width = 20000, int $height = 20000): string
    {
        $ihdr = 'IHDR'.pack('NNCCCCC', $width, $height, 8, 2, 0, 0, 0);

        return self::write("\x89PNG\r\n\x1a\n".pack('N', 13).$ihdr.pack('N', crc32($ihdr)), 'png');
    }

    public static function svg(): string
    {
        return self::write('<svg xmlns="http://www.w3.org/2000/svg" onload="alert(1)"><rect width="900" height="900"/></svg>', 'svg');
    }

    public static function text(): string
    {
        return self::write('this is not an image', 'jpg');
    }

    private static function canvas(int $width, int $height): GdImage
    {
        $image = imagecreatetruecolor($width, $height);
        imagefill($image, 0, 0, (int) imagecolorallocate($image, 40, 120, 90));

        return $image;
    }

    private static function encode(GdImage $image, string $format): string
    {
        ob_start();
        $format === 'png' ? imagepng($image) : imagejpeg($image, null, 90);

        return (string) ob_get_clean();
    }

    private static function write(string $bytes, string $extension): string
    {
        $path = tempnam(sys_get_temp_dir(), 'sodekat-test-').'.'.$extension;
        file_put_contents($path, $bytes);

        return $path;
    }
}

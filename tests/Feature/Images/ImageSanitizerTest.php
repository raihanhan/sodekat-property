<?php

use App\Exceptions\InvalidImageException;
use App\Support\Images\ImageSanitizer;
use Tests\Support\TestImages;

/**
 * @return array<string, array{bytes: string, width: int, height: int}>
 */
function sanitizeTestImage(string $path): array
{
    return app(ImageSanitizer::class)->sanitize($path, ['large' => 2560, 'thumb' => 640], 82, 800, 50_000_000);
}

test('images are re-encoded to WebP in large and thumbnail sizes', function () {
    $variants = sanitizeTestImage(TestImages::jpeg(3000, 2000));

    expect(getimagesizefromstring($variants['large']['bytes'])['mime'])->toBe('image/webp')
        ->and([$variants['large']['width'], $variants['large']['height']])->toBe([2560, 1707])
        ->and([$variants['thumb']['width'], $variants['thumb']['height']])->toBe([640, 427]);
});

test('PNG and WebP sources are accepted', function () {
    expect(sanitizeTestImage(TestImages::png())['large']['width'])->toBe(1200);
});

test('EXIF metadata such as GPS data is stripped', function () {
    $source = TestImages::jpeg(1200, 800, TestImages::exifWithOrientation(1));
    expect(file_get_contents($source))->toContain('SECRET-GPS-MARKER');

    $variants = sanitizeTestImage($source);

    expect($variants['large']['bytes'])->not->toContain('SECRET-GPS-MARKER')
        ->and($variants['large']['bytes'])->not->toContain('Exif');
});

test('the camera orientation is applied before metadata is dropped', function () {
    $variants = sanitizeTestImage(TestImages::jpeg(1200, 900, TestImages::exifWithOrientation(6)));

    expect([$variants['large']['width'], $variants['large']['height']])->toBe([900, 1200]);
});

test('code appended to an image does not survive re-encoding', function () {
    $variants = sanitizeTestImage(TestImages::jpeg(appendix: "<?php echo 'pwned'; ?>"));

    expect($variants['large']['bytes'])->not->toContain('<?php');
});

test('unsafe or invalid files are rejected', function (Closure $file, string $message) {
    expect(fn () => sanitizeTestImage($file()))->toThrow(InvalidImageException::class, $message);
})->with([
    'SVG' => [fn () => TestImages::svg(), 'File harus berupa gambar'],
    'text renamed to .jpg' => [fn () => TestImages::text(), 'File harus berupa gambar'],
    'too narrow' => [fn () => TestImages::jpeg(600, 400), 'Lebar gambar minimal 800'],
    'decompression bomb' => [fn () => TestImages::pngBomb(), 'Resolusi gambar terlalu besar'],
]);

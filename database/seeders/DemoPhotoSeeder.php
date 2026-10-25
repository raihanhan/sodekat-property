<?php

namespace Database\Seeders;

use App\Actions\Properties\StorePropertyImage;
use App\Models\Property;
use GdImage;
use Illuminate\Database\Seeder;
use RuntimeException;

/**
 * Generates fictional placeholder photos (a house silhouette with a
 * "CONTOH FIKTIF" label) for demo listings that have no photos yet, using the
 * same sanitizing pipeline as admin uploads. Kept separate from
 * DemoContentSeeder because it writes files to the image disk.
 */
class DemoPhotoSeeder extends Seeder
{
    /**
     * @var list<array{0: array{int<0, 255>, int<0, 255>, int<0, 255>}, 1: array{int<0, 255>, int<0, 255>, int<0, 255>}}>
     */
    private const array PALETTES = [
        [[38, 110, 100], [214, 196, 160]],
        [[70, 96, 140], [220, 208, 180]],
        [[120, 84, 60], [226, 214, 190]],
        [[60, 120, 70], [210, 220, 190]],
    ];

    public function run(StorePropertyImage $storeImage): void
    {
        if (app()->isProduction()) {
            throw new RuntimeException('DemoPhotoSeeder must never run in production.');
        }

        $properties = Property::withTrashed()
            ->where('title', 'like', DemoContentSeeder::LABEL.'%')
            ->whereDoesntHave('images')
            ->orderBy('id')
            ->get();

        foreach ($properties as $index => $property) {
            foreach ([0, 1] as $variant) {
                $path = $this->placeholder(self::PALETTES[($index + $variant) % count(self::PALETTES)]);

                try {
                    $image = $storeImage->handle($property, $path);
                    $image->alt_text = 'Foto ilustrasi fiktif untuk listing contoh';
                    $image->save();
                } finally {
                    @unlink($path);
                }
            }
        }
    }

    /**
     * @param  array{0: array{int<0, 255>, int<0, 255>, int<0, 255>}, 1: array{int<0, 255>, int<0, 255>, int<0, 255>}}  $palette
     */
    private function placeholder(array $palette): string
    {
        [$sky, $ground] = $palette;
        $width = 1600;
        $height = 1067;

        $image = imagecreatetruecolor($width, $height);
        imagefill($image, 0, 0, $this->color($image, $sky));
        imagefilledrectangle($image, 0, (int) ($height * 0.72), $width, $height, $this->color($image, $ground));

        // House silhouette: body, roof, door, and windows.
        $white = $this->color($image, [245, 243, 236]);
        $dark = $this->color($image, [40, 40, 40]);
        imagefilledrectangle($image, 520, 470, 1080, 770, $white);
        imagefilledpolygon($image, [460, 480, 800, 230, 1140, 480], $dark);
        imagefilledrectangle($image, 760, 600, 840, 770, $dark);
        imagefilledrectangle($image, 590, 540, 690, 620, $this->color($image, $sky));
        imagefilledrectangle($image, 910, 540, 1010, 620, $this->color($image, $sky));

        $this->label($image, 'CONTOH FIKTIF', 70, 70, 8);

        $path = tempnam(sys_get_temp_dir(), 'sodekat-demo-').'.jpg';
        imagejpeg($image, $path, 88);

        return $path;
    }

    /**
     * Draw large text by scaling up GD's built-in bitmap font.
     */
    private function label(GdImage $image, string $text, int $x, int $y, int $scale): void
    {
        $font = 5;
        $canvasWidth = max(1, imagefontwidth($font) * strlen($text) + 8);
        $canvasHeight = max(1, imagefontheight($font) + 4);

        $small = imagecreatetruecolor($canvasWidth, $canvasHeight);
        imagefill($small, 0, 0, $this->color($small, [255, 255, 255]));
        imagestring($small, $font, 4, 2, $text, $this->color($small, [200, 30, 30]));

        imagecopyresized($image, $small, $x, $y, 0, 0, $canvasWidth * $scale, $canvasHeight * $scale, $canvasWidth, $canvasHeight);
    }

    /**
     * @param  array{int<0, 255>, int<0, 255>, int<0, 255>}  $rgb
     */
    private function color(GdImage $image, array $rgb): int
    {
        return (int) imagecolorallocate($image, $rgb[0], $rgb[1], $rgb[2]);
    }
}

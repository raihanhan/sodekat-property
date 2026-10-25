<?php

namespace App\Actions\Properties;

use App\Exceptions\PropertyRuleException;
use App\Models\Property;
use App\Models\PropertyImage;
use App\Support\Images\ImageSanitizer;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

class StorePropertyImage
{
    public function __construct(private ImageSanitizer $sanitizer) {}

    /**
     * Sanitize an uploaded file, store its variants on the private disk, and record it.
     * The first image of a property becomes its cover. Written files are removed if
     * anything fails, so a failed upload leaves no orphaned files behind.
     */
    public function handle(Property $property, string $sourcePath): PropertyImage
    {
        if ($property->trashed()) {
            throw new PropertyRuleException('Foto tidak dapat ditambahkan ke listing yang sudah dihapus.');
        }

        $this->ensureBelowLimit($property);

        $variants = $this->sanitizer->sanitize(
            $sourcePath,
            config('property_images.variants'),
            config('property_images.webp_quality'),
            config('property_images.min_width'),
            config('property_images.max_source_pixels'),
        );

        $diskName = config('property_images.disk');
        $disk = Storage::disk($diskName);
        $basePath = $property->id.'/'.Str::uuid().'.webp';
        $image = new PropertyImage(['disk' => $diskName, 'path' => $basePath]);
        $written = [];

        try {
            foreach ($variants as $name => $variant) {
                $path = $image->variantPath($name);
                $disk->put($path, $variant['bytes']);
                $written[] = $path;
            }

            return DB::transaction(function () use ($property, $image, $variants): PropertyImage {
                // Serialize concurrent uploads for the same property so cover and order stay consistent.
                Property::withTrashed()->whereKey($property->id)->lockForUpdate()->firstOrFail();

                $this->ensureBelowLimit($property);

                $image->fill([
                    'mime_type' => 'image/webp',
                    'size_bytes' => strlen($variants['large']['bytes']),
                    'width' => $variants['large']['width'],
                    'height' => $variants['large']['height'],
                    'sort_order' => (int) $property->images()->max('sort_order') + 1,
                    'is_cover' => ! $property->images()->where('is_cover', true)->exists(),
                ]);
                $image->property()->associate($property);
                $image->save();

                return $image;
            });
        } catch (Throwable $exception) {
            $disk->delete($written);

            throw $exception;
        }
    }

    private function ensureBelowLimit(Property $property): void
    {
        $limit = config('property_images.max_per_property');

        if ($property->images()->count() >= $limit) {
            throw new PropertyRuleException("Maksimal {$limit} foto per listing.");
        }
    }
}

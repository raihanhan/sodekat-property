<?php

namespace App\Actions\Properties;

use App\Enums\PublicationStatus;
use App\Exceptions\PropertyRuleException;
use App\Models\Property;
use App\Models\PropertyImage;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class DeletePropertyImage
{
    /**
     * Delete an image, promote the next image to cover when needed, and remove the
     * files only after the database change has been committed.
     */
    public function handle(PropertyImage $image): void
    {
        DB::transaction(function () use ($image): void {
            $property = Property::withTrashed()->whereKey($image->property_id)->lockForUpdate()->firstOrFail();

            $remaining = PropertyImage::query()
                ->where('property_id', $property->id)
                ->whereKeyNot($image->id)
                ->orderBy('sort_order')
                ->orderBy('id');

            if ($property->publication_status === PublicationStatus::Published && ! $remaining->exists()) {
                throw new PropertyRuleException('Listing yang dipublikasikan harus memiliki minimal satu foto. Arsipkan atau kembalikan ke draf terlebih dahulu.');
            }

            $wasCover = $image->is_cover;
            $diskName = $image->disk;
            $paths = $image->allPaths();

            $image->delete();

            if ($wasCover && ($next = $remaining->first()) !== null) {
                $next->is_cover = true;
                $next->save();
            }

            DB::afterCommit(fn () => Storage::disk($diskName)->delete($paths));
        });
    }
}

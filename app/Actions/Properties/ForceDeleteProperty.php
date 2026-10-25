<?php

namespace App\Actions\Properties;

use App\Models\Property;
use App\Models\PropertyImage;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class ForceDeleteProperty
{
    /**
     * Permanently delete a soft-deleted property. Image rows and amenity links go
     * by cascade; inquiries are kept with a NULL property_id. Image files are
     * removed only after the deletion has been committed.
     */
    public function handle(Property $property): void
    {
        DB::transaction(function () use ($property): void {
            $images = PropertyImage::query()->where('property_id', $property->id)->get();

            $property->forceDelete();

            DB::afterCommit(function () use ($images): void {
                foreach ($images->groupBy('disk') as $disk => $group) {
                    Storage::disk((string) $disk)->delete($group->flatMap(fn (PropertyImage $image) => $image->allPaths())->all());
                }
            });
        });
    }
}

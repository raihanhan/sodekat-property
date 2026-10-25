<?php

namespace App\Actions\Properties;

use App\Models\Property;
use App\Models\PropertyImage;
use Illuminate\Support\Facades\DB;

class SetCoverImage
{
    /**
     * Make the given image the only cover of its property.
     */
    public function handle(PropertyImage $image): void
    {
        DB::transaction(function () use ($image): void {
            Property::withTrashed()->whereKey($image->property_id)->lockForUpdate()->firstOrFail();

            // Clear the old cover first: a partial unique index allows only one per property.
            PropertyImage::query()
                ->where('property_id', $image->property_id)
                ->whereKeyNot($image->id)
                ->where('is_cover', true)
                ->update(['is_cover' => false]);

            $image->is_cover = true;
            $image->save();
        });
    }
}

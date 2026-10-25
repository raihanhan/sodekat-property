<?php

namespace App\Queries;

use App\Data\PropertyCardData;
use App\Enums\AvailabilityStatus;
use App\Models\Property;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class RelatedPropertiesQuery
{
    /**
     * Available public listings in the same location first, then of the same type.
     *
     * @return Collection<int, Property>
     */
    public function get(Property $property, int $limit = 3): Collection
    {
        return Property::query()
            ->publiclyVisible()
            ->whereKeyNot($property->id)
            ->where('availability_status', AvailabilityStatus::Available)
            ->where(fn (Builder $query) => $query
                ->where('location_id', $property->location_id)
                ->orWhere('property_type_id', $property->property_type_id))
            ->with(PropertyCardData::relations())
            ->orderByRaw('CASE WHEN location_id = ? THEN 0 ELSE 1 END', [$property->location_id])
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->limit($limit)
            ->get();
    }
}

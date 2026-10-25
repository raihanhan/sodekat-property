<?php

namespace App\Queries;

use App\Data\CatalogFilters;
use App\Data\PropertyCardData;
use App\Enums\AvailabilityStatus;
use App\Enums\CatalogSort;
use App\Models\Property;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

/**
 * Builds the public catalog query from validated filters. Only whitelisted
 * columns are ever filtered or sorted on, and only publicly visible listings
 * are included.
 */
class PropertyCatalogQuery
{
    public function __construct(private CatalogFilters $filters) {}

    /**
     * @return LengthAwarePaginator<int, Property>
     */
    public function paginate(int $perPage): LengthAwarePaginator
    {
        return $this->builder()->paginate($perPage)->withQueryString();
    }

    /**
     * Whether a price sort has to group listings by transaction type and rent period.
     */
    public function groupsPricesByTransaction(): bool
    {
        return $this->filters->sort->sortsByPrice() && ! $this->filters->hasComparablePriceScope();
    }

    /**
     * @return Builder<Property>
     */
    public function builder(): Builder
    {
        $filters = $this->filters;

        $query = Property::query()
            ->publiclyVisible()
            ->with(PropertyCardData::relations())
            ->unless($filters->includeUnavailable, fn (Builder $query) => $query->where('availability_status', AvailabilityStatus::Available))
            ->when($filters->location, fn (Builder $query, string $slug) => $query->whereHas('location', fn (Builder $location) => $location->where('slug', $slug)))
            ->when($filters->type, fn (Builder $query, string $slug) => $query->whereHas('propertyType', fn (Builder $type) => $type->where('slug', $slug)))
            ->when($filters->transaction, fn (Builder $query, $transaction) => $query->where('transaction_type', $transaction))
            ->when($filters->period, fn (Builder $query, $period) => $query->where('rent_period', $period))
            ->when($filters->bedrooms !== null, fn (Builder $query) => $query->where('bedrooms', '>=', $filters->bedrooms))
            ->when($filters->bathrooms !== null, fn (Builder $query) => $query->where('bathrooms', '>=', $filters->bathrooms))
            ->when($filters->minBuildingArea !== null, fn (Builder $query) => $query->where('building_area_m2', '>=', $filters->minBuildingArea))
            ->when($filters->maxBuildingArea !== null, fn (Builder $query) => $query->where('building_area_m2', '<=', $filters->maxBuildingArea))
            ->when($filters->minLandArea !== null, fn (Builder $query) => $query->where('land_area_m2', '>=', $filters->minLandArea))
            ->when($filters->maxLandArea !== null, fn (Builder $query) => $query->where('land_area_m2', '<=', $filters->maxLandArea))
            // Every selected amenity must be present (amenity pairs are unique per listing).
            ->when($filters->amenities !== [], fn (Builder $query) => $query->whereHas(
                'amenities',
                fn (Builder $amenities) => $amenities->whereIn('slug', $filters->amenities),
                '>=',
                count($filters->amenities),
            ));

        // Price bounds only apply where prices are comparable; the request enforces this too.
        if ($filters->hasComparablePriceScope()) {
            $query
                ->when($filters->minPrice !== null, fn (Builder $query) => $query->where('price', '>=', $filters->minPrice))
                ->when($filters->maxPrice !== null, fn (Builder $query) => $query->where('price', '<=', $filters->maxPrice));
        }

        return $this->applySort($query);
    }

    /**
     * @param  Builder<Property>  $query
     * @return Builder<Property>
     */
    private function applySort(Builder $query): Builder
    {
        $table = $query->getModel()->getTable();

        match ($this->filters->sort) {
            CatalogSort::Newest => $query->orderByDesc("{$table}.published_at"),
            // Sale listings first, then monthly, then yearly rentals; prices are only ordered within each group.
            CatalogSort::PriceAsc, CatalogSort::PriceDesc => $query
                ->orderByDesc("{$table}.transaction_type")
                ->orderBy("{$table}.rent_period")
                ->orderBy("{$table}.price", $this->filters->sort === CatalogSort::PriceAsc ? 'asc' : 'desc'),
            CatalogSort::BuildingAreaDesc => $query->orderByRaw('properties.building_area_m2 DESC NULLS LAST'),
            CatalogSort::LandAreaDesc => $query->orderByRaw('properties.land_area_m2 DESC NULLS LAST'),
        };

        return $query->orderByDesc("{$table}.id");
    }
}

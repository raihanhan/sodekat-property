<?php

namespace App\Data;

use App\Enums\CatalogSort;
use App\Enums\RentPeriod;
use App\Enums\TransactionType;

/**
 * Validated catalog filters. Every field is optional; invalid input never reaches this object.
 */
final readonly class CatalogFilters
{
    /**
     * @param  list<string>  $amenities
     */
    public function __construct(
        public ?string $location = null,
        public ?string $type = null,
        public ?TransactionType $transaction = null,
        public ?RentPeriod $period = null,
        public ?int $minPrice = null,
        public ?int $maxPrice = null,
        public ?int $bedrooms = null,
        public ?int $bathrooms = null,
        public ?float $minBuildingArea = null,
        public ?float $maxBuildingArea = null,
        public ?float $minLandArea = null,
        public ?float $maxLandArea = null,
        public array $amenities = [],
        public bool $includeUnavailable = false,
        public CatalogSort $sort = CatalogSort::Newest,
    ) {}

    /**
     * Prices are only comparable within one transaction type and, for rentals, one rent period.
     */
    public function hasComparablePriceScope(): bool
    {
        return $this->transaction === TransactionType::Sale
            || ($this->transaction === TransactionType::Rent && $this->period !== null);
    }

    /**
     * Current values in query-string form, for re-filling the filter form.
     *
     * @return array<string, mixed>
     */
    public function toQuery(): array
    {
        return [
            'location' => $this->location,
            'type' => $this->type,
            'transaction' => $this->transaction?->value,
            'period' => $this->period?->value,
            'min_price' => $this->minPrice,
            'max_price' => $this->maxPrice,
            'bedrooms' => $this->bedrooms,
            'bathrooms' => $this->bathrooms,
            'min_building_area' => $this->minBuildingArea,
            'max_building_area' => $this->maxBuildingArea,
            'min_land_area' => $this->minLandArea,
            'max_land_area' => $this->maxLandArea,
            'amenities' => $this->amenities,
            'include_unavailable' => $this->includeUnavailable,
            'sort' => $this->sort->value,
        ];
    }
}

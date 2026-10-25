<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum CatalogSort: string implements HasLabel
{
    case Newest = 'newest';
    case PriceAsc = 'price_asc';
    case PriceDesc = 'price_desc';
    case BuildingAreaDesc = 'building_area_desc';
    case LandAreaDesc = 'land_area_desc';

    public function getLabel(): string
    {
        return match ($this) {
            self::Newest => 'Terbaru',
            self::PriceAsc => 'Harga termurah',
            self::PriceDesc => 'Harga termahal',
            self::BuildingAreaDesc => 'Luas bangunan terbesar',
            self::LandAreaDesc => 'Luas tanah terbesar',
        };
    }

    public function sortsByPrice(): bool
    {
        return $this === self::PriceAsc || $this === self::PriceDesc;
    }
}

<?php

namespace App\Data;

use App\Models\Property;
use App\Support\Area;
use App\Support\Rupiah;

/**
 * Public-safe summary of a listing for cards on the landing page and catalog.
 * Only fields approved for public display are included; prices and areas are
 * pre-formatted on the server so SSR and hydration render identical text.
 */
final class PropertyCardData
{
    /**
     * @return array{
     *     slug: string,
     *     url: string,
     *     title: string,
     *     type: string,
     *     location: string,
     *     transaction: array{value: string, label: string},
     *     availability: array{value: string, label: string},
     *     priceLabel: string,
     *     bedrooms: int|null,
     *     bathrooms: int|null,
     *     buildingArea: string|null,
     *     landArea: string|null,
     *     isFeatured: bool,
     *     cover: array{thumb: string, large: string, alt: string}|null
     * }
     */
    public static function fromModel(Property $property): array
    {
        $cover = $property->coverImage;

        return [
            'slug' => $property->slug,
            'url' => $property->publicUrl(),
            'title' => $property->title,
            'type' => $property->propertyType->name,
            'location' => $property->location->label(),
            'transaction' => [
                'value' => $property->transaction_type->value,
                'label' => $property->transaction_type->getLabel(),
            ],
            'availability' => [
                'value' => $property->availability_status->value,
                'label' => $property->availability_status->getLabel(),
            ],
            'priceLabel' => Rupiah::formatPrice($property->price, $property->rent_period),
            'bedrooms' => $property->bedrooms,
            'bathrooms' => $property->bathrooms,
            'buildingArea' => Area::format($property->building_area_m2),
            'landArea' => Area::format($property->land_area_m2),
            'isFeatured' => $property->is_featured,
            'cover' => $cover === null ? null : [
                'thumb' => $cover->url('thumb'),
                'large' => $cover->url('large'),
                'alt' => $cover->alt_text ?? $property->title,
            ],
        ];
    }

    /**
     * Relations needed by fromModel(), to be eager loaded by callers.
     *
     * @return list<string>
     */
    public static function relations(): array
    {
        return ['propertyType', 'location', 'coverImage'];
    }
}

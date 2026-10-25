<?php

namespace App\Data;

use App\Enums\AvailabilityStatus;
use App\Enums\SiteSettingKey;
use App\Enums\TransactionType;
use App\Models\Amenity;
use App\Models\Property;
use App\Models\PropertyImage;
use App\Support\Area;
use App\Support\Rupiah;
use App\Support\SiteSettings;
use App\Support\WhatsApp;
use Carbon\CarbonInterface;

/**
 * Public-safe detail view of a listing. Audit fields, storage paths, and
 * internal statuses are never included; text is sent as plain text and
 * rendered escaped by React.
 */
final class PropertyDetailData
{
    /**
     * @return array<string, mixed>
     */
    public static function fromModel(Property $property, SiteSettings $settings): array
    {
        $url = $property->publicUrl();
        $publishedAt = $property->published_at?->locale('id');

        return [
            'slug' => $property->slug,
            'url' => $url,
            'title' => $property->title,
            'description' => $property->description,
            'type' => $property->propertyType->name,
            'location' => [
                'label' => $property->location->label(),
                'province' => $property->location->province,
            ],
            'address' => $property->address,
            'transaction' => ['value' => $property->transaction_type->value, 'label' => $property->transaction_type->getLabel()],
            'availability' => ['value' => $property->availability_status->value, 'label' => $property->availability_status->getLabel()],
            'priceLabel' => Rupiah::formatPrice($property->price, $property->rent_period),
            // Whole-rupiah price for the mortgage (KPR) simulation; only sale listings that are still available get one.
            'mortgagePrice' => $property->transaction_type === TransactionType::Sale
                && $property->availability_status === AvailabilityStatus::Available
                    ? $property->price
                    : null,
            'publishedLabel' => $publishedAt instanceof CarbonInterface ? $publishedAt->translatedFormat('j F Y') : null,
            'specs' => self::specs($property),
            'amenities' => $property->amenities
                ->where('is_active', true)
                ->sortBy([['sort_order', 'asc'], ['name', 'asc']])
                ->map(fn (Amenity $amenity): array => ['name' => $amenity->name, 'icon' => $amenity->icon?->value])
                ->values()
                ->all(),
            'images' => $property->images
                ->sortBy(fn (PropertyImage $image): array => [$image->is_cover ? 0 : 1, $image->sort_order, $image->id])
                ->map(fn (PropertyImage $image): array => [
                    'id' => $image->id,
                    'thumb' => $image->url('thumb'),
                    'large' => $image->url('large'),
                    'alt' => $image->alt_text ?? $property->title,
                    'width' => $image->width,
                    'height' => $image->height,
                ])
                ->values()
                ->all(),
            'mapUrl' => $property->latitude !== null && $property->longitude !== null
                ? "https://www.openstreetmap.org/?mlat={$property->latitude}&mlon={$property->longitude}#map=17/{$property->latitude}/{$property->longitude}"
                : null,
            'contact' => self::contact($property, $settings, $url),
        ];
    }

    /**
     * @return list<array{label: string, value: string}>
     */
    private static function specs(Property $property): array
    {
        $specs = [
            'Kamar tidur' => $property->bedrooms === null ? null : (string) $property->bedrooms,
            'Kamar mandi' => $property->bathrooms === null ? null : (string) $property->bathrooms,
            'Carport' => $property->carports === null ? null : (string) $property->carports,
            'Luas bangunan' => Area::format($property->building_area_m2),
            'Luas tanah' => Area::format($property->land_area_m2),
            'Tahun dibangun' => $property->construction_year === null ? null : (string) $property->construction_year,
            'Sertifikat' => $property->certificate_type?->getLabel(),
        ];

        $list = [];

        foreach ($specs as $label => $value) {
            if ($value !== null) {
                $list[] = ['label' => $label, 'value' => $value];
            }
        }

        return $list;
    }

    /**
     * The listing's active public contact, falling back to the site's default
     * WhatsApp number. Only details approved for public display are included.
     *
     * @return array{name: string|null, title: string|null, phone: string|null, email: string|null, whatsappUrl: string|null}
     */
    private static function contact(Property $property, SiteSettings $settings, string $url): array
    {
        $contact = $property->contact?->is_active ? $property->contact : null;
        $number = WhatsApp::isValidNumber($contact?->whatsapp_number)
            ? $contact?->whatsapp_number
            : $settings->get(SiteSettingKey::ContactWhatsapp);

        return [
            'name' => $contact?->name,
            'title' => $contact?->title,
            'phone' => $contact?->phone,
            'email' => $contact?->email,
            'whatsappUrl' => WhatsApp::isValidNumber($number)
                ? WhatsApp::chatUrl((string) $number, "Halo, saya tertarik dengan properti \"{$property->title}\" di Sodekat: {$url}")
                : null,
        ];
    }

    /**
     * @return list<string>
     */
    public static function relations(): array
    {
        return ['propertyType', 'location', 'contact', 'amenities', 'images'];
    }
}

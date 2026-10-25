<?php

namespace App\Http\Controllers\PublicSite;

use App\Data\PropertyCardData;
use App\Data\PropertyDetailData;
use App\Http\Controllers\Controller;
use App\Models\Property;
use App\Queries\RelatedPropertiesQuery;
use App\Support\Seo;
use App\Support\SiteSettings;
use Inertia\Inertia;
use Inertia\Response;

class PropertyShowController extends Controller
{
    /**
     * Only publicly visible listings are served; everything else is a 404 so
     * unpublished listings are not revealed.
     */
    public function __invoke(string $slug, SiteSettings $settings, RelatedPropertiesQuery $related, Seo $seo): Response
    {
        $property = Property::query()
            ->publiclyVisible()
            ->where('slug', $slug)
            ->with(PropertyDetailData::relations())
            ->firstOrFail();

        return Inertia::render('public/properties/show', [
            'seo' => $seo->page(
                $property->title,
                $property->description,
                $property->publicUrl(),
                image: $property->images->firstWhere('is_cover', true)?->url('large'),
            ),
            'property' => PropertyDetailData::fromModel($property, $settings),
            'related' => $related->get($property)->map(PropertyCardData::fromModel(...))->all(),
            'inquiryUrl' => route('properties.inquiries.store', ['slug' => $property->slug]),
        ]);
    }
}

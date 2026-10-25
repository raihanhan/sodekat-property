<?php

namespace App\Http\Controllers\PublicSite;

use App\Data\PropertyCardData;
use App\Enums\CatalogSort;
use App\Enums\RentPeriod;
use App\Enums\TransactionType;
use App\Http\Controllers\Controller;
use App\Http\Requests\PublicSite\PropertyCatalogRequest;
use App\Models\Amenity;
use App\Models\Location;
use App\Models\Property;
use App\Models\PropertyType;
use App\Queries\PropertyCatalogQuery;
use App\Support\Seo;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Inertia\Inertia;
use Inertia\Response;

class PropertyCatalogController extends Controller
{
    private const int PER_PAGE = 12;

    public function __invoke(PropertyCatalogRequest $request, Seo $seo): Response
    {
        $filters = $request->filters();
        $catalog = new PropertyCatalogQuery($filters);
        $results = $catalog->paginate(self::PER_PAGE);

        return Inertia::render('public/properties/index', [
            // Filtered and paginated variants point to the plain catalog and are not indexed.
            'seo' => $seo->page(
                'Properti dijual dan disewakan',
                'Telusuri properti yang dijual dan disewakan. Saring berdasarkan lokasi, tipe, harga, dan fasilitas.',
                route('properties.index'),
                indexable: $request->query() === [],
            ),
            'filters' => $filters->toQuery(),
            'filterErrors' => (object) $request->filterErrors(),
            'options' => $this->options(),
            'results' => [
                'items' => collect($results->items())->map(PropertyCardData::fromModel(...))->all(),
                'total' => $results->total(),
                'groupedPriceSort' => $catalog->groupsPricesByTransaction(),
            ],
            'pagination' => $this->pagination($results),
        ]);
    }

    /**
     * @return array<string, array<int, array{value: string, label: string}>>
     */
    private function options(): array
    {
        $option = fn (string $value, string $label): array => ['value' => $value, 'label' => $label];

        return [
            'transactions' => array_map(fn (TransactionType $case) => $option($case->value, $case->getLabel()), TransactionType::cases()),
            'periods' => array_map(fn (RentPeriod $case) => $option($case->value, $case->getLabel()), RentPeriod::cases()),
            'sorts' => array_map(fn (CatalogSort $case) => $option($case->value, $case->getLabel()), CatalogSort::cases()),
            'types' => PropertyType::query()->where('is_active', true)->orderBy('sort_order')->orderBy('name')->get(['slug', 'name'])
                ->map(fn (PropertyType $type) => $option($type->slug, $type->name))->values()->all(),
            'locations' => Location::query()->where('is_active', true)->orderBy('sort_order')->orderBy('name')->get(['slug', 'name', 'city'])
                ->map(fn (Location $location) => $option($location->slug, $location->label()))->values()->all(),
            'amenities' => Amenity::query()->where('is_active', true)->orderBy('sort_order')->orderBy('name')->get(['slug', 'name'])
                ->map(fn (Amenity $amenity) => $option($amenity->slug, $amenity->name))->values()->all(),
        ];
    }

    /**
     * Compact page list (first, last, and the current page's neighbours) with query-preserving URLs.
     *
     * @param  LengthAwarePaginator<int, Property>  $results
     * @return array{currentPage: int, lastPage: int, from: int|null, to: int|null, previousUrl: string|null, nextUrl: string|null, pages: list<array{page: int, url: string}|null>}
     */
    private function pagination(LengthAwarePaginator $results): array
    {
        $current = $results->currentPage();
        $last = $results->lastPage();
        $pages = [];
        $previous = 0;

        foreach (range(1, max(1, $last)) as $page) {
            if ($page !== 1 && $page !== $last && abs($page - $current) > 1) {
                continue;
            }

            if ($previous !== 0 && $page - $previous > 1) {
                $pages[] = null; // gap
            }

            $pages[] = ['page' => $page, 'url' => $results->url($page)];
            $previous = $page;
        }

        return [
            'currentPage' => $current,
            'lastPage' => $last,
            'from' => $results->firstItem(),
            'to' => $results->lastItem(),
            'previousUrl' => $results->previousPageUrl(),
            'nextUrl' => $current < $last ? $results->nextPageUrl() : null,
            'pages' => $pages,
        ];
    }
}

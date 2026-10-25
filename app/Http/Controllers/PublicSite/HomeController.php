<?php

namespace App\Http\Controllers\PublicSite;

use App\Data\PropertyCardData;
use App\Enums\AvailabilityStatus;
use App\Enums\SiteSettingKey;
use App\Enums\TransactionType;
use App\Http\Controllers\Controller;
use App\Models\Faq;
use App\Models\Location;
use App\Models\Property;
use App\Models\PropertyType;
use App\Support\Seo;
use App\Support\SiteSettings;
use Illuminate\Database\Eloquent\Collection;
use Inertia\Inertia;
use Inertia\Response;

class HomeController extends Controller
{
    private const int LISTING_LIMIT = 6;

    public function __invoke(SiteSettings $settings, Seo $seo): Response
    {
        $featured = $this->listings(featuredOnly: true);
        $showsFeatured = $featured->isNotEmpty();

        return Inertia::render('public/home', [
            'seo' => $seo->page('Cari properti dijual dan disewakan', null, route('home')),
            'hero' => [
                'title' => $settings->get(SiteSettingKey::HeroTitle, 'Cari rumah, apartemen, dan properti lainnya dengan mudah'),
                'subtitle' => $settings->get(SiteSettingKey::HeroSubtitle, 'Telusuri listing yang dijual maupun disewakan, lengkap dengan harga, luas, dan informasi kontak yang jelas.'),
            ],
            'searchOptions' => [
                'transactions' => collect(TransactionType::cases())
                    ->map(fn (TransactionType $type): array => ['value' => $type->value, 'label' => $type->getLabel()])
                    ->all(),
                'types' => PropertyType::query()->where('is_active', true)->orderBy('sort_order')->orderBy('name')
                    ->get(['slug', 'name'])
                    ->map(fn (PropertyType $type): array => ['value' => $type->slug, 'label' => $type->name])
                    ->all(),
                'locations' => Location::query()->where('is_active', true)->orderBy('sort_order')->orderBy('name')
                    ->get(['slug', 'name', 'city'])
                    ->map(fn (Location $location): array => ['value' => $location->slug, 'label' => $location->label()])
                    ->all(),
            ],
            'listings' => [
                'heading' => $showsFeatured ? 'Properti unggulan' : 'Properti terbaru',
                'items' => ($showsFeatured ? $featured : $this->listings(featuredOnly: false))
                    ->map(PropertyCardData::fromModel(...))
                    ->all(),
            ],
            'faqs' => Faq::query()->published()->limit(5)->get(['id', 'question', 'answer'])
                ->map(fn (Faq $faq): array => ['id' => $faq->id, 'question' => $faq->question, 'answer' => $faq->answer])
                ->all(),
        ]);
    }

    /**
     * @return Collection<int, Property>
     */
    private function listings(bool $featuredOnly)
    {
        return Property::query()
            ->publiclyVisible()
            ->where('availability_status', AvailabilityStatus::Available)
            ->when($featuredOnly, fn ($query) => $query->where('is_featured', true))
            ->with(PropertyCardData::relations())
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->limit(self::LISTING_LIMIT)
            ->get();
    }
}

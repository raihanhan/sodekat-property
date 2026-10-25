<?php

use App\Enums\RentPeriod;
use App\Enums\SiteSettingKey;
use App\Models\Faq;
use App\Models\Location;
use App\Models\Property;
use App\Models\PropertyImage;
use App\Models\PropertyType;
use App\Models\SiteSetting;
use Inertia\Testing\AssertableInertia as Assert;

test('the landing page renders the public home component', function () {
    $this->get('/')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('public/home'));
});

test('featured listings include only publicly visible, available, featured properties', function () {
    $visible = Property::factory()->published()->featured()->create();
    Property::factory()->featured()->create(); // draft
    Property::factory()->archived()->featured()->create();
    Property::factory()->published()->featured()->sold()->create();
    Property::factory()->published()->featured()->create()->delete();
    Property::factory()->published()->create(); // not featured

    $this->get('/')->assertInertia(fn (Assert $page) => $page
        ->where('listings.heading', 'Properti unggulan')
        ->has('listings.items', 1)
        ->where('listings.items.0.slug', $visible->slug)
    );
});

test('the latest available listings are shown when nothing is featured', function () {
    $older = Property::factory()->published()->create(['published_at' => now()->subDays(3)]);
    $newer = Property::factory()->published()->create(['published_at' => now()->subDay()]);
    Property::factory()->create(); // draft

    $this->get('/')->assertInertia(fn (Assert $page) => $page
        ->where('listings.heading', 'Properti terbaru')
        ->where('listings.items.0.slug', $newer->slug)
        ->where('listings.items.1.slug', $older->slug)
        ->has('listings.items', 2)
    );
});

test('listing cards expose only public, pre-formatted fields', function () {
    $property = Property::factory()->published()->featured()->create([
        'price' => 1_500_000_000,
        'building_area_m2' => 120.5,
        'land_area_m2' => 200,
        'address' => 'Jalan Rahasia No. 1',
    ]);
    $cover = PropertyImage::factory()->for($property)->cover()->create(['alt_text' => 'Tampak depan']);

    $this->get('/')->assertInertia(fn (Assert $page) => $page
        ->has('listings.items.0', fn (Assert $card) => $card
            ->where('slug', $property->slug)
            ->where('url', url("/properti/{$property->slug}"))
            ->where('title', $property->title)
            ->where('type', $property->propertyType->name)
            ->where('location', $property->location->label())
            ->where('transaction', ['value' => 'sale', 'label' => 'Dijual'])
            ->where('availability', ['value' => 'available', 'label' => 'Tersedia'])
            ->where('priceLabel', 'Rp 1.500.000.000')
            ->where('bedrooms', $property->bedrooms)
            ->where('bathrooms', $property->bathrooms)
            ->where('buildingArea', '120,5 m²')
            ->where('landArea', '200 m²')
            ->where('isFeatured', true)
            ->where('cover', [
                'thumb' => $cover->url('thumb'),
                'large' => $cover->url('large'),
                'alt' => 'Tampak depan',
            ])
        )
    );
});

test('rental prices show their period', function () {
    Property::factory()->published()->featured()->forRent(RentPeriod::Monthly)->create(['price' => 4_500_000]);

    $this->get('/')->assertInertia(fn (Assert $page) => $page
        ->where('listings.items.0.priceLabel', 'Rp 4.500.000 / bulan')
        ->where('listings.items.0.transaction.label', 'Disewakan')
    );
});

test('search options only offer active types and locations', function () {
    PropertyType::factory()->create(['name' => 'Rumah', 'slug' => 'rumah']);
    PropertyType::factory()->create(['name' => 'Gudang', 'slug' => 'gudang', 'is_active' => false]);
    Location::factory()->create(['name' => 'Kemang', 'city' => 'Jakarta Selatan', 'slug' => 'kemang-jakarta-selatan']);
    Location::factory()->create(['is_active' => false]);

    $this->get('/')->assertInertia(fn (Assert $page) => $page
        ->where('searchOptions.types', [['value' => 'rumah', 'label' => 'Rumah']])
        ->where('searchOptions.locations', [['value' => 'kemang-jakarta-selatan', 'label' => 'Kemang, Jakarta Selatan']])
        ->where('searchOptions.transactions', [
            ['value' => 'sale', 'label' => 'Dijual'],
            ['value' => 'rent', 'label' => 'Disewakan'],
        ])
    );
});

test('only published FAQs are shown', function () {
    Faq::factory()->create(['question' => 'Terbit?']);
    Faq::factory()->create(['question' => 'Tersembunyi?', 'is_published' => false]);

    $this->get('/')->assertInertia(fn (Assert $page) => $page
        ->has('faqs', 1)
        ->where('faqs.0.question', 'Terbit?')
    );
});

test('hero text and contact details come from site settings with safe defaults', function () {
    $this->get('/')->assertInertia(fn (Assert $page) => $page
        ->where('hero.title', 'Cari rumah, apartemen, dan properti lainnya dengan mudah')
        ->where('site.whatsapp', null)
        ->where('site.social', [])
    );

    SiteSetting::create(['key' => SiteSettingKey::HeroTitle, 'value' => 'Judul dari admin']);
    SiteSetting::create(['key' => SiteSettingKey::ContactWhatsapp, 'value' => '6281234567890']);
    SiteSetting::create(['key' => SiteSettingKey::InstagramUrl, 'value' => 'https://instagram.com/contoh']);
    SiteSetting::create(['key' => SiteSettingKey::FacebookUrl, 'value' => 'javascript:alert(1)']);

    $this->get('/')->assertInertia(fn (Assert $page) => $page
        ->where('hero.title', 'Judul dari admin')
        ->where('site.whatsapp', '6281234567890')
        ->where('site.social', ['instagram' => 'https://instagram.com/contoh'])
    );
});

test('an invalid WhatsApp setting is not exposed as a link', function () {
    SiteSetting::create(['key' => SiteSettingKey::ContactWhatsapp, 'value' => '0812-3456-7890']);

    $this->get('/')->assertInertia(fn (Assert $page) => $page->where('site.whatsapp', null));
});

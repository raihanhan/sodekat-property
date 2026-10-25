<?php

use App\Enums\RentPeriod;
use App\Models\Amenity;
use App\Models\Location;
use App\Models\Property;
use App\Models\PropertyType;
use Inertia\Testing\AssertableInertia as Assert;

/**
 * @param  array<string, mixed>  $query
 * @return list<string>
 */
function catalogSlugs(array $query = []): array
{
    $slugs = [];

    test()->get('/properti?'.http_build_query($query))
        ->assertOk()
        ->assertInertia(function (Assert $page) use (&$slugs) {
            $page->component('public/properties/index');
            $slugs = array_column($page->toArray()['props']['results']['items'], 'slug');
        });

    return $slugs;
}

test('the catalog lists only publicly visible, available listings by default', function () {
    $visible = Property::factory()->published()->create();
    $sold = Property::factory()->published()->sold()->create();
    Property::factory()->create();
    Property::factory()->archived()->create();
    Property::factory()->published()->create(['published_at' => now()->addDay()]);
    Property::factory()->published()->create()->delete();

    expect(catalogSlugs())->toBe([$visible->slug])
        ->and(catalogSlugs(['include_unavailable' => 1]))->toEqualCanonicalizing([$visible->slug, $sold->slug]);
});

test('listings can be filtered by location, type, and transaction', function () {
    $kemang = Location::factory()->create(['slug' => 'kemang']);
    $rumah = PropertyType::factory()->create(['slug' => 'rumah']);
    $match = Property::factory()->published()->forRent(RentPeriod::Yearly)->for($kemang)->for($rumah)->create();
    Property::factory()->published()->for($kemang)->for($rumah)->create(); // sale
    Property::factory()->published()->forRent(RentPeriod::Yearly)->for($rumah)->create(); // other location
    Property::factory()->published()->forRent(RentPeriod::Yearly)->for($kemang)->create(); // other type

    expect(catalogSlugs(['location' => 'kemang', 'type' => 'rumah', 'transaction' => 'rent']))->toBe([$match->slug]);
});

test('rentals can be filtered by period', function () {
    $monthly = Property::factory()->published()->forRent(RentPeriod::Monthly)->create();
    Property::factory()->published()->forRent(RentPeriod::Yearly)->create();

    expect(catalogSlugs(['transaction' => 'rent', 'period' => 'monthly']))->toBe([$monthly->slug]);
});

test('price bounds apply within one transaction type', function () {
    $inRange = Property::factory()->published()->create(['price' => 1_000_000_000]);
    Property::factory()->published()->create(['price' => 3_000_000_000]);
    Property::factory()->published()->forRent(RentPeriod::Yearly)->create(['price' => 900_000_000]);

    expect(catalogSlugs(['transaction' => 'sale', 'min_price' => 500_000_000, 'max_price' => 2_000_000_000]))->toBe([$inRange->slug]);
});

test('a price filter without a transaction type is rejected and ignored', function () {
    Property::factory()->published()->create(['price' => 5_000_000_000]);

    $this->get('/properti?max_price=1000')->assertOk()->assertInertia(fn (Assert $page) => $page
        ->where('filterErrors.min_price', 'Pilih jenis transaksi terlebih dahulu untuk menyaring harga.')
        ->where('filters.max_price', null)
        ->has('results.items', 1)
    );
});

test('a rental price filter requires a rent period', function () {
    Property::factory()->published()->forRent(RentPeriod::Monthly)->create(['price' => 5_000_000]);

    $this->get('/properti?transaction=rent&min_price=1000')->assertInertia(fn (Assert $page) => $page
        ->where('filterErrors.min_price', 'Pilih periode sewa terlebih dahulu: harga bulanan dan tahunan tidak dibandingkan.')
        ->has('results.items', 1)
    );
});

test('rooms and areas filter by minimum and range', function () {
    $match = Property::factory()->published()->create(['bedrooms' => 4, 'bathrooms' => 3, 'building_area_m2' => 150, 'land_area_m2' => 200]);
    Property::factory()->published()->create(['bedrooms' => 2, 'bathrooms' => 3, 'building_area_m2' => 150, 'land_area_m2' => 200]);
    Property::factory()->published()->create(['bedrooms' => 4, 'bathrooms' => 1, 'building_area_m2' => 150, 'land_area_m2' => 200]);
    Property::factory()->published()->create(['bedrooms' => 4, 'bathrooms' => 3, 'building_area_m2' => 400, 'land_area_m2' => 200]);
    Property::factory()->published()->create(['bedrooms' => 4, 'bathrooms' => 3, 'building_area_m2' => 150, 'land_area_m2' => 50]);

    expect(catalogSlugs([
        'bedrooms' => 3,
        'bathrooms' => 2,
        'min_building_area' => 100,
        'max_building_area' => 200,
        'min_land_area' => 100,
    ]))->toBe([$match->slug]);
});

test('every selected amenity must be present', function () {
    $pool = Amenity::factory()->create(['slug' => 'kolam-renang']);
    $garden = Amenity::factory()->create(['slug' => 'taman']);
    $both = Property::factory()->published()->create();
    $both->amenities()->attach([$pool->id, $garden->id]);
    Property::factory()->published()->create()->amenities()->attach($pool);

    expect(catalogSlugs(['amenities' => ['kolam-renang', 'taman']]))->toBe([$both->slug]);
});

test('invalid filters are reported and ignored without redirecting', function () {
    Property::factory()->published()->count(2)->create();

    $this->get('/properti?'.http_build_query([
        'location' => 'tidak-ada',
        'sort' => 'price; DROP TABLE properties',
        'bedrooms' => 'banyak',
        'unknown' => 'x',
        'min_land_area' => 500,
        'max_land_area' => 100,
    ]))->assertOk()->assertInertia(fn (Assert $page) => $page
        ->where('filterErrors.location', 'Lokasi tidak ditemukan.')
        ->where('filterErrors.sort', 'Urutan tidak valid.')
        ->where('filterErrors.bedrooms', 'Masukkan angka bulat.')
        ->where('filterErrors.max_land_area', 'Nilai maksimal harus lebih besar atau sama dengan nilai minimal.')
        ->where('filters.sort', 'newest')
        ->where('filters.min_land_area', null)
        ->has('results.items', 2)
    );

    expect(Property::count())->toBe(2);
});

test('the newest listings come first by default', function () {
    $old = Property::factory()->published()->create(['published_at' => now()->subWeek()]);
    $new = Property::factory()->published()->create(['published_at' => now()->subDay()]);

    expect(catalogSlugs())->toBe([$new->slug, $old->slug]);
});

test('price sorting within one transaction type is a plain price order', function () {
    $mid = Property::factory()->published()->create(['price' => 2_000_000_000]);
    $low = Property::factory()->published()->create(['price' => 1_000_000_000]);
    $high = Property::factory()->published()->create(['price' => 3_000_000_000]);

    expect(catalogSlugs(['transaction' => 'sale', 'sort' => 'price_asc']))->toBe([$low->slug, $mid->slug, $high->slug])
        ->and(catalogSlugs(['transaction' => 'sale', 'sort' => 'price_desc']))->toBe([$high->slug, $mid->slug, $low->slug]);
});

test('mixed price sorting groups sale, monthly, and yearly listings instead of comparing them', function () {
    $yearly = Property::factory()->published()->forRent(RentPeriod::Yearly)->create(['price' => 50_000_000]);
    $monthly = Property::factory()->published()->forRent(RentPeriod::Monthly)->create(['price' => 5_000_000]);
    $sale = Property::factory()->published()->create(['price' => 900_000_000]);

    expect(catalogSlugs(['sort' => 'price_asc']))->toBe([$sale->slug, $monthly->slug, $yearly->slug]);

    $this->get('/properti?sort=price_asc')->assertInertia(fn (Assert $page) => $page->where('results.groupedPriceSort', true));
    $this->get('/properti?sort=price_asc&transaction=sale')->assertInertia(fn (Assert $page) => $page->where('results.groupedPriceSort', false));
});

test('area sorting uses the chosen area and puts listings without it last', function () {
    $small = Property::factory()->published()->create(['building_area_m2' => 50, 'land_area_m2' => 500]);
    $large = Property::factory()->published()->create(['building_area_m2' => 300, 'land_area_m2' => 100]);
    $land = Property::factory()->published()->create(['building_area_m2' => null, 'land_area_m2' => 1000]);

    expect(catalogSlugs(['sort' => 'building_area_desc']))->toBe([$large->slug, $small->slug, $land->slug])
        ->and(catalogSlugs(['sort' => 'land_area_desc']))->toBe([$land->slug, $small->slug, $large->slug]);
});

test('results are paginated twelve per page with filters kept in page links', function () {
    Property::factory()->published()->count(14)->create();

    $this->get('/properti?bedrooms=1')->assertInertia(fn (Assert $page) => $page
        ->has('results.items', 12)
        ->where('results.total', 14)
        ->where('pagination.currentPage', 1)
        ->where('pagination.lastPage', 2)
        ->where('pagination.previousUrl', null)
        ->where('pagination.nextUrl', fn (string $url) => str_contains($url, 'bedrooms=1') && str_contains($url, 'page=2'))
    );

    $this->get('/properti?bedrooms=1&page=2')->assertInertia(fn (Assert $page) => $page
        ->has('results.items', 2)
        ->where('pagination.from', 13)
        ->where('pagination.nextUrl', null)
    );
});

test('an empty result is rendered, not an error', function () {
    $this->get('/properti?transaction=rent')->assertOk()->assertInertia(fn (Assert $page) => $page
        ->where('results.total', 0)
        ->has('results.items', 0)
        ->where('pagination.from', null)
    );
});

test('filter options only offer active types, locations, and amenities', function () {
    PropertyType::factory()->create(['slug' => 'aktif']);
    PropertyType::factory()->create(['slug' => 'nonaktif', 'is_active' => false]);
    Amenity::factory()->create(['slug' => 'ada']);
    Amenity::factory()->create(['slug' => 'tidak', 'is_active' => false]);

    $this->get('/properti')->assertInertia(fn (Assert $page) => $page
        ->where('options.types', fn ($types) => collect($types)->pluck('value')->all() === ['aktif'])
        ->where('options.amenities', fn ($amenities) => collect($amenities)->pluck('value')->all() === ['ada'])
        ->where('options.sorts.0', ['value' => 'newest', 'label' => 'Terbaru'])
    );
});

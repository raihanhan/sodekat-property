<?php

use App\Enums\AmenityIcon;
use App\Enums\CertificateType;
use App\Enums\SiteSettingKey;
use App\Models\Amenity;
use App\Models\Location;
use App\Models\Property;
use App\Models\PropertyContact;
use App\Models\PropertyImage;
use App\Models\PropertyType;
use App\Models\SiteSetting;
use Inertia\Testing\AssertableInertia as Assert;

test('a publicly visible listing has a detail page', function () {
    $property = Property::factory()->published()->create(['title' => 'Rumah Contoh']);

    $this->get("/properti/{$property->slug}")
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('public/properties/show')
            ->where('property.title', 'Rumah Contoh')
            ->where('property.url', route('properties.show', $property->slug))
        );
});

test('unpublished, deleted, scheduled, and unknown listings are not found', function (Closure $makeSlug) {
    $this->get('/properti/'.$makeSlug())->assertNotFound();
})->with([
    'draft' => [fn () => Property::factory()->create()->slug],
    'archived' => [fn () => Property::factory()->archived()->create()->slug],
    'scheduled' => [fn () => Property::factory()->published()->create(['published_at' => now()->addDay()])->slug],
    'soft deleted' => [fn () => tap(Property::factory()->published()->create())->delete()->slug],
    'unknown' => [fn () => 'tidak-ada'],
]);

test('sold listings stay reachable and are labelled', function () {
    $property = Property::factory()->published()->sold()->create();

    $this->get("/properti/{$property->slug}")->assertOk()->assertInertia(fn (Assert $page) => $page
        ->where('property.availability', ['value' => 'sold', 'label' => 'Terjual'])
    );
});

test('the detail exposes only public, formatted fields', function () {
    $property = Property::factory()->published()->create([
        'description' => "Paragraf satu.\n\nParagraf <b>dua</b>.",
        'price' => 2_500_000_000,
        'bedrooms' => 3,
        'bathrooms' => 2,
        'carports' => 0,
        'building_area_m2' => 150,
        'land_area_m2' => null,
        'construction_year' => 2015,
        'certificate_type' => CertificateType::Shm,
        'address' => 'Jalan Contoh No. 1',
        'latitude' => -6.2,
        'longitude' => 106.8,
    ]);

    $this->get("/properti/{$property->slug}")->assertInertia(fn (Assert $page) => $page
        ->has('property', fn (Assert $detail) => $detail
            ->where('description', "Paragraf satu.\n\nParagraf <b>dua</b>.")
            ->where('priceLabel', 'Rp 2.500.000.000')
            ->where('mortgagePrice', 2_500_000_000)
            ->where('address', 'Jalan Contoh No. 1')
            ->where('specs', [
                ['label' => 'Kamar tidur', 'value' => '3'],
                ['label' => 'Kamar mandi', 'value' => '2'],
                ['label' => 'Carport', 'value' => '0'],
                ['label' => 'Luas bangunan', 'value' => '150 m²'],
                ['label' => 'Tahun dibangun', 'value' => '2015'],
                ['label' => 'Sertifikat', 'value' => 'SHM (Sertifikat Hak Milik)'],
            ])
            ->where('mapUrl', 'https://www.openstreetmap.org/?mlat=-6.200000&mlon=106.800000#map=17/-6.200000/106.800000')
            ->hasAll(['slug', 'url', 'title', 'type', 'location', 'transaction', 'availability', 'publishedLabel', 'amenities', 'images', 'contact'])
            ->missing('created_by_id')
            ->missing('publication_status')
            ->missing('id')
        )
    );
});

test('images are listed cover first and only as access-controlled URLs', function () {
    $property = Property::factory()->published()->create();
    $second = PropertyImage::factory()->for($property)->create(['sort_order' => 1]);
    $cover = PropertyImage::factory()->for($property)->cover()->create(['sort_order' => 2, 'alt_text' => 'Tampak depan']);

    $this->get("/properti/{$property->slug}")->assertInertia(fn (Assert $page) => $page
        ->where('property.images.0.id', $cover->id)
        ->where('property.images.0.large', $cover->url('large'))
        ->where('property.images.0.alt', 'Tampak depan')
        ->where('property.images.1.id', $second->id)
        ->where('property.images.1.alt', $property->title)
        ->missing('property.images.0.path')
        ->missing('property.images.0.disk')
    );
});

test('only active amenities are listed, with whitelisted icons', function () {
    $property = Property::factory()->published()->create();
    $property->amenities()->attach([
        Amenity::factory()->create(['name' => 'Kolam Renang', 'icon' => AmenityIcon::Waves])->id,
        Amenity::factory()->create(['name' => 'Lama', 'is_active' => false])->id,
    ]);

    $this->get("/properti/{$property->slug}")->assertInertia(fn (Assert $page) => $page
        ->where('property.amenities', [['name' => 'Kolam Renang', 'icon' => 'waves']])
    );
});

test('the WhatsApp link uses the listing contact with an encoded message', function () {
    $contact = PropertyContact::factory()->create(['name' => 'Budi', 'whatsapp_number' => '6281234567890', 'phone' => null]);
    $property = Property::factory()->published()->create(['title' => 'Rumah "Asri" & Luas', 'property_contact_id' => $contact->id]);
    $url = route('properties.show', $property->slug);

    $this->get("/properti/{$property->slug}")->assertInertia(fn (Assert $page) => $page
        ->where('property.contact.name', 'Budi')
        ->where('property.contact.whatsappUrl', 'https://wa.me/6281234567890?text='.rawurlencode("Halo, saya tertarik dengan properti \"Rumah \"Asri\" & Luas\" di Sodekat: {$url}"))
    );
});

test('listings without an active contact fall back to the default WhatsApp number', function () {
    SiteSetting::create(['key' => SiteSettingKey::ContactWhatsapp, 'value' => '6280000000099']);
    $inactive = PropertyContact::factory()->create(['is_active' => false]);
    $property = Property::factory()->published()->create(['property_contact_id' => $inactive->id]);

    $this->get("/properti/{$property->slug}")->assertInertia(fn (Assert $page) => $page
        ->where('property.contact.name', null)
        ->where('property.contact.email', null)
        ->where('property.contact.whatsappUrl', fn (string $url) => str_starts_with($url, 'https://wa.me/6280000000099?text='))
    );
});

test('no WhatsApp link is offered when no valid number exists', function () {
    $property = Property::factory()->published()->create();

    $this->get("/properti/{$property->slug}")->assertInertia(fn (Assert $page) => $page
        ->where('property.contact.whatsappUrl', null)
    );
});

test('viewing a listing or its WhatsApp link stores no inquiry', function () {
    $property = Property::factory()->published()->create();

    $this->get("/properti/{$property->slug}")->assertOk();

    $this->assertDatabaseCount('inquiries', 0);
});

test('related listings prefer the same location, then the same type', function () {
    $location = Location::factory()->create();
    $type = PropertyType::factory()->create();
    $property = Property::factory()->published()->for($location)->for($type)->create();

    $sameLocation = Property::factory()->published()->for($location)->create(['published_at' => now()->subDays(5)]);
    $sameType = Property::factory()->published()->for($type)->create(['published_at' => now()->subDay()]);
    Property::factory()->published()->create(); // unrelated
    Property::factory()->for($location)->create(); // draft
    Property::factory()->published()->sold()->for($location)->create(); // unavailable

    $this->get("/properti/{$property->slug}")->assertInertia(fn (Assert $page) => $page
        ->has('related', 2)
        ->where('related.0.slug', $sameLocation->slug)
        ->where('related.1.slug', $sameType->slug)
    );
});

test('at most three related listings are shown', function () {
    $location = Location::factory()->create();
    $property = Property::factory()->published()->for($location)->create();
    Property::factory()->published()->for($location)->count(5)->create();

    $this->get("/properti/{$property->slug}")->assertInertia(fn (Assert $page) => $page->has('related', 3));
});

test('catalog and landing cards link to the detail route', function () {
    $property = Property::factory()->published()->featured()->create();

    expect($property->publicUrl())->toBe(url("/properti/{$property->slug}"));
    $this->get($property->publicUrl())->assertOk();
});

test('available sale listings expose the price for the mortgage simulation', function () {
    $property = Property::factory()->published()->create(['price' => 1_250_000_000]);

    $this->get("/properti/{$property->slug}")->assertInertia(fn (Assert $page) => $page
        ->where('property.mortgagePrice', 1_250_000_000)
    );
});

test('rental and unavailable listings have no mortgage simulation', function (Closure $makeProperty) {
    $property = $makeProperty();

    $this->get("/properti/{$property->slug}")->assertInertia(fn (Assert $page) => $page
        ->where('property.mortgagePrice', null)
    );
})->with([
    'for rent' => [fn () => Property::factory()->published()->forRent()->create()],
    'sold' => [fn () => Property::factory()->published()->sold()->create()],
    'rented' => [fn () => Property::factory()->published()->rented()->create()],
]);

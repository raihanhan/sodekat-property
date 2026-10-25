<?php

use App\Models\Amenity;
use App\Models\Inquiry;
use App\Models\Property;
use App\Models\PropertyContact;
use App\Models\PropertyImage;
use App\Models\PropertyType;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

test('a property can have at most one cover image', function () {
    $property = Property::factory()->create();

    PropertyImage::factory()->for($property)->cover()->create();
    PropertyImage::factory()->for($property)->create();

    expect($property->images()->count())->toBe(2);

    PropertyImage::factory()->for($property)->cover()->create();
})->throws(QueryException::class);

test('only raster image types are accepted', function () {
    PropertyImage::factory()->create(['mime_type' => 'image/svg+xml']);
})->throws(QueryException::class);

test('an image path is unique per disk', function () {
    PropertyImage::factory()->create(['disk' => 'local', 'path' => 'property-images/a.jpg']);
    PropertyImage::factory()->create(['disk' => 'local', 'path' => 'property-images/a.jpg']);
})->throws(QueryException::class);

test('the same amenity cannot be attached twice', function () {
    $property = Property::factory()->create();
    $amenity = Amenity::factory()->create();

    $property->amenities()->attach($amenity);
    $property->amenities()->attach($amenity);
})->throws(QueryException::class);

test('property types in use cannot be deleted', function () {
    $type = PropertyType::factory()->create();
    Property::factory()->for($type)->create();

    $type->delete();
})->throws(QueryException::class);

test('amenities in use cannot be deleted', function () {
    $amenity = Amenity::factory()->create();
    Property::factory()->create()->amenities()->attach($amenity);

    $amenity->delete();
})->throws(QueryException::class);

test('deleting a contact detaches it from its listings', function () {
    $contact = PropertyContact::factory()->create();
    $property = Property::factory()->create(['property_contact_id' => $contact->id]);

    $contact->delete();

    expect($property->fresh()->property_contact_id)->toBeNull();
});

test('a contact must be reachable and use the 62 WhatsApp format', function (array $attributes) {
    PropertyContact::factory()->create($attributes);
})->throws(QueryException::class)->with([
    'local 08 format' => [['whatsapp_number' => '081234567890']],
    'no contact channel' => [['phone' => null, 'whatsapp_number' => null, 'email' => null]],
]);

test('soft deleting a property keeps its images, amenities, and inquiries', function () {
    $property = Property::factory()->published()->create();
    PropertyImage::factory()->for($property)->cover()->create();
    $property->amenities()->attach(Amenity::factory()->create());
    Inquiry::factory()->forProperty($property)->create();

    $property->delete();

    expect(PropertyImage::count())->toBe(1)
        ->and(DB::table('property_amenity')->count())->toBe(1)
        ->and(Inquiry::sole()->property_id)->toBe($property->id);
});

test('force deleting a property removes images and amenity links but preserves inquiries', function () {
    $property = Property::factory()->published()->create(['title' => 'Rumah Contoh']);
    PropertyImage::factory()->for($property)->cover()->create();
    $property->amenities()->attach(Amenity::factory()->create());
    Inquiry::factory()->forProperty($property)->create();

    $property->forceDelete();

    $inquiry = Inquiry::sole();

    expect(PropertyImage::count())->toBe(0)
        ->and(DB::table('property_amenity')->count())->toBe(0)
        ->and(Amenity::count())->toBe(1)
        ->and($inquiry->property_id)->toBeNull()
        ->and($inquiry->property_title_snapshot)->toBe('Rumah Contoh');
});

test('the database rejects an invalid inquiry', function (array $attributes) {
    Inquiry::factory()->create($attributes);
})->throws(QueryException::class)->with([
    'no phone or email' => [['phone' => null, 'email' => null]],
    'property inquiry without title snapshot' => [['source' => 'property', 'property_title_snapshot' => null]],
    'closed without closed_at' => [['status' => 'closed', 'closed_at' => null]],
    'closed_at on an open inquiry' => [['status' => 'new', 'closed_at' => now()]],
]);

test('contact page inquiries cannot reference a property', function () {
    $property = Property::factory()->create();

    Inquiry::factory()->create(['property_id' => $property->id]);
})->throws(QueryException::class);

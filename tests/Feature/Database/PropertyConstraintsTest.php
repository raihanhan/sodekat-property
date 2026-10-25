<?php

use App\Models\Property;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

/**
 * Inserts through the query builder so the PostgreSQL constraints themselves
 * are exercised, independently of model casts and application validation.
 *
 * @param  array<string, mixed>  $overrides
 */
function insertPropertyRow(array $overrides = []): void
{
    DB::table('properties')->insert([
        ...Property::factory()->raw(),
        'created_at' => now(),
        'updated_at' => now(),
        ...$overrides,
    ]);
}

test('a valid property row is accepted', function () {
    insertPropertyRow();
    insertPropertyRow(['transaction_type' => 'rent', 'rent_period' => 'monthly', 'availability_status' => 'rented']);
    insertPropertyRow(['publication_status' => 'published', 'published_at' => now()]);
    insertPropertyRow(['latitude' => -6.2, 'longitude' => 106.816666]);

    expect(Property::count())->toBe(4);
});

test('the database rejects an invalid property row', function (array $overrides) {
    insertPropertyRow($overrides);
})->throws(QueryException::class)->with([
    'unknown transaction type' => [['transaction_type' => 'lease']],
    'unknown publication status' => [['publication_status' => 'hidden']],
    'unknown availability status' => [['availability_status' => 'reserved']],
    'sold rental' => [['transaction_type' => 'rent', 'rent_period' => 'yearly', 'availability_status' => 'sold']],
    'rented sale' => [['availability_status' => 'rented']],
    'zero price' => [['price' => 0]],
    'negative price' => [['price' => -1]],
    'sale with rent period' => [['rent_period' => 'monthly']],
    'rent without period' => [['transaction_type' => 'rent', 'rent_period' => null]],
    'unknown rent period' => [['transaction_type' => 'rent', 'rent_period' => 'weekly']],
    'negative bedrooms' => [['bedrooms' => -1]],
    'zero building area' => [['building_area_m2' => 0]],
    'negative land area' => [['land_area_m2' => -10]],
    'implausible construction year' => [['construction_year' => 1500]],
    'unknown certificate type' => [['certificate_type' => 'sertifikat_palsu']],
    'latitude without longitude' => [['latitude' => -6.2]],
    'latitude out of range' => [['latitude' => 91, 'longitude' => 106]],
    'longitude out of range' => [['latitude' => -6, 'longitude' => 181]],
    'published without published_at' => [['publication_status' => 'published', 'published_at' => null]],
    'archived without archived_at' => [['publication_status' => 'archived', 'archived_at' => null]],
]);

test('slugs are unique, including soft-deleted listings', function () {
    $trashed = Property::factory()->create(['slug' => 'rumah-contoh']);
    $trashed->delete();

    Property::factory()->create(['slug' => 'rumah-contoh']);
})->throws(QueryException::class);

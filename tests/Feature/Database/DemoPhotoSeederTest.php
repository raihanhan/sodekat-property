<?php

use App\Models\Property;
use App\Models\PropertyImage;
use Database\Seeders\DemoContentSeeder;
use Database\Seeders\DemoPhotoSeeder;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake(config('property_images.disk'));
});

test('demo listings receive fictional placeholder photos with a cover', function () {
    $this->seed(DemoContentSeeder::class);
    $this->seed(DemoPhotoSeeder::class);

    $properties = Property::withTrashed()->withCount('images')->get();

    expect($properties->every(fn (Property $property) => $property->images_count === 2))->toBeTrue()
        ->and(PropertyImage::where('is_cover', true)->count())->toBe($properties->count())
        ->and(PropertyImage::pluck('alt_text')->unique()->all())->toBe(['Foto ilustrasi fiktif untuk listing contoh']);
});

test('the photo seeder skips listings that already have photos and non-demo listings', function () {
    $this->seed(DemoContentSeeder::class);
    $this->seed(DemoPhotoSeeder::class);
    $count = PropertyImage::count();
    $realListing = Property::factory()->create(['title' => 'Listing sungguhan']);

    $this->seed(DemoPhotoSeeder::class);

    expect(PropertyImage::count())->toBe($count)
        ->and($realListing->images()->count())->toBe(0);
});

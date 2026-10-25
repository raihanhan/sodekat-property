<?php

use App\Actions\Properties\ArchiveProperty;
use App\Models\Property;
use App\Models\PropertyImage;
use App\Models\User;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake(config('property_images.disk'));
});

function imageWithFiles(Property $property, array $attributes = []): PropertyImage
{
    $image = PropertyImage::factory()->for($property)->cover()->create($attributes);

    foreach ($image->allPaths() as $path) {
        Storage::disk(config('property_images.disk'))->put($path, 'webp-bytes');
    }

    return $image;
}

test('images of publicly visible listings are served to everyone with bounded caching', function () {
    $image = imageWithFiles(Property::factory()->published()->create());

    $response = $this->get($image->url());

    $response->assertOk()
        ->assertHeader('Content-Type', 'image/webp')
        ->assertHeader('X-Content-Type-Options', 'nosniff');
    expect($response->headers->get('Cache-Control'))->toContain('private')->toContain('max-age=3600');

    $this->get($image->url('thumb'))->assertOk();
});

test('images of unpublished listings are hidden from guests and non-admin users', function (Closure $makeProperty) {
    $image = imageWithFiles($makeProperty());

    $this->get($image->url())->assertNotFound();

    $this->actingAs(User::factory()->create())
        ->get($image->url())
        ->assertNotFound();
})->with([
    'draft' => [fn () => Property::factory()->create()],
    'archived' => [fn () => Property::factory()->archived()->create()],
    'scheduled for the future' => [fn () => Property::factory()->published()->create(['published_at' => now()->addDay()])],
    'soft deleted' => [fn () => tap(Property::factory()->published()->create())->delete()],
]);

test('administrators can preview draft images, which are never cached', function () {
    $image = imageWithFiles(Property::factory()->create());

    $response = $this->actingAs(User::factory()->admin()->create())->get($image->url());

    $response->assertOk();
    expect($response->headers->get('Cache-Control'))->toContain('no-store');
});

test('access is revoked as soon as a listing stops being public', function () {
    $property = Property::factory()->published()->create();
    $image = imageWithFiles($property);

    $this->get($image->url())->assertOk();

    app(ArchiveProperty::class)->handle($property);

    $this->get($image->url())->assertNotFound();
});

test('unknown variants, missing files, and foreign disks are not served', function () {
    $admin = User::factory()->admin()->create();
    $property = Property::factory()->published()->create();
    $image = imageWithFiles($property);
    $missing = PropertyImage::factory()->for($property)->create();
    $foreignDisk = PropertyImage::factory()->for($property)->create(['disk' => 'local']);

    $this->get("/media/property-images/{$image->id}/original")->assertNotFound();
    $this->get("/media/property-images/{$image->id}/..%2F..%2F.env")->assertNotFound();
    $this->actingAs($admin)->get($missing->url())->assertNotFound();
    $this->actingAs($admin)->get($foreignDisk->url())->assertNotFound();
});

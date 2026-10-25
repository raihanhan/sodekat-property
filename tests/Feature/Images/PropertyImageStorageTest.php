<?php

use App\Actions\Properties\DeletePropertyImage;
use App\Actions\Properties\ForceDeleteProperty;
use App\Actions\Properties\PublishProperty;
use App\Actions\Properties\SetCoverImage;
use App\Actions\Properties\StorePropertyImage;
use App\Enums\PublicationStatus;
use App\Exceptions\PropertyRuleException;
use App\Models\Inquiry;
use App\Models\Property;
use App\Models\PropertyImage;
use Illuminate\Support\Facades\Storage;
use Tests\Support\TestImages;

beforeEach(function () {
    Storage::fake(config('property_images.disk'));
    $this->disk = Storage::disk(config('property_images.disk'));
});

function storeTestImage(Property $property): PropertyImage
{
    return app(StorePropertyImage::class)->handle($property, TestImages::jpeg());
}

test('stored images keep only sanitized variants on the private disk', function () {
    $property = Property::factory()->create();

    $image = storeTestImage($property);

    expect($image->disk)->toBe('property_images')
        ->and($image->path)->toStartWith("{$property->id}/")
        ->and($image->path)->toEndWith('.webp')
        ->and($image->mime_type)->toBe('image/webp')
        ->and([$image->width, $image->height])->toBe([1200, 800])
        ->and($image->size_bytes)->toBe(strlen($this->disk->get($image->path)));

    $this->disk->assertExists($image->allPaths());
    expect($this->disk->allFiles())->toHaveCount(2);
});

test('the first image becomes the cover and later images are appended', function () {
    $property = Property::factory()->create();

    $first = storeTestImage($property);
    $second = storeTestImage($property);

    expect($first->is_cover)->toBeTrue()
        ->and($second->is_cover)->toBeFalse()
        ->and($second->sort_order)->toBeGreaterThan($first->sort_order);
});

test('the per-listing photo limit is enforced', function () {
    config(['property_images.max_per_property' => 1]);
    $property = Property::factory()->create();
    storeTestImage($property);

    expect(fn () => storeTestImage($property))->toThrow(PropertyRuleException::class, 'Maksimal 1 foto');
    expect($this->disk->allFiles())->toHaveCount(2);
});

test('images cannot be added to a deleted listing', function () {
    $property = Property::factory()->create();
    $property->delete();

    storeTestImage($property);
})->throws(PropertyRuleException::class);

test('written files are removed when saving the record fails', function () {
    PropertyImage::creating(fn () => throw new RuntimeException('database failure'));

    expect(fn () => storeTestImage(Property::factory()->create()))->toThrow(RuntimeException::class, 'database failure');
    expect($this->disk->allFiles())->toBe([]);
});

test('choosing a new cover replaces the old one', function () {
    $property = Property::factory()->create();
    $first = storeTestImage($property);
    $second = storeTestImage($property);

    app(SetCoverImage::class)->handle($second);

    expect($first->fresh()->is_cover)->toBeFalse()
        ->and($second->fresh()->is_cover)->toBeTrue();
});

test('deleting the cover promotes the next image and removes the files', function () {
    $property = Property::factory()->create();
    $cover = storeTestImage($property);
    $next = storeTestImage($property);

    app(DeletePropertyImage::class)->handle($cover);

    expect($next->fresh()->is_cover)->toBeTrue();
    $this->disk->assertMissing($cover->allPaths());
    $this->disk->assertExists($next->allPaths());
});

test('the last image of a published listing cannot be deleted', function () {
    $property = Property::factory()->create();
    $image = storeTestImage($property);
    app(PublishProperty::class)->handle($property);

    expect(fn () => app(DeletePropertyImage::class)->handle($image))->toThrow(PropertyRuleException::class);
    expect($image->fresh())->not->toBeNull();
    $this->disk->assertExists($image->allPaths());
});

test('the last image of a draft can be deleted', function () {
    $image = storeTestImage(Property::factory()->create());

    app(DeletePropertyImage::class)->handle($image);

    expect(PropertyImage::count())->toBe(0)
        ->and($this->disk->allFiles())->toBe([]);
});

test('publishing requires a cover image', function () {
    $property = Property::factory()->create();

    expect(fn () => app(PublishProperty::class)->handle($property))->toThrow(PropertyRuleException::class);
    expect($property->fresh()->publication_status)->toBe(PublicationStatus::Draft);

    storeTestImage($property);
    app(PublishProperty::class)->handle($property);

    expect($property->fresh()->publication_status)->toBe(PublicationStatus::Published);
});

test('force deleting a listing removes its image files and keeps inquiries', function () {
    $property = Property::factory()->create();
    $image = storeTestImage($property);
    Inquiry::factory()->forProperty($property)->create();
    $property->delete();

    app(ForceDeleteProperty::class)->handle($property);

    expect(Property::withTrashed()->count())->toBe(0)
        ->and(PropertyImage::count())->toBe(0)
        ->and(Inquiry::sole()->property_id)->toBeNull();
    $this->disk->assertMissing($image->allPaths());
});

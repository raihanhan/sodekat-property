<?php

use App\Actions\Properties\PublishProperty;
use App\Filament\Resources\Properties\Pages\EditProperty;
use App\Filament\Resources\Properties\RelationManagers\ImagesRelationManager;
use App\Models\Property;
use App\Models\PropertyImage;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

beforeEach(function () {
    Storage::fake(config('property_images.disk'));
    $this->actingAs(User::factory()->admin()->create());
});

function imagesManager(Property $property): mixed
{
    return Livewire::test(ImagesRelationManager::class, [
        'ownerRecord' => $property,
        'pageClass' => EditProperty::class,
    ]);
}

test('admins can upload photos, which are sanitized and stored privately', function () {
    $property = Property::factory()->create();

    imagesManager($property)
        ->callAction(TestAction::make('upload')->table(), data: [
            'photos' => [
                UploadedFile::fake()->image('ruang-tamu.jpg', 1600, 1000),
                UploadedFile::fake()->image('dapur.png', 1200, 900),
            ],
        ])
        ->assertHasNoActionErrors()
        ->assertNotified('2 foto berhasil diunggah');

    expect($property->images()->count())->toBe(2)
        ->and($property->images()->where('is_cover', true)->count())->toBe(1)
        ->and(PropertyImage::pluck('mime_type')->unique()->all())->toBe(['image/webp']);
});

test('photos that fail sanitizing are reported and not stored', function () {
    $property = Property::factory()->create();

    imagesManager($property)
        ->callAction(TestAction::make('upload')->table(), data: [
            'photos' => [UploadedFile::fake()->image('kecil.jpg', 600, 400)],
        ])
        ->assertNotified('1 foto ditolak');

    expect($property->images()->count())->toBe(0)
        ->and(Storage::disk(config('property_images.disk'))->allFiles())->toBe([]);
});

test('non-image uploads are rejected by the form', function () {
    imagesManager(Property::factory()->create())
        ->callAction(TestAction::make('upload')->table(), data: [
            'photos' => [UploadedFile::fake()->create('dokumen.pdf', 100, 'application/pdf')],
        ])
        ->assertHasActionErrors(['photos']);

    expect(PropertyImage::count())->toBe(0);
});

test('admins can choose the cover photo', function () {
    $property = Property::factory()->create();
    $cover = PropertyImage::factory()->for($property)->cover()->create();
    $other = PropertyImage::factory()->for($property)->create(['sort_order' => 1]);

    imagesManager($property)
        ->assertActionHidden(TestAction::make('makeCover')->table($cover))
        ->callAction(TestAction::make('makeCover')->table($other));

    expect($other->fresh()->is_cover)->toBeTrue()
        ->and($cover->fresh()->is_cover)->toBeFalse();
});

test('deleting the last photo of a published listing is refused with a message', function () {
    $property = Property::factory()->create();
    $image = PropertyImage::factory()->for($property)->cover()->create();
    app(PublishProperty::class)->handle($property);

    imagesManager($property->fresh())
        ->callAction(TestAction::make('delete')->table($image))
        ->assertNotified('Listing yang dipublikasikan harus memiliki minimal satu foto. Arsipkan atau kembalikan ke draf terlebih dahulu.');

    expect($image->fresh())->not->toBeNull();
});

test('publishing from the edit page without photos shows a message and keeps the draft', function () {
    $property = Property::factory()->create();

    Livewire::test(EditProperty::class, ['record' => $property->getRouteKey()])
        ->callAction('publish')
        ->assertNotified('Tambahkan minimal satu foto sebelum mempublikasikan listing.');

    expect($property->fresh()->isPubliclyVisible())->toBeFalse();
});

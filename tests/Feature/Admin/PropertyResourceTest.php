<?php

use App\Enums\AvailabilityStatus;
use App\Enums\PublicationStatus;
use App\Enums\RentPeriod;
use App\Enums\TransactionType;
use App\Filament\Resources\Properties\Pages\CreateProperty;
use App\Filament\Resources\Properties\Pages\EditProperty;
use App\Filament\Resources\Properties\Pages\ListProperties;
use App\Filament\Resources\Properties\PropertyResource;
use App\Models\Amenity;
use App\Models\Location;
use App\Models\Property;
use App\Models\PropertyImage;
use App\Models\PropertyType;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

beforeEach(function () {
    $this->admin = User::factory()->admin()->create();
    $this->actingAs($this->admin);
});

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function validPropertyFormData(array $overrides = []): array
{
    return [
        'title' => 'Rumah Asri Dekat Taman',
        'description' => 'Rumah nyaman untuk keluarga.',
        'property_type_id' => PropertyType::factory()->create()->id,
        'location_id' => Location::factory()->create()->id,
        'transaction_type' => TransactionType::Sale->value,
        'price' => 1_500_000_000,
        'availability_status' => AvailabilityStatus::Available->value,
        ...$overrides,
    ];
}

test('admins can list properties', function () {
    $properties = Property::factory()->count(3)->create();

    Livewire::test(ListProperties::class)
        ->assertOk()
        ->assertCanSeeTableRecords($properties);
});

test('admins can create a draft listing with amenities', function () {
    $amenities = Amenity::factory()->count(2)->create();

    Livewire::test(CreateProperty::class)
        ->fillForm(validPropertyFormData([
            'bedrooms' => 3,
            'land_area_m2' => 120.5,
            'amenities' => $amenities->pluck('id')->all(),
        ]))
        ->call('create')
        ->assertHasNoFormErrors();

    $property = Property::sole();

    expect($property->slug)->toBe('rumah-asri-dekat-taman')
        ->and($property->price)->toBe(1_500_000_000)
        ->and($property->publication_status)->toBe(PublicationStatus::Draft)
        ->and($property->published_at)->toBeNull()
        ->and($property->created_by_id)->toBe($this->admin->id)
        ->and($property->updated_by_id)->toBe($this->admin->id)
        ->and($property->land_area_m2)->toBe('120.50')
        ->and($property->amenities->pluck('id')->sort()->values()->all())->toBe($amenities->pluck('id')->sort()->values()->all());
});

test('a price typed with thousands separators is stored as whole rupiah', function () {
    Livewire::test(CreateProperty::class)
        ->fillForm(validPropertyFormData(['price' => '2.750.000.000']))
        ->call('create')
        ->assertHasNoFormErrors();

    expect(Property::sole()->price)->toBe(2_750_000_000);
});

test('generated slugs stay unique, including against deleted listings', function () {
    Property::factory()->create(['slug' => 'rumah-asri-dekat-taman'])->delete();

    Livewire::test(CreateProperty::class)
        ->fillForm(validPropertyFormData())
        ->call('create')
        ->assertHasNoFormErrors();

    expect(Property::sole()->slug)->toBe('rumah-asri-dekat-taman-2');
});

test('a rental listing requires a rent period', function () {
    Livewire::test(CreateProperty::class)
        ->fillForm(validPropertyFormData(['transaction_type' => TransactionType::Rent->value, 'price' => 5_000_000]))
        ->call('create')
        ->assertHasFormErrors(['rent_period' => 'required']);

    expect(Property::count())->toBe(0);
});

test('invalid listing data is rejected with field errors', function (array $overrides, string $field) {
    Livewire::test(CreateProperty::class)
        ->fillForm(validPropertyFormData($overrides))
        ->call('create')
        ->assertHasFormErrors([$field]);

    expect(Property::count())->toBe(0);
})->with([
    'sale marked as rented' => [['availability_status' => AvailabilityStatus::Rented->value], 'availability_status'],
    'zero price' => [['price' => 0], 'price'],
    'latitude without longitude' => [['latitude' => -6.2], 'longitude'],
    'latitude out of range' => [['latitude' => 95, 'longitude' => 106.8], 'latitude'],
    'negative bedrooms' => [['bedrooms' => -1], 'bedrooms'],
    'zero land area' => [['land_area_m2' => 0], 'land_area_m2'],
    'implausible construction year' => [['construction_year' => 1500], 'construction_year'],
    'slug with invalid characters' => [['slug' => 'Rumah Asri!'], 'slug'],
    'missing title' => [['title' => ''], 'title'],
]);

test('a manually chosen slug must not already be used', function () {
    Property::factory()->create(['slug' => 'sudah-dipakai'])->delete();

    Livewire::test(CreateProperty::class)
        ->fillForm(validPropertyFormData(['slug' => 'sudah-dipakai']))
        ->call('create')
        ->assertHasFormErrors(['slug' => 'unique']);
});

test('switching a rental to a sale clears the rent period', function () {
    $property = Property::factory()->forRent(RentPeriod::Monthly)->create();

    Livewire::test(EditProperty::class, ['record' => $property->getRouteKey()])
        ->fillForm(['transaction_type' => TransactionType::Sale->value, 'price' => 900_000_000])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($property->fresh())
        ->transaction_type->toBe(TransactionType::Sale)
        ->rent_period->toBeNull()
        ->updated_by_id->toBe($this->admin->id);
});

test('the form cannot change the publication status directly', function () {
    $property = Property::factory()->create();

    Livewire::test(EditProperty::class, ['record' => $property->getRouteKey()])
        ->assertFormFieldDoesNotExist('publication_status')
        ->assertFormFieldDoesNotExist('published_at');
});

test('admins can publish, archive, and revert a listing', function () {
    $property = Property::factory()->create();
    PropertyImage::factory()->for($property)->cover()->create();

    Livewire::test(EditProperty::class, ['record' => $property->getRouteKey()])
        ->assertActionHidden('archive')
        ->callAction('publish');

    $property->refresh();
    $firstPublishedAt = $property->published_at;

    expect($property->publication_status)->toBe(PublicationStatus::Published)
        ->and($firstPublishedAt)->not->toBeNull()
        ->and($property->isPubliclyVisible())->toBeTrue();

    Livewire::test(EditProperty::class, ['record' => $property->getRouteKey()])
        ->assertActionHidden('publish')
        ->callAction('archive');

    expect($property->refresh())
        ->publication_status->toBe(PublicationStatus::Archived)
        ->archived_at->not->toBeNull();
    expect($property->isPubliclyVisible())->toBeFalse();

    Livewire::test(EditProperty::class, ['record' => $property->getRouteKey()])
        ->callAction('revertToDraft');

    expect($property->refresh())
        ->publication_status->toBe(PublicationStatus::Draft)
        ->archived_at->toBeNull();

    $this->travel(1)->day();

    Livewire::test(EditProperty::class, ['record' => $property->getRouteKey()])
        ->callAction('publish');

    expect($property->refresh()->published_at->equalTo($firstPublishedAt))->toBeTrue();
});

test('deleting a listing soft deletes it and it can be restored', function () {
    $property = Property::factory()->published()->create();

    Livewire::test(ListProperties::class)
        ->callAction(TestAction::make('delete')->table($property));

    expect($property->fresh()->trashed())->toBeTrue()
        ->and(Property::withTrashed()->count())->toBe(1);

    Livewire::test(ListProperties::class)
        ->filterTable('trashed', true)
        ->callAction(TestAction::make('restore')->table($property));

    expect($property->fresh()->trashed())->toBeFalse();
});

test('permanent deletion is only offered for deleted listings', function () {
    Storage::fake(config('property_images.disk'));
    $active = Property::factory()->create();
    $trashed = Property::factory()->create();
    $trashed->delete();

    Livewire::test(ListProperties::class)
        ->filterTable('trashed', true)
        ->assertActionHidden(TestAction::make('forceDelete')->table($active))
        ->callAction(TestAction::make('forceDelete')->table($trashed));

    expect(Property::withTrashed()->pluck('id')->all())->toBe([$active->id]);
});

test('non-admin users cannot reach property pages', function () {
    $property = Property::factory()->create();
    $this->actingAs(User::factory()->create());

    $this->get(PropertyResource::getUrl('index'))->assertForbidden();
    $this->get(PropertyResource::getUrl('create'))->assertForbidden();
    $this->get(PropertyResource::getUrl('edit', ['record' => $property]))->assertForbidden();
});

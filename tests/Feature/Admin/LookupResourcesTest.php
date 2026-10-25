<?php

use App\Filament\Resources\Amenities\Pages\ManageAmenities;
use App\Filament\Resources\Locations\Pages\ManageLocations;
use App\Filament\Resources\PropertyContacts\Pages\ManagePropertyContacts;
use App\Filament\Resources\PropertyTypes\Pages\ManagePropertyTypes;
use App\Models\Amenity;
use App\Models\Location;
use App\Models\Property;
use App\Models\PropertyContact;
use App\Models\PropertyType;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Livewire\Livewire;

beforeEach(function () {
    $this->actingAs(User::factory()->admin()->create());
});

test('admins can create a property type', function () {
    Livewire::test(ManagePropertyTypes::class)
        ->callAction('create', data: ['name' => 'Rumah', 'slug' => 'rumah', 'sort_order' => 1, 'is_active' => true])
        ->assertHasNoActionErrors();

    expect(PropertyType::sole())->name->toBe('Rumah')->slug->toBe('rumah');
});

test('a location name must be unique within its city only', function () {
    Location::factory()->create(['name' => 'Kemang', 'city' => 'Jakarta Selatan', 'slug' => 'kemang-jakarta-selatan']);

    Livewire::test(ManageLocations::class)
        ->callAction('create', data: ['name' => 'Kemang', 'city' => 'Jakarta Selatan', 'province' => 'DKI Jakarta', 'slug' => 'kemang-lain', 'sort_order' => 0])
        ->assertHasActionErrors(['name' => 'unique']);

    Livewire::test(ManageLocations::class)
        ->callAction('create', data: ['name' => 'Kemang', 'city' => 'Bogor', 'province' => 'Jawa Barat', 'slug' => 'kemang-bogor', 'sort_order' => 0])
        ->assertHasNoActionErrors();

    expect(Location::count())->toBe(2);
});

test('an amenity icon must come from the whitelist', function () {
    Livewire::test(ManageAmenities::class)
        ->callAction('create', data: ['name' => 'Kolam Renang', 'slug' => 'kolam-renang', 'icon' => 'skull', 'sort_order' => 0])
        ->assertHasActionErrors(['icon']);

    Livewire::test(ManageAmenities::class)
        ->callAction('create', data: ['name' => 'Kolam Renang', 'slug' => 'kolam-renang', 'icon' => 'waves', 'sort_order' => 0])
        ->assertHasNoActionErrors();

    expect(Amenity::sole()->icon?->value)->toBe('waves');
});

test('a contact needs a valid WhatsApp number or another channel', function () {
    Livewire::test(ManagePropertyContacts::class)
        ->callAction('create', data: ['name' => 'Budi', 'whatsapp_number' => '081234567890'])
        ->assertHasActionErrors(['whatsapp_number']);

    Livewire::test(ManagePropertyContacts::class)
        ->callAction('create', data: ['name' => 'Budi'])
        ->assertHasActionErrors(['whatsapp_number' => 'required_without_all']);

    Livewire::test(ManagePropertyContacts::class)
        ->callAction('create', data: ['name' => 'Budi', 'whatsapp_number' => '6281234567890'])
        ->assertHasNoActionErrors();

    expect(PropertyContact::sole()->whatsapp_number)->toBe('6281234567890');
});

test('lookup records in use cannot be deleted, unused ones can', function () {
    $usedType = PropertyType::factory()->create();
    $unusedType = PropertyType::factory()->create();
    Property::factory()->for($usedType)->create()->delete(); // soft-deleted listings still count

    Livewire::test(ManagePropertyTypes::class)
        ->assertActionHidden(TestAction::make('delete')->table($usedType))
        ->callAction(TestAction::make('delete')->table($unusedType));

    expect(PropertyType::pluck('id')->all())->toBe([$usedType->id]);
});

test('amenities attached to a listing cannot be deleted', function () {
    $amenity = Amenity::factory()->create();
    Property::factory()->create()->amenities()->attach($amenity);

    Livewire::test(ManageAmenities::class)
        ->assertActionHidden(TestAction::make('delete')->table($amenity));
});

test('locations in use cannot be deleted', function () {
    $location = Location::factory()->create();
    Property::factory()->for($location)->create();

    Livewire::test(ManageLocations::class)
        ->assertActionHidden(TestAction::make('delete')->table($location));
});

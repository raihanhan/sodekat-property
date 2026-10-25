<?php

use App\Filament\Resources\Amenities\AmenityResource;
use App\Filament\Resources\Locations\LocationResource;
use App\Filament\Resources\Properties\PropertyResource;
use App\Filament\Resources\PropertyContacts\PropertyContactResource;
use App\Filament\Resources\PropertyTypes\PropertyTypeResource;
use App\Models\Property;
use App\Models\User;
use Database\Seeders\DemoContentSeeder;

test('every admin page renders for administrators', function () {
    $this->seed(DemoContentSeeder::class);
    $this->actingAs(User::factory()->admin()->create());

    $urls = [
        PropertyResource::getUrl('index'),
        PropertyResource::getUrl('create'),
        PropertyResource::getUrl('edit', ['record' => Property::firstOrFail()]),
        PropertyTypeResource::getUrl('index'),
        LocationResource::getUrl('index'),
        AmenityResource::getUrl('index'),
        PropertyContactResource::getUrl('index'),
    ];

    foreach ($urls as $url) {
        $this->get($url)->assertOk();
    }
});

test('the property list shows Indonesian labels and rupiah prices', function () {
    $this->actingAs(User::factory()->admin()->create());
    Property::factory()->published()->create(['title' => 'Rumah Uji', 'price' => 1_250_000_000]);

    $this->get(PropertyResource::getUrl('index'))
        ->assertOk()
        ->assertSee('Rumah Uji')
        ->assertSee('Rp 1.250.000.000')
        ->assertSee('Dipublikasikan');
});

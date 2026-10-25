<?php

use App\Models\Amenity;
use App\Models\Location;
use App\Models\Property;
use App\Models\PropertyContact;
use App\Models\PropertyType;
use App\Models\User;

test('non-admin users are denied every admin resource ability', function (string $model) {
    $user = User::factory()->create();
    $record = $model::factory()->create();

    foreach (['viewAny', 'create', 'deleteAny', 'restoreAny', 'reorder'] as $ability) {
        expect($user->can($ability, $model))->toBeFalse();
    }

    foreach (['view', 'update', 'delete', 'restore', 'forceDelete'] as $ability) {
        expect($user->can($ability, $record))->toBeFalse();
    }
})->with([
    Property::class,
    PropertyType::class,
    Location::class,
    Amenity::class,
    PropertyContact::class,
]);

test('non-admin users cannot change publication status', function () {
    $user = User::factory()->create();

    expect($user->can('publish', Property::factory()->create()))->toBeFalse()
        ->and($user->can('archive', Property::factory()->published()->create()))->toBeFalse()
        ->and($user->can('revertToDraft', Property::factory()->published()->create()))->toBeFalse();
});

test('admins can manage records but never force delete', function (string $model) {
    $admin = User::factory()->admin()->create();
    $record = $model::factory()->create();

    expect($admin->can('viewAny', $model))->toBeTrue()
        ->and($admin->can('create', $model))->toBeTrue()
        ->and($admin->can('update', $record))->toBeTrue()
        ->and($admin->can('forceDelete', $record))->toBeFalse()
        ->and($admin->can('forceDeleteAny', $model))->toBeFalse();
})->with([
    Property::class,
    PropertyType::class,
    Location::class,
    Amenity::class,
    PropertyContact::class,
]);

test('publication abilities follow the current status', function () {
    $admin = User::factory()->admin()->create();
    $draft = Property::factory()->create();
    $published = Property::factory()->published()->create();
    $trashed = Property::factory()->create();
    $trashed->delete();

    expect($admin->can('publish', $draft))->toBeTrue()
        ->and($admin->can('archive', $draft))->toBeFalse()
        ->and($admin->can('revertToDraft', $draft))->toBeFalse()
        ->and($admin->can('publish', $published))->toBeFalse()
        ->and($admin->can('archive', $published))->toBeTrue()
        ->and($admin->can('publish', $trashed))->toBeFalse()
        ->and($admin->can('update', $trashed))->toBeFalse()
        ->and($admin->can('restore', $trashed))->toBeTrue();
});

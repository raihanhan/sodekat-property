<?php

use App\Actions\Properties\ArchiveProperty;
use App\Actions\Properties\PublishProperty;
use App\Actions\Properties\RevertPropertyToDraft;
use App\Enums\PublicationStatus;
use App\Models\Property;

test('a deleted listing cannot be published', function () {
    $property = Property::factory()->create();
    $property->delete();

    app(PublishProperty::class)->handle($property);
})->throws(LogicException::class);

test('only published listings can be archived', function () {
    app(ArchiveProperty::class)->handle(Property::factory()->create());
})->throws(LogicException::class);

test('publishing is idempotent and keeps the first publication date', function () {
    $property = Property::factory()->published()->create(['published_at' => now()->subWeek()]);
    $original = $property->published_at;

    app(PublishProperty::class)->handle($property);

    expect($property->refresh()->published_at->equalTo($original))->toBeTrue();
});

test('reverting to draft hides the listing but keeps its history', function () {
    $property = Property::factory()->archived()->create();

    app(RevertPropertyToDraft::class)->handle($property);

    expect($property->refresh())
        ->publication_status->toBe(PublicationStatus::Draft)
        ->archived_at->toBeNull()
        ->published_at->not->toBeNull();
});

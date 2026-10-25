<?php

use App\Models\Property;

test('only published, already released, non-deleted listings are publicly visible', function () {
    $visible = Property::factory()->published()->create();
    $soldButVisible = Property::factory()->published()->sold()->create();

    Property::factory()->create(); // draft
    Property::factory()->archived()->create();
    Property::factory()->published()->create(['published_at' => now()->addDay()]);
    Property::factory()->published()->create()->delete();

    expect(Property::publiclyVisible()->pluck('id')->sort()->values()->all())
        ->toBe(collect([$visible->id, $soldButVisible->id])->sort()->values()->all());
});

test('the visibility scope excludes trashed listings even when trashed rows are requested', function () {
    Property::factory()->published()->create()->delete();

    expect(Property::withTrashed()->publiclyVisible()->count())->toBe(0);
});

test('the instance check matches the scope', function () {
    $published = Property::factory()->published()->create();
    $draft = Property::factory()->create();
    $scheduled = Property::factory()->published()->create(['published_at' => now()->addHour()]);
    $trashed = Property::factory()->published()->create();
    $trashed->delete();

    expect($published->isPubliclyVisible())->toBeTrue()
        ->and($draft->isPubliclyVisible())->toBeFalse()
        ->and($scheduled->isPubliclyVisible())->toBeFalse()
        ->and($trashed->isPubliclyVisible())->toBeFalse();
});

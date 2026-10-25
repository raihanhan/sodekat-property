<?php

use App\Enums\SiteSettingKey;
use App\Models\Faq;
use App\Models\Property;
use App\Models\SiteSetting;
use App\Models\User;
use Database\Seeders\DemoContentSeeder;

test('demo content is clearly labelled as fictional and seeds no users', function () {
    $this->seed(DemoContentSeeder::class);

    expect(Property::count())->toBeGreaterThan(0)
        ->and(Property::pluck('title')->every(fn (string $title) => str_starts_with($title, DemoContentSeeder::LABEL)))->toBeTrue()
        ->and(Faq::pluck('question')->every(fn (string $question) => str_starts_with($question, DemoContentSeeder::LABEL)))->toBeTrue()
        ->and(User::count())->toBe(0);
});

test('the demo seeder can run repeatedly without duplicating content', function () {
    $this->seed(DemoContentSeeder::class);
    $counts = [Property::withTrashed()->count(), Faq::count()];

    $this->seed(DemoContentSeeder::class);

    expect([Property::withTrashed()->count(), Faq::count()])->toBe($counts);
});

test('the demo seeder refuses to run in production', function () {
    app()->detectEnvironment(fn () => 'production');

    // Called directly: `db:seed` would stop at its own production prompt first,
    // which would hide whether the seeder's guard works.
    app(DemoContentSeeder::class)->run();
})->throws(RuntimeException::class, 'must never run in production');

test('site settings only accept whitelisted keys', function () {
    SiteSetting::create(['key' => SiteSettingKey::Tagline, 'value' => 'Properti pilihan']);

    expect(SiteSetting::sole()->value)->toBe('Properti pilihan');

    SiteSetting::create(['key' => 'mail_password', 'value' => 'secret']);
})->throws(ValueError::class);

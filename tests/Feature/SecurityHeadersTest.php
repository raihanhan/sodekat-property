<?php

use App\Models\Property;
use App\Models\PropertyImage;
use Illuminate\Support\Facades\Storage;

test('web responses carry baseline security headers', function (string $path) {
    $this->get($path)
        ->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
        ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
        ->assertHeader('Permissions-Policy', 'camera=(), microphone=(), geolocation=(), payment=()');
})->with(['/', '/properti', '/admin/login', '/halaman-yang-tidak-ada', '/sitemap.xml']);

test('image responses carry the security headers too', function () {
    Storage::fake(config('property_images.disk'));
    $image = PropertyImage::factory()->for(Property::factory()->published())->cover()->create();
    Storage::disk(config('property_images.disk'))->put($image->path, 'webp-bytes');

    $this->get($image->url())->assertOk()->assertHeader('X-Frame-Options', 'SAMEORIGIN');
});

test('trusted hosts are enforced outside local development', function () {
    app()->detectEnvironment(fn () => 'production');

    $this->get('http://evil.example/properti')->assertStatus(400);
    $this->get('/properti')->assertOk();
});

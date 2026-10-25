<?php

use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('unknown URLs render the Indonesian not-found page', function () {
    $this->get('/halaman-yang-tidak-ada')
        ->assertNotFound()
        ->assertInertia(fn (Assert $page) => $page->component('error')->where('status', 404));
});

test('unpublished listings render the not-found page', function () {
    $this->get('/properti/tidak-ada')
        ->assertNotFound()
        ->assertInertia(fn (Assert $page) => $page->component('error')->where('status', 404));
});

test('forbidden admin pages render the error page for browsers', function () {
    $this->actingAs(User::factory()->create())
        ->get('/admin')
        ->assertForbidden()
        ->assertInertia(fn (Assert $page) => $page->component('error')->where('status', 403));
});

test('server errors hide details when debug mode is off', function () {
    config(['app.debug' => false]);
    Route::get('/_test-error', fn () => throw new RuntimeException('secret internal detail'))->middleware('web');

    $response = $this->get('/_test-error');

    $response->assertStatus(500)
        ->assertInertia(fn (Assert $page) => $page->component('error')->where('status', 500));
    expect($response->getContent())->not->toContain('secret internal detail');
});

test('JSON requests keep JSON error responses', function () {
    $this->getJson('/halaman-yang-tidak-ada')->assertNotFound()->assertJsonStructure(['message']);
});

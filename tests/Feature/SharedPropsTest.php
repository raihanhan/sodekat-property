<?php

use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('guests receive a null auth user', function () {
    $response = $this->get(route('home'));

    $response->assertInertia(fn (Assert $page) => $page
        ->where('name', config('app.name'))
        ->where('auth.user', null)
    );
});

test('authenticated users only receive explicitly mapped fields', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    $response = $this->get(route('home'));

    $response->assertInertia(fn (Assert $page) => $page
        ->where('auth.user', [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
        ])
    );
});

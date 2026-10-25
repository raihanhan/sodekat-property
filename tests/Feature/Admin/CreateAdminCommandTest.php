<?php

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

test('it creates an administrator interactively', function () {
    $this->artisan('app:create-admin')
        ->expectsQuestion('Nama', 'Admin Sodekat')
        ->expectsQuestion('Email', '  Admin@Example.com ')
        ->expectsQuestion('Password', 'Rahasia-Kuat-123')
        ->expectsQuestion('Ulangi password', 'Rahasia-Kuat-123')
        ->assertSuccessful();

    $user = User::where('email', 'admin@example.com')->sole();

    expect($user->role)->toBe(UserRole::Admin)
        ->and(Hash::check('Rahasia-Kuat-123', $user->password))->toBeTrue()
        ->and($user->email_verified_at)->not->toBeNull();
});

test('it does not create an account when passwords differ', function () {
    $this->artisan('app:create-admin')
        ->expectsQuestion('Nama', 'Admin Sodekat')
        ->expectsQuestion('Email', 'admin@example.com')
        ->expectsQuestion('Password', 'Rahasia-Kuat-123')
        ->expectsQuestion('Ulangi password', 'Rahasia-Lain-456')
        ->assertFailed();

    expect(User::count())->toBe(0);
});

test('it refuses to run non-interactively', function () {
    $this->artisan('app:create-admin', ['--no-interaction' => true])
        ->assertFailed();

    expect(User::count())->toBe(0);
});

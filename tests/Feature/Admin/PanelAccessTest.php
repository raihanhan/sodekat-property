<?php

use App\Enums\UserRole;
use App\Filament\Pages\ManageSiteSettings;
use App\Filament\Resources\Faqs\FaqResource;
use App\Filament\Resources\Inquiries\InquiryResource;
use App\Filament\Resources\Locations\LocationResource;
use App\Filament\Resources\Properties\PropertyResource;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

test('guests are redirected to the admin login page', function () {
    $this->get('/admin')->assertRedirect('/admin/login');
});

test('the admin login page is reachable', function () {
    $this->get('/admin/login')->assertOk();
});

test('authenticated non-admin users are forbidden from the panel', function () {
    $this->actingAs(User::factory()->create());

    $this->get('/admin')->assertForbidden();
});

test('administrators can access the panel', function () {
    $this->actingAs(User::factory()->admin()->create());

    $this->get('/admin')->assertOk();
});

test('panel access requires the admin role on the admin panel', function () {
    $panel = Filament::getPanel('admin');

    expect(User::factory()->make()->canAccessPanel($panel))->toBeFalse()
        ->and(User::factory()->admin()->make()->canAccessPanel($panel))->toBeTrue();
});

test('public registration is not available', function () {
    expect(Route::has('register'))->toBeFalse()
        ->and(Route::has('filament.admin.auth.register'))->toBeFalse();

    $this->get('/register')->assertNotFound();
    $this->get('/admin/register')->assertNotFound();
});

test('the role cannot be mass assigned', function () {
    $user = User::create([
        'name' => 'Pengguna Uji',
        'email' => 'uji@example.com',
        'password' => 'password',
        'role' => UserRole::Admin->value,
    ]);

    expect($user->fresh()->role)->toBeNull()
        ->and($user->fresh()->isAdmin())->toBeFalse();
});

test('the database rejects unknown roles', function () {
    $user = User::factory()->create();

    DB::table('users')->where('id', $user->id)->update(['role' => 'superuser']);
})->throws(QueryException::class);

test('guests are sent to the admin login from every admin page', function (Closure $url) {
    $this->get($url())->assertRedirect('/admin/login');
})->with([
    'properties' => [fn () => PropertyResource::getUrl('index')],
    'new property' => [fn () => PropertyResource::getUrl('create')],
    'inquiries' => [fn () => InquiryResource::getUrl('index')],
    'FAQ' => [fn () => FaqResource::getUrl('index')],
    'locations' => [fn () => LocationResource::getUrl('index')],
    'site settings' => [fn () => ManageSiteSettings::getUrl()],
]);

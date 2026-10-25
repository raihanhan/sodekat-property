<?php

use App\Actions\Properties\PublishProperty;
use App\Actions\Properties\StorePropertyImage;
use App\Enums\RentPeriod;
use App\Models\Inquiry;
use App\Models\Property;
use Illuminate\Support\Facades\Storage;
use Tests\Support\TestImages;

/*
 * End-to-end checks in a real browser. They need the built assets
 * (`npm run build:ssr`) and a running SSR server (`php artisan inertia:start-ssr`),
 * so pages are server-rendered and then hydrated: hydration mismatches surface
 * as console errors, which assertNoSmoke() rejects.
 *
 * Images are not asserted here: the plugin's in-process server trims streamed
 * response bodies, which corrupts binary image responses. Image serving is
 * covered by tests/Feature/Images and was verified against a real server.
 */

beforeEach(function () {
    $this->withVite();
    Storage::fake(config('property_images.disk'));
});

function publishedListingWithPhotos(array $attributes = []): Property
{
    $property = Property::factory()->create($attributes);
    app(StorePropertyImage::class)->handle($property, TestImages::jpeg(1600, 1000));
    app(StorePropertyImage::class)->handle($property, TestImages::jpeg(1200, 900));
    app(PublishProperty::class)->handle($property);

    return $property->fresh();
}

test('the landing page is server-rendered and hydrates without errors', function () {
    publishedListingWithPhotos(['title' => 'Rumah Uji Peramban', 'is_featured' => true]);

    visit('/')
        ->assertSourceHas('data-server-rendered')
        ->assertSee('Cari rumah, apartemen, dan properti lainnya dengan mudah')
        ->assertSee('Rumah Uji Peramban')
        ->assertNoSmoke();
});

test('keyboard users reach the skip link first', function () {
    visit('/')
        // Plain words are matched as visible text, so use an explicit CSS selector.
        ->keys('html > body', ['Tab'])
        ->assertScript('document.activeElement.textContent.trim()', 'Lewati ke konten utama')
        ->assertNoSmoke();
});

test('the mobile menu opens and lists the main navigation', function () {
    visit('/')
        ->on()->mobile()
        ->click('button:has-text("Buka menu")')
        ->assertSee('Navigasi situs')
        ->assertVisible('nav[aria-label="Navigasi utama (seluler)"]')
        ->assertNoSmoke();
});

test('the theme toggle switches between light and dark and remembers the choice', function () {
    visit('/')
        ->assertScript("document.documentElement.classList.contains('dark')", false)
        ->click('header [data-theme-option="dark"]')
        ->assertScript("document.documentElement.classList.contains('dark')", true)
        ->assertAttribute('header [data-theme-option="dark"]', 'aria-pressed', 'true')
        // The choice is kept in a cookie, so the server renders the dark class too.
        ->refresh()
        ->assertScript("document.documentElement.classList.contains('dark')", true)
        ->assertAttribute('header [data-theme-option="dark"]', 'aria-pressed', 'true')
        ->click('header [data-theme-option="light"]')
        ->assertScript("document.documentElement.classList.contains('dark')", false)
        ->assertNoSmoke();
});

test('catalog filters update the shareable URL and results', function () {
    publishedListingWithPhotos(['title' => 'Rumah Dijual Uji']);
    Property::factory()->published()->forRent(RentPeriod::Monthly)->create(['title' => 'Apartemen Disewa Uji']);

    visit('/properti')
        ->assertSee('Rumah Dijual Uji')
        ->assertSee('Apartemen Disewa Uji')
        ->select('#filter-transaction', 'rent')
        ->click('Terapkan filter')
        ->waitForText('1 properti ditemukan')
        ->assertQueryStringHas('transaction', 'rent')
        ->assertSee('Apartemen Disewa Uji')
        ->assertDontSee('Rumah Dijual Uji')
        ->assertNoSmoke();
});

test('the gallery lightbox opens and closes with the keyboard', function () {
    $property = publishedListingWithPhotos(['title' => 'Rumah Galeri Uji']);

    visit($property->publicUrl())
        ->assertSee('Rumah Galeri Uji')
        ->click('[aria-label="Perbesar foto 1 dari 2"]')
        ->assertSee('Foto 1 dari 2')
        ->keys('[role="dialog"]', ['ArrowRight'])
        ->assertSee('2 / 2')
        ->keys('[role="dialog"]', ['Escape'])
        ->assertNoSmoke();
});

test('a visitor can send an inquiry from a listing page', function () {
    $property = publishedListingWithPhotos(['title' => 'Rumah Pertanyaan Uji']);

    visit($property->publicUrl())
        ->fill('#inquiry-name', 'Budi Santoso')
        ->fill('#inquiry-phone', '0812 3456 7890')
        ->check('consent')
        ->press('button[type="submit"]:has-text("Kirim pertanyaan")')
        ->waitForText('Terima kasih, pertanyaan Anda sudah kami terima.')
        ->assertNoSmoke();

    expect(Inquiry::sole())
        ->name->toBe('Budi Santoso')
        ->property_id->toBe($property->id);
});

test('inquiry validation errors are shown next to the fields', function () {
    $property = publishedListingWithPhotos();

    visit($property->publicUrl())
        ->press('button[type="submit"]:has-text("Kirim pertanyaan")')
        ->waitForText('Nama wajib diisi.')
        ->assertSee('Anda perlu menyetujui penggunaan data untuk menindaklanjuti pertanyaan ini.')
        ->assertAttribute('#inquiry-name', 'aria-invalid', 'true')
        ->assertNoSmoke();

    expect(Inquiry::count())->toBe(0);
});

test('unknown pages show the Indonesian not-found page', function () {
    visit('/halaman-yang-tidak-ada')
        ->assertSee('Halaman tidak ditemukan')
        ->assertNoSmoke();
});

test('the admin login page renders without errors', function () {
    visit('/admin/login')
        ->assertSee('Masuk ke akun Anda')
        ->assertNoJavaScriptErrors();
});

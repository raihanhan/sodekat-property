<?php

use App\Enums\SiteSettingKey;
use App\Models\Property;
use App\Models\PropertyImage;
use App\Models\SiteSetting;
use Inertia\Testing\AssertableInertia as Assert;

test('every public page has a title, description, canonical URL, and robots directive', function (string $path, string $route) {
    $this->get($path)->assertOk()->assertInertia(fn (Assert $page) => $page
        ->has('seo', fn (Assert $seo) => $seo
            ->whereType('title', 'string')
            ->where('description', fn (string $description) => $description !== '' && mb_strlen($description) <= 156)
            ->where('canonical', route($route))
            ->where('robots', 'index, follow')
            ->where('type', 'website')
            ->etc()
        )
    );
})->with([
    'home' => ['/', 'home'],
    'catalog' => ['/properti', 'properties.index'],
    'about' => ['/tentang', 'about'],
    'contact' => ['/kontak', 'contact'],
    'faq' => ['/faq', 'faq'],
    'privacy' => ['/kebijakan-privasi', 'privacy'],
]);

test('filtered and paginated catalog pages are not indexed and point to the plain catalog', function (string $query) {
    $this->get("/properti?{$query}")->assertInertia(fn (Assert $page) => $page
        ->where('seo.robots', 'noindex, follow')
        ->where('seo.canonical', route('properties.index'))
    );
})->with(['transaction=sale', 'page=2', 'sort=price_asc']);

test('a listing uses its own title, a plain-text description excerpt, and its cover image', function () {
    $property = Property::factory()->published()->create([
        'title' => 'Rumah Asri',
        'description' => "Rumah <b>nyaman</b>\n\ndengan taman. ".str_repeat('Kata ', 60),
    ]);
    $cover = PropertyImage::factory()->for($property)->cover()->create();

    $this->get("/properti/{$property->slug}")->assertInertia(fn (Assert $page) => $page
        ->where('seo.title', 'Rumah Asri')
        ->where('seo.canonical', route('properties.show', $property->slug))
        ->where('seo.image', $cover->url('large'))
        ->where('seo.robots', 'index, follow')
        ->where('seo.description', fn (string $description) => str_starts_with($description, 'Rumah nyaman dengan taman.')
            && ! str_contains($description, '<b>')
            && mb_strlen($description) <= 156)
    );
});

test('the default description comes from site settings', function () {
    SiteSetting::create(['key' => SiteSettingKey::DefaultSeoDescription, 'value' => 'Deskripsi dari admin.']);

    $this->get('/')->assertInertia(fn (Assert $page) => $page->where('seo.description', 'Deskripsi dari admin.'));
});

test('metadata never includes unpublished listings', function () {
    $draft = Property::factory()->create(['title' => 'Draf Rahasia']);

    $this->get("/properti/{$draft->slug}")->assertNotFound();
    $this->get('/')->assertDontSee('Draf Rahasia');
});

test('the sitemap lists static pages and only publicly visible listings', function () {
    $published = Property::factory()->published()->create();
    $sold = Property::factory()->published()->sold()->create();
    $draft = Property::factory()->create();
    $archived = Property::factory()->archived()->create();
    $scheduled = Property::factory()->published()->create(['published_at' => now()->addDay()]);
    $trashed = Property::factory()->published()->create();
    $trashed->delete();

    $response = $this->get('/sitemap.xml');

    $response->assertOk()->assertHeader('Content-Type', 'application/xml; charset=UTF-8');

    $xml = simplexml_load_string($response->getContent());
    expect($xml)->not->toBeFalse();

    $locations = [];
    foreach ($xml->url as $url) {
        $locations[] = (string) $url->loc;
    }

    expect($locations)
        ->toContain(route('home'), route('properties.index'), route('about'), route('contact'), route('faq'), route('privacy'))
        ->toContain($published->publicUrl(), $sold->publicUrl())
        ->not->toContain($draft->publicUrl())
        ->not->toContain($archived->publicUrl())
        ->not->toContain($scheduled->publicUrl())
        ->not->toContain($trashed->publicUrl());
});

test('robots.txt keeps non-production environments out of search engines', function () {
    $this->get('/robots.txt')
        ->assertOk()
        ->assertHeader('Content-Type', 'text/plain; charset=UTF-8')
        ->assertSeeText("User-agent: *\nDisallow: /", false);
});

test('robots.txt in production allows crawling except the admin panel and links the sitemap', function () {
    app()->detectEnvironment(fn () => 'production');

    $body = $this->get('/robots.txt')->assertOk()->getContent();

    expect($body)->toContain('Disallow: /admin')
        ->toContain('Sitemap: '.route('sitemap'))
        ->not->toContain("Disallow: /\n");
});

<?php

use App\Enums\SiteSettingKey;
use App\Models\Faq;
use App\Models\SiteSetting;
use Inertia\Testing\AssertableInertia as Assert;

test('the about page shows neutral default text until it is configured', function () {
    $this->get('/tentang')->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('public/about')
        ->where('content', fn (string $content) => str_starts_with($content, 'Sodekat adalah situs untuk menelusuri properti'))
    );

    SiteSetting::create(['key' => SiteSettingKey::AboutContent, 'value' => 'Teks dari admin.']);

    $this->get('/tentang')->assertInertia(fn (Assert $page) => $page->where('content', 'Teks dari admin.'));
});

test('the contact page points its form at the general inquiry endpoint', function () {
    $this->get('/kontak')->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('public/contact')
        ->where('inquiryUrl', route('contact.inquiries.store'))
    );
});

test('the FAQ page lists published questions in order', function () {
    Faq::factory()->create(['question' => 'Kedua?', 'sort_order' => 2]);
    Faq::factory()->create(['question' => 'Pertama?', 'sort_order' => 1]);
    Faq::factory()->create(['question' => 'Tersembunyi?', 'is_published' => false]);

    $this->get('/faq')->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('public/faq')
        ->where('faqs', fn ($faqs) => collect($faqs)->pluck('question')->all() === ['Pertama?', 'Kedua?'])
    );
});

test('the privacy page states the configured retention period', function () {
    $this->get('/kebijakan-privasi')->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('public/privacy')
        ->where('retentionMonths', 12)
    );
});

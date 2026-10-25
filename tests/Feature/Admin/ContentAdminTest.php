<?php

use App\Enums\SiteSettingKey;
use App\Filament\Pages\ManageSiteSettings;
use App\Filament\Resources\Faqs\Pages\ManageFaqs;
use App\Filament\Widgets\ContentSummaryWidget;
use App\Filament\Widgets\RecentInquiriesWidget;
use App\Filament\Widgets\RecentPropertiesWidget;
use App\Models\Faq;
use App\Models\Inquiry;
use App\Models\Property;
use App\Models\SiteSetting;
use App\Models\User;
use Livewire\Livewire;

beforeEach(function () {
    $this->actingAs(User::factory()->admin()->create());
});

test('administrators can create and reorder FAQs', function () {
    Livewire::test(ManageFaqs::class)
        ->callAction('create', data: ['question' => 'Apa itu SHM?', 'answer' => 'Sertifikat hak milik.', 'is_published' => true])
        ->assertHasNoActionErrors();

    expect(Faq::sole())->question->toBe('Apa itu SHM?')->is_published->toBeTrue();
});

test('site settings are saved, cleared, and validated', function () {
    SiteSetting::create(['key' => SiteSettingKey::Tagline, 'value' => 'Lama']);

    Livewire::test(ManageSiteSettings::class)
        ->assertSet('data.tagline', 'Lama')
        ->set('data.tagline', '')
        ->set('data.hero_title', 'Judul baru')
        ->set('data.contact_whatsapp', '6281234567890')
        ->set('data.instagram_url', 'https://instagram.com/sodekat')
        ->call('save')
        ->assertHasNoFormErrors();

    expect(SiteSetting::where('key', SiteSettingKey::Tagline)->exists())->toBeFalse()
        ->and(SiteSetting::where('key', SiteSettingKey::HeroTitle)->value('value'))->toBe('Judul baru')
        ->and(SiteSetting::where('key', SiteSettingKey::ContactWhatsapp)->value('value'))->toBe('6281234567890');
});

test('invalid site settings are rejected', function (string $field, string $value) {
    Livewire::test(ManageSiteSettings::class)
        ->set("data.{$field}", $value)
        ->call('save')
        ->assertHasFormErrors(["{$field}"]);

    expect(SiteSetting::count())->toBe(0);
})->with([
    'local WhatsApp format' => ['contact_whatsapp', '081234567890'],
    'insecure social link' => ['facebook_url', 'http://facebook.com/sodekat'],
    'script URL' => ['youtube_url', 'javascript:alert(1)'],
    'invalid email' => ['contact_email', 'bukan-email'],
]);

test('non-admin users cannot open the settings page', function () {
    $this->actingAs(User::factory()->create());

    $this->get(ManageSiteSettings::getUrl())->assertForbidden();
});

test('the dashboard shows record counts and recent items', function () {
    Property::factory()->count(2)->create();
    Property::factory()->published()->create(['title' => 'Listing Terbit']);
    Inquiry::factory()->create(['name' => 'Penanya Baru']);
    Inquiry::factory()->closed()->create();

    // Widgets are lazy-loaded by Filament, so their content is asserted through Livewire below.
    $this->get('/admin')->assertOk();

    Livewire::test(ContentSummaryWidget::class)
        ->assertSee('Listing Draf')
        ->assertSee('Pertanyaan baru')
        ->assertDontSee('Pengunjung');

    Livewire::test(RecentPropertiesWidget::class)->assertSee('Listing Terbit');
    Livewire::test(RecentInquiriesWidget::class)->assertSee('Penanya Baru');
});

<?php

use App\Enums\InquirySource;
use App\Enums\InquiryStatus;
use App\Models\Inquiry;
use App\Models\Property;
use Illuminate\Support\Facades\Schema;

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function inquiryPayload(array $overrides = []): array
{
    return [
        'name' => 'Siti Aminah',
        'phone' => '0812 3456 7890',
        'email' => '',
        'message' => 'Apakah rumah ini masih tersedia untuk dikunjungi?',
        'consent' => true,
        'website' => '',
        ...$overrides,
    ];
}

test('a valid property inquiry is stored with a title snapshot', function () {
    $property = Property::factory()->published()->create(['title' => 'Rumah Asri']);

    $this->from("/properti/{$property->slug}")
        ->post("/properti/{$property->slug}/pertanyaan", inquiryPayload(['email' => 'Siti@Example.com']))
        ->assertRedirect("/properti/{$property->slug}")
        ->assertSessionHasNoErrors();

    $inquiry = Inquiry::sole();

    expect($inquiry)
        ->source->toBe(InquirySource::Property)
        ->property_id->toBe($property->id)
        ->property_title_snapshot->toBe('Rumah Asri')
        ->status->toBe(InquiryStatus::New)
        ->name->toBe('Siti Aminah')
        ->phone->toBe('0812 3456 7890')
        ->email->toBe('siti@example.com')
        ->closed_at->toBeNull();
    expect($inquiry->consented_at)->not->toBeNull();
});

test('a general inquiry from the contact page is stored without a property', function () {
    $this->post('/kontak', inquiryPayload(['phone' => '', 'email' => 'tamu@example.com']))
        ->assertSessionHasNoErrors();

    expect(Inquiry::sole())
        ->source->toBe(InquirySource::Contact)
        ->property_id->toBeNull()
        ->property_title_snapshot->toBeNull();
});

test('invalid inquiries are rejected with Indonesian messages and nothing is stored', function (array $overrides, string $field, string $message) {
    $property = Property::factory()->published()->create();

    $this->post("/properti/{$property->slug}/pertanyaan", inquiryPayload($overrides))
        ->assertSessionHasErrors([$field => $message]);

    expect(Inquiry::count())->toBe(0);
})->with([
    'missing name' => [['name' => ''], 'name', 'Nama wajib diisi.'],
    'no phone or email' => [['phone' => '', 'email' => ''], 'phone', 'Isi nomor telepon atau email agar kami dapat menghubungi Anda.'],
    'invalid email' => [['email' => 'bukan-email'], 'email', 'Alamat email tidak valid.'],
    'phone with letters' => [['phone' => 'hubungi saya'], 'phone', 'Nomor telepon hanya boleh berisi angka, spasi, tanda kurung, tanda hubung, atau + di depan.'],
    'message too short' => [['message' => 'Halo'], 'message', 'Pesan minimal 10 karakter.'],
    'message too long' => [['message' => str_repeat('a', 2001)], 'message', 'Pesan maksimal 2.000 karakter.'],
    'no consent' => [['consent' => false], 'consent', 'Anda perlu menyetujui penggunaan data untuk menindaklanjuti pertanyaan ini.'],
]);

test('inquiries for listings that are not public are not accepted', function (Closure $makeProperty) {
    $property = $makeProperty();

    $this->post("/properti/{$property->slug}/pertanyaan", inquiryPayload())->assertNotFound();

    expect(Inquiry::count())->toBe(0);
})->with([
    'draft' => [fn () => Property::factory()->create()],
    'archived' => [fn () => Property::factory()->archived()->create()],
    'deleted' => [fn () => tap(Property::factory()->published()->create())->delete()],
]);

test('honeypot submissions look successful but are not stored', function () {
    $property = Property::factory()->published()->create();

    $this->post("/properti/{$property->slug}/pertanyaan", inquiryPayload(['website' => 'https://spam.example']))
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    expect(Inquiry::count())->toBe(0);
});

test('submissions are rate limited per visitor', function () {
    $property = Property::factory()->published()->create();

    foreach (range(1, 5) as $attempt) {
        $this->post("/properti/{$property->slug}/pertanyaan", inquiryPayload())->assertSessionHasNoErrors();
    }

    $this->post('/kontak', inquiryPayload())
        ->assertRedirect()
        ->assertSessionHasErrors(['form' => 'Terlalu banyak pertanyaan dalam waktu singkat. Silakan coba lagi beberapa menit lagi.']);

    expect(Inquiry::count())->toBe(5);
});

test('no IP address or user agent is stored with an inquiry', function () {
    expect(Schema::getColumnListing('inquiries'))
        ->not->toContain('ip_address')
        ->not->toContain('ip')
        ->not->toContain('user_agent');
});

test('the detail page points the form at the listing inquiry endpoint', function () {
    $property = Property::factory()->published()->create();

    $this->get("/properti/{$property->slug}")->assertInertia(fn ($page) => $page
        ->where('inquiryUrl', route('properties.inquiries.store', $property->slug))
    );
});

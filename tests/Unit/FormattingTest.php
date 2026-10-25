<?php

use App\Enums\RentPeriod;
use App\Support\Area;
use App\Support\Rupiah;
use App\Support\WhatsApp;

test('rupiah amounts use Indonesian thousands separators', function () {
    expect(Rupiah::format(0))->toBe('Rp 0')
        ->and(Rupiah::format(1_500_000))->toBe('Rp 1.500.000')
        ->and(Rupiah::format(2_500_000_000))->toBe('Rp 2.500.000.000');
});

test('listing prices include the rental period when there is one', function () {
    expect(Rupiah::formatPrice(750_000_000, null))->toBe('Rp 750.000.000')
        ->and(Rupiah::formatPrice(4_500_000, RentPeriod::Monthly))->toBe('Rp 4.500.000 / bulan')
        ->and(Rupiah::formatPrice(60_000_000, RentPeriod::Yearly))->toBe('Rp 60.000.000 / tahun');
});

test('areas use a decimal comma and drop trailing zeros', function () {
    expect(Area::format(null))->toBeNull()
        ->and(Area::format(120))->toBe('120 m²')
        ->and(Area::format('120.50'))->toBe('120,5 m²')
        ->and(Area::format(1250.25))->toBe('1.250,25 m²');
});

test('only 62-prefixed WhatsApp numbers are accepted', function (?string $number, bool $valid) {
    expect(WhatsApp::isValidNumber($number))->toBe($valid);
})->with([
    'valid' => ['6281234567890', true],
    'shortest' => ['621234567', true],
    'local prefix' => ['081234567890', false],
    'plus sign' => ['+6281234567890', false],
    'too short' => ['62123456', false],
    'null' => [null, false],
]);

test('WhatsApp links URL-encode the pre-filled message', function () {
    expect(WhatsApp::chatUrl('6281234567890', 'Halo, rumah "A" & B?'))
        ->toBe('https://wa.me/6281234567890?text=Halo%2C%20rumah%20%22A%22%20%26%20B%3F');
});

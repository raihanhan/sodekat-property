<?php

use App\Models\Property;
use App\Support\Rupiah;
use Illuminate\Support\Facades\Storage;

/*
 * The KPR simulation runs entirely in the browser, so its numbers are checked
 * here against the same annuity formula computed in PHP. Needs the built
 * assets and a running SSR server, like the other browser tests.
 */

beforeEach(function () {
    $this->withVite();
    Storage::fake(config('property_images.disk'));
});

function expectedMonthlyInstallment(int $loan, float $annualRatePercent, int $years): string
{
    $rate = $annualRatePercent / 100 / 12;
    $months = $years * 12;

    return Rupiah::format((int) round($loan * $rate / (1 - (1 + $rate) ** -$months)));
}

test('the KPR simulation shows the monthly installment and reacts to changes', function () {
    $property = Property::factory()->published()->create(['price' => 1_000_000_000]);

    visit($property->publicUrl())
        ->assertSee('Simulasi KPR')
        // Defaults: 20% down payment, 15 years, 7.5% per year.
        ->assertSeeIn('[data-testid="mortgage-monthly"]', expectedMonthlyInstallment(800_000_000, 7.5, 15))
        ->assertSee('Rp 200.000.000')
        ->fill('input[name="mortgage_down_payment"]', '30')
        ->fill('input[name="mortgage_tenor"]', '20')
        ->fill('input[name="mortgage_rate"]', '6,25')
        ->assertSeeIn('[data-testid="mortgage-monthly"]', expectedMonthlyInstallment(700_000_000, 6.25, 20))
        ->fill('input[name="mortgage_tenor"]', '40')
        ->assertSee('Isi tenor 1 sampai 30 tahun (bilangan bulat).')
        ->assertAttribute('input[name="mortgage_tenor"]', 'aria-invalid', 'true')
        ->assertNoSmoke();
});

test('rental listings do not offer a KPR simulation', function () {
    $property = Property::factory()->published()->forRent()->create();

    visit($property->publicUrl())
        ->assertSee($property->title)
        ->assertDontSee('Simulasi KPR')
        ->assertNoSmoke();
});

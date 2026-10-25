<?php

namespace Database\Factories;

use App\Enums\AvailabilityStatus;
use App\Enums\PublicationStatus;
use App\Enums\RentPeriod;
use App\Enums\TransactionType;
use App\Models\Location;
use App\Models\Property;
use App\Models\PropertyType;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Property>
 */
class PropertyFactory extends Factory
{
    /**
     * Define the model's default state: an unpublished draft for sale.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $title = Str::title(rtrim(fake()->sentence(4), '.'));

        return [
            'slug' => Str::slug($title).'-'.Str::lower(Str::random(6)),
            'title' => $title,
            'description' => fake()->paragraphs(2, true),
            'property_type_id' => PropertyType::factory(),
            'location_id' => Location::factory(),
            'property_contact_id' => null,
            'transaction_type' => TransactionType::Sale,
            'publication_status' => PublicationStatus::Draft,
            'availability_status' => AvailabilityStatus::Available,
            'price' => fake()->numberBetween(300, 5000) * 1_000_000,
            'rent_period' => null,
            'bedrooms' => fake()->numberBetween(1, 5),
            'bathrooms' => fake()->numberBetween(1, 4),
            'carports' => fake()->numberBetween(0, 2),
            'building_area_m2' => fake()->numberBetween(36, 400),
            'land_area_m2' => fake()->numberBetween(60, 600),
            'construction_year' => fake()->numberBetween(1990, 2025),
            'certificate_type' => null,
            'address' => null,
            'latitude' => null,
            'longitude' => null,
            'is_featured' => false,
            'published_at' => null,
            'archived_at' => null,
        ];
    }

    public function published(): static
    {
        return $this->state(fn (array $attributes) => [
            'publication_status' => PublicationStatus::Published,
            'published_at' => now()->subDay(),
        ]);
    }

    public function archived(): static
    {
        return $this->state(fn (array $attributes) => [
            'publication_status' => PublicationStatus::Archived,
            'published_at' => now()->subMonth(),
            'archived_at' => now()->subDay(),
        ]);
    }

    public function featured(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_featured' => true,
        ]);
    }

    public function forRent(RentPeriod $period = RentPeriod::Yearly): static
    {
        return $this->state(fn (array $attributes) => [
            'transaction_type' => TransactionType::Rent,
            'rent_period' => $period,
            'price' => $period === RentPeriod::Monthly
                ? fake()->numberBetween(2, 50) * 1_000_000
                : fake()->numberBetween(20, 500) * 1_000_000,
        ]);
    }

    public function sold(): static
    {
        return $this->state(fn (array $attributes) => [
            'transaction_type' => TransactionType::Sale,
            'rent_period' => null,
            'availability_status' => AvailabilityStatus::Sold,
        ]);
    }

    public function rented(): static
    {
        return $this->forRent()->state(fn (array $attributes) => [
            'availability_status' => AvailabilityStatus::Rented,
        ]);
    }
}

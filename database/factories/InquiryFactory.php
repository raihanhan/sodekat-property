<?php

namespace Database\Factories;

use App\Enums\InquirySource;
use App\Enums\InquiryStatus;
use App\Models\Inquiry;
use App\Models\Property;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Inquiry>
 */
class InquiryFactory extends Factory
{
    /**
     * Define the model's default state: a general inquiry from the contact page.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'property_id' => null,
            'property_title_snapshot' => null,
            'source' => InquirySource::Contact,
            'name' => fake()->name(),
            'phone' => null,
            'email' => fake()->safeEmail(),
            'message' => fake()->sentence(12),
            'status' => InquiryStatus::New,
            'consented_at' => now(),
            'closed_at' => null,
        ];
    }

    public function forProperty(?Property $property = null): static
    {
        return $this->state(function (array $attributes) use ($property) {
            $property ??= Property::factory()->published()->create();

            return [
                'property_id' => $property->id,
                'property_title_snapshot' => $property->title,
                'source' => InquirySource::Property,
            ];
        });
    }

    public function closed(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => InquiryStatus::Closed,
            'closed_at' => now(),
        ]);
    }
}

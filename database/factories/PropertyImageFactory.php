<?php

namespace Database\Factories;

use App\Models\Property;
use App\Models\PropertyImage;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<PropertyImage>
 */
class PropertyImageFactory extends Factory
{
    /**
     * Define the model's default state. No file is written to disk.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'property_id' => Property::factory(),
            'disk' => 'property_images',
            'path' => fake()->numberBetween(1, 9999).'/'.Str::uuid().'.webp',
            'mime_type' => 'image/webp',
            'size_bytes' => fake()->numberBetween(50_000, 2_000_000),
            'width' => 1600,
            'height' => 1067,
            'alt_text' => null,
            'sort_order' => 0,
            'is_cover' => false,
        ];
    }

    public function cover(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_cover' => true,
        ]);
    }
}

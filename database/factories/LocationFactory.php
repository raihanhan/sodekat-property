<?php

namespace Database\Factories;

use App\Models\Location;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Location>
 */
class LocationFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = Str::title(rtrim(fake()->unique()->sentence(2), '.'));
        $city = fake()->city();

        return [
            'name' => $name,
            'city' => $city,
            'province' => fake()->randomElement(['DKI Jakarta', 'Jawa Barat', 'Banten', 'Jawa Timur', 'Bali']),
            'slug' => Str::slug("{$name} {$city}"),
            'sort_order' => 0,
            'is_active' => true,
        ];
    }
}

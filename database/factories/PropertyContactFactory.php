<?php

namespace Database\Factories;

use App\Models\PropertyContact;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PropertyContact>
 */
class PropertyContactFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'title' => 'Marketing',
            'phone' => null,
            // Obviously fictional number in the 62 country-code format.
            'whatsapp_number' => '620000'.fake()->unique()->numerify('######'),
            'email' => fake()->unique()->safeEmail(),
            'is_active' => true,
        ];
    }
}

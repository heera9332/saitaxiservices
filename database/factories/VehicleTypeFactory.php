<?php

namespace Database\Factories;

use App\Models\VehicleType;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<VehicleType>
 */
class VehicleTypeFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = fake()->unique()->randomElement(['Hatchback', 'Sedan', 'SUV', 'Executive', 'Tempo Traveller', 'Luxury Van']);

        return [
            'name' => $name,
            'slug' => Str::slug($name).'-'.fake()->unique()->numberBetween(100, 999),
            'capacity' => fake()->randomElement([4, 6, 7, 12]),
            'luggage_capacity' => fake()->numberBetween(2, 6),
            'base_fare' => fake()->randomFloat(2, 150, 500),
            'per_km_rate' => fake()->randomFloat(2, 11, 28),
            'description' => fake()->sentence(),
            'features' => ['AC', 'GPS Tracked', 'Clean Interior'],
            'is_active' => true,
            'sort_order' => fake()->numberBetween(1, 10),
        ];
    }
}

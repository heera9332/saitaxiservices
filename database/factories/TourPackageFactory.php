<?php

namespace Database\Factories;

use App\Models\TourPackage;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TourPackage>
 */
class TourPackageFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'title' => fake()->words(4, true).' Tour',
            'duration' => fake()->randomElement(['1 Day', '2 Days / 1 Night', '3 Days / 2 Nights']),
            'location' => fake()->city(),
            'banner_image' => null,
            'featured_image' => null,
        ];
    }
}

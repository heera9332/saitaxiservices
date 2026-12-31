<?php

namespace Database\Factories;

use App\Models\Car;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Car>
 */
class CarFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = fake()->unique()->randomElement([
            'Swift Dzire',
            'Toyota Etios',
            'Maruti Ertiga',
            'Innova Crysta',
            'WagonR Hatchback',
            'Tempo Traveller',
            'Honda Amaze',
            'Kia Carens',
        ]);
        $roundTripRate = fake()->randomFloat(2, 10, 22);

        return [
            'car_name' => $name,
            'slug' => Str::slug($name).'-'.fake()->unique()->numberBetween(10, 999),
            'car_image' => null,
            'passengers' => fake()->randomElement([4, 6, 7, 12]),
            'bags' => fake()->randomElement([2, 3, 4, 6]),
            'ac_type' => 'AC',
            'fuel_type' => fake()->randomElement(['Petrol', 'Diesel', 'CNG']),
            'price_per_km' => $roundTripRate,
            'price_per_km_one_way' => $roundTripRate + 6,
            'price_per_hour' => fake()->randomElement([250, 350, 500]),
            'base_fare' => fake()->randomElement([300, 450, 600]),
            'car_model' => fake()->year(),
            'transmission_type' => fake()->randomElement(['Manual', 'Automatic']),
            'description' => fake()->sentence(10),
            'is_featured' => true,
            'status' => true,
            'sort_order' => fake()->numberBetween(1, 10),
        ];
    }
}

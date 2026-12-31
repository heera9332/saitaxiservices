<?php

namespace Database\Factories;

use App\Enums\DriverStatus;
use App\Models\Driver;
use App\Models\VehicleType;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Driver>
 */
class DriverFactory extends Factory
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
            'phone' => fake()->unique()->numerify('+91 98########'),
            'email' => fake()->safeEmail(),
            'license_number' => fake()->unique()->bothify('MH-##-####-######'),
            'vehicle_type_id' => VehicleType::factory(),
            'vehicle_number' => fake()->bothify('MH ## AB ####'),
            'vehicle_model' => fake()->randomElement(['Swift Dzire', 'Toyota Etios', 'Innova Crysta', 'Ertiga', 'Honda City']),
            'status' => DriverStatus::Available,
            'rating' => fake()->randomFloat(2, 4.5, 5.0),
            'total_trips' => fake()->numberBetween(20, 450),
        ];
    }
}

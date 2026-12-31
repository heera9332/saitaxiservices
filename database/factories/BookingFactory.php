<?php

namespace Database\Factories;

use App\Enums\BookingStatus;
use App\Enums\TripType;
use App\Models\Booking;
use App\Models\VehicleType;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Booking>
 */
class BookingFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $distanceKm = fake()->randomFloat(2, 10, 180);

        return [
            'booking_code' => Booking::generateBookingCode(),
            'customer_name' => fake()->name(),
            'customer_phone' => fake()->numerify('+91 98########'),
            'customer_email' => fake()->safeEmail(),
            'pickup_location' => fake()->streetAddress(),
            'dropoff_location' => fake()->streetAddress(),
            'pickup_at' => fake()->dateTimeBetween('now', '+7 days'),
            'trip_type' => fake()->randomElement(TripType::cases()),
            'vehicle_type_id' => VehicleType::factory(),
            'driver_id' => null,
            'passengers' => fake()->numberBetween(1, 4),
            'distance_km' => $distanceKm,
            'estimated_fare' => round(200 + ($distanceKm * 14), 2),
            'status' => BookingStatus::Pending,
            'notes' => fake()->optional()->sentence(),
        ];
    }
}

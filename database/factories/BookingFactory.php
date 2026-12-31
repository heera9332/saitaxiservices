<?php

namespace Database\Factories;

use App\Enums\BookingStatus;
use App\Enums\PaymentMethod;
use App\Enums\TripType;
use App\Models\Booking;
use App\Models\Car;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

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
        $distance = fake()->randomFloat(2, 12, 180);

        return [
            'booking_no' => 'SAI-'.strtoupper(Str::random(6)),
            'name' => fake()->name(),
            'phone' => fake()->numerify('+91 98########'),
            'email' => fake()->safeEmail(),
            'pickup_location' => fake()->city().' Railway Station',
            'drop_location' => fake()->city().' Airport',
            'ride_date' => now()->addDays(fake()->numberBetween(1, 10))->format('Y-m-d'),
            'ride_time' => fake()->time('H:i'),
            'return_date' => null,
            'return_time' => null,
            'car_id' => Car::factory(),
            'vehicle_type' => 'Sedan',
            'driver_name' => null,
            'driver_phone' => null,
            'trip_type' => TripType::OneWay,
            'note' => null,
            'disability_status' => 'No',
            'disability_note' => null,
            'distance_km' => $distance,
            'duration_hours' => null,
            'total_distance' => $distance,
            'fare' => round($distance * 16),
            'status' => BookingStatus::Pending,
            'payment_method' => PaymentMethod::Cod,
            'payment_status' => 'pending',
        ];
    }
}

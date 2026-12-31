<?php

namespace Database\Factories;

use App\Enums\TourBookingStatus;
use App\Models\TourManagement;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TourManagement>
 */
class TourManagementFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $total = fake()->randomFloat(2, 5000, 35000);
        $advance = round($total * 0.3, 2);

        return [
            'enquiry_date' => now()->format('Y-m-d'),
            'client_name' => fake()->name(),
            'contact_number' => fake()->numerify('+91 98########'),
            'client_city' => fake()->city(),
            'package_details' => '2 Days Temple & Sightseeing Package',
            'trip_start_date' => now()->addDays(5)->format('Y-m-d'),
            'trip_end_date' => now()->addDays(7)->format('Y-m-d'),
            'pickup_location' => 'Railway Station',
            'pickup_time' => '08:00',
            'drop_location' => 'Airport',
            'drop_time' => '18:00',
            'no_of_adults' => fake()->numberBetween(2, 6),
            'car_type' => 'Innova Crysta',
            'car_charges_per_day' => 3500,
            'car_number' => null,
            'driver_name' => null,
            'driver_contact' => null,
            'hotel_room_type' => 'Deluxe',
            'hotel_charges' => 4500,
            'guide_service' => 'No',
            'guide_charges' => 0,
            'advance_payment_received' => $advance,
            'total_balance_amount' => round($total - $advance, 2),
            'first_followup_date' => null,
            'second_followup_date' => null,
            'last_followup_date' => null,
            'review' => null,
            'total_amount' => $total,
            'booking_status' => TourBookingStatus::Pending,
            'remarks' => null,
        ];
    }
}

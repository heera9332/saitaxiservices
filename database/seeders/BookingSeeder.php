<?php

namespace Database\Seeders;

use App\Enums\BookingStatus;
use App\Enums\TripType;
use App\Models\Booking;
use App\Models\Driver;
use App\Models\VehicleType;
use Illuminate\Database\Seeder;

class BookingSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $vehicleTypes = VehicleType::query()->pluck('id', 'slug');
        $drivers = Driver::query()->pluck('id', 'phone');

        $bookings = [
            [
                'booking_code' => 'SAI-100101',
                'customer_name' => 'Ananya Joshi',
                'customer_phone' => '+91 97650 10001',
                'customer_email' => 'ananya@example.com',
                'pickup_location' => 'Pune International Airport, Terminal 1',
                'dropoff_location' => 'Hinjewadi Phase 2, Pune',
                'pickup_at' => now()->addHours(3),
                'trip_type' => TripType::Airport,
                'vehicle_type_id' => $vehicleTypes['sedan'] ?? null,
                'driver_id' => $drivers['+91 98201 11223'] ?? null,
                'passengers' => 2,
                'distance_km' => 28.5,
                'estimated_fare' => 698.00,
                'status' => BookingStatus::Assigned,
                'notes' => 'Flight AI-851 arriving at 2:15 PM',
            ],
            [
                'booking_code' => 'SAI-100102',
                'customer_name' => 'Rohit Mehta',
                'customer_phone' => '+91 97650 10002',
                'customer_email' => 'rohit@example.com',
                'pickup_location' => 'Shirdi Sai Baba Temple Gate 2',
                'dropoff_location' => 'Nashik Railway Station',
                'pickup_at' => now()->addDay(),
                'trip_type' => TripType::OneWay,
                'vehicle_type_id' => $vehicleTypes['suv'] ?? null,
                'driver_id' => null,
                'passengers' => 5,
                'distance_km' => 88.0,
                'estimated_fare' => 2171.00,
                'status' => BookingStatus::Pending,
                'notes' => 'Family trip with elders',
            ],
            [
                'booking_code' => 'SAI-100103',
                'customer_name' => 'Priya Nair',
                'customer_phone' => '+91 97650 10003',
                'customer_email' => 'priya@example.com',
                'pickup_location' => 'Bandra Kurla Complex, Mumbai',
                'dropoff_location' => 'Lonavala Resort Zone',
                'pickup_at' => now()->subDay(),
                'trip_type' => TripType::RoundTrip,
                'vehicle_type_id' => $vehicleTypes['executive-luxury'] ?? null,
                'driver_id' => $drivers['+91 98204 77889'] ?? null,
                'passengers' => 3,
                'distance_km' => 165.0,
                'estimated_fare' => 6179.00,
                'status' => BookingStatus::Completed,
                'notes' => 'Corporate offsite',
            ],
        ];

        foreach ($bookings as $booking) {
            Booking::query()->updateOrCreate(
                ['booking_code' => $booking['booking_code']],
                $booking,
            );
        }
    }
}

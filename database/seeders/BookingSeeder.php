<?php

namespace Database\Seeders;

use App\Enums\BookingStatus;
use App\Enums\PaymentMethod;
use App\Enums\TripType;
use App\Models\Booking;
use App\Models\Car;
use Illuminate\Database\Seeder;

class BookingSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $sedan = Car::query()->where('slug', 'sedan')->first();
        $innova = Car::query()->where('slug', 'innova-crysta')->first();

        $samples = [
            [
                'booking_no' => 'SAI-100001',
                'name' => 'Aarav Verma',
                'phone' => '+91 98111 22334',
                'email' => 'aarav@example.com',
                'pickup_location' => 'New Delhi Airport T3',
                'drop_location' => 'Vrindavan Prem Mandir',
                'ride_date' => now()->addDay()->format('Y-m-d'),
                'ride_time' => '07:30',
                'car_id' => $sedan?->id,
                'vehicle_type' => $sedan?->car_name ?? 'Swift Dzire / Sedan',
                'trip_type' => TripType::OneWay,
                'distance_km' => 160,
                'total_distance' => 160,
                'fare' => 2880,
                'status' => BookingStatus::Pending,
                'payment_method' => PaymentMethod::Cod,
                'payment_status' => 'pending',
            ],
            [
                'booking_no' => 'SAI-100002',
                'name' => 'Meera Nair',
                'phone' => '+91 98222 33445',
                'email' => 'meera@example.com',
                'pickup_location' => 'Mathura Junction',
                'drop_location' => 'Agra Taj Mahal',
                'ride_date' => now()->addDays(2)->format('Y-m-d'),
                'ride_time' => '08:00',
                'return_date' => now()->addDays(2)->format('Y-m-d'),
                'return_time' => '20:00',
                'car_id' => $innova?->id,
                'vehicle_type' => $innova?->car_name ?? 'Innova Crysta',
                'driver_name' => 'Ramesh Kumar',
                'driver_phone' => '+91 99000 11223',
                'trip_type' => TripType::RoundTrip,
                'distance_km' => 60,
                'total_distance' => 120,
                'fare' => 2280,
                'status' => BookingStatus::Confirmed,
                'payment_method' => PaymentMethod::PayNow,
                'payment_status' => 'paid',
            ],
        ];

        foreach ($samples as $sample) {
            Booking::query()->updateOrCreate(['booking_no' => $sample['booking_no']], $sample);
        }
    }
}

<?php

namespace Database\Seeders;

use App\Enums\DriverStatus;
use App\Models\Driver;
use App\Models\VehicleType;
use Illuminate\Database\Seeder;

class DriverSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $vehicleTypes = VehicleType::query()->pluck('id', 'slug');

        $drivers = [
            [
                'name' => 'Rajesh Sharma',
                'phone' => '+91 98201 11223',
                'email' => 'rajesh.sharma@saitaxiservices.local',
                'license_number' => 'MH-12-2018-004521',
                'vehicle_type_id' => $vehicleTypes['sedan'] ?? null,
                'vehicle_number' => 'MH 12 PQ 4521',
                'vehicle_model' => 'Maruti Suzuki Dzire',
                'status' => DriverStatus::Available,
                'rating' => 4.92,
                'total_trips' => 412,
            ],
            [
                'name' => 'Vikram Deshmukh',
                'phone' => '+91 98202 33445',
                'email' => 'vikram.d@saitaxiservices.local',
                'license_number' => 'MH-14-2017-008910',
                'vehicle_type_id' => $vehicleTypes['suv'] ?? null,
                'vehicle_number' => 'MH 14 XY 8910',
                'vehicle_model' => 'Toyota Innova Crysta',
                'status' => DriverStatus::Busy,
                'rating' => 4.88,
                'total_trips' => 365,
            ],
            [
                'name' => 'Suresh Patil',
                'phone' => '+91 98203 55667',
                'email' => 'suresh.p@saitaxiservices.local',
                'license_number' => 'MH-01-2020-003314',
                'vehicle_type_id' => $vehicleTypes['hatchback'] ?? null,
                'vehicle_number' => 'MH 01 AB 3314',
                'vehicle_model' => 'Hyundai Aura',
                'status' => DriverStatus::Available,
                'rating' => 4.79,
                'total_trips' => 198,
            ],
            [
                'name' => 'Mahesh Kulkarni',
                'phone' => '+91 98204 77889',
                'email' => 'mahesh.k@saitaxiservices.local',
                'license_number' => 'MH-02-2016-009876',
                'vehicle_type_id' => $vehicleTypes['executive-luxury'] ?? null,
                'vehicle_number' => 'MH 02 CD 9876',
                'vehicle_model' => 'Toyota Camry Hybrid',
                'status' => DriverStatus::Available,
                'rating' => 4.97,
                'total_trips' => 520,
            ],
        ];

        foreach ($drivers as $driver) {
            Driver::query()->updateOrCreate(
                ['phone' => $driver['phone']],
                $driver,
            );
        }
    }
}

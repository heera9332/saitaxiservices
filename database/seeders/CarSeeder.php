<?php

namespace Database\Seeders;

use App\Models\Car;
use Illuminate\Database\Seeder;

class CarSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $cars = [
            [
                'car_name' => 'WagonR / Hatchback',
                'slug' => 'hatchback',
                'passengers' => 4,
                'bags' => 2,
                'ac_type' => 'AC',
                'fuel_type' => 'CNG / Petrol',
                'price_per_km' => 10.00,
                'price_per_km_one_way' => 15.00,
                'price_per_hour' => 250.00,
                'base_fare' => 300.00,
                'car_model' => '2024',
                'transmission_type' => 'Manual',
                'description' => 'Affordable compact AC cab ideal for solo travelers, couples, and short city trips.',
                'is_featured' => true,
                'status' => true,
                'sort_order' => 1,
            ],
            [
                'car_name' => 'Swift Dzire / Sedan',
                'slug' => 'sedan',
                'passengers' => 4,
                'bags' => 3,
                'ac_type' => 'AC',
                'fuel_type' => 'Diesel / CNG',
                'price_per_km' => 12.00,
                'price_per_km_one_way' => 18.00,
                'price_per_hour' => 320.00,
                'base_fare' => 400.00,
                'car_model' => '2025',
                'transmission_type' => 'Manual',
                'description' => 'Comfortable Dzire / Etios class sedans with extra boot space for airport and outstation rides.',
                'is_featured' => true,
                'status' => true,
                'sort_order' => 2,
            ],
            [
                'car_name' => 'Maruti Ertiga (SUV)',
                'slug' => 'ertiga-suv',
                'passengers' => 6,
                'bags' => 4,
                'ac_type' => 'Dual AC',
                'fuel_type' => 'CNG / Diesel',
                'price_per_km' => 15.00,
                'price_per_km_one_way' => 21.00,
                'price_per_hour' => 420.00,
                'base_fare' => 600.00,
                'car_model' => '2025',
                'transmission_type' => 'Manual',
                'description' => 'Spacious 6-seater family MPV suited for group pilgrimages and weekend getaways.',
                'is_featured' => true,
                'status' => true,
                'sort_order' => 3,
            ],
            [
                'car_name' => 'Innova Crysta',
                'slug' => 'innova-crysta',
                'passengers' => 7,
                'bags' => 5,
                'ac_type' => 'Dual AC',
                'fuel_type' => 'Diesel',
                'price_per_km' => 19.00,
                'price_per_km_one_way' => 25.00,
                'price_per_hour' => 550.00,
                'base_fare' => 900.00,
                'car_model' => '2025',
                'transmission_type' => 'Automatic',
                'description' => 'Premium captain-seat SUV built for long highway comfort, VIP guests, and family tours.',
                'is_featured' => true,
                'status' => true,
                'sort_order' => 4,
            ],
        ];

        foreach ($cars as $car) {
            Car::query()->updateOrCreate(['slug' => $car['slug']], $car);
        }
    }
}

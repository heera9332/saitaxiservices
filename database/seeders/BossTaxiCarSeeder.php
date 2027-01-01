<?php

namespace Database\Seeders;

use App\Models\Car;
use Illuminate\Database\Seeder;

class BossTaxiCarSeeder extends Seeder
{
    public function run(): void
    {
        $cars = [
            [
                'car_name' => 'Maruti Suzuki Dzire',
                'slug' => 'maruti-suzuki-dzire',
                'car_model' => 'Prime Sedan (2024)',
                'transmission_type' => 'Manual',
                'passengers' => 4,
                'bags' => 2,
                'ac_type' => 'Dual Chilled AC',
                'fuel_type' => 'CNG / Petrol',
                'price_per_km' => '12.00',
                'price_per_km_one_way' => '18.00',
                'price_per_hour' => '250.00',
                'base_fare' => '300.00',
                'description' => 'Comfortable and fuel-efficient sedan ideal for city rides and outstation trips up to 4 passengers.',
                'is_featured' => 1,
                'status' => 1,
                'sort_order' => 1,
            ],
            [
                'car_name' => 'Maruti Suzuki Ertiga',
                'slug' => 'maruti-suzuki-ertiga',
                'car_model' => 'Comfort MPV (2024)',
                'transmission_type' => 'Manual',
                'passengers' => 6,
                'bags' => 3,
                'ac_type' => 'Roof Blower AC',
                'fuel_type' => 'Smart Hybrid Petrol',
                'price_per_km' => '15.00',
                'price_per_km_one_way' => '21.00',
                'price_per_hour' => '350.00',
                'base_fare' => '450.00',
                'description' => 'Spacious 6-seater MPV with flexible luggage room, perfect for families and small group excursions.',
                'is_featured' => 1,
                'status' => 1,
                'sort_order' => 2,
            ],
            [
                'car_name' => 'Toyota Innova Crysta',
                'slug' => 'toyota-innova-crysta',
                'car_model' => 'Luxury SUV (2025)',
                'transmission_type' => 'Automatic / Manual',
                'passengers' => 7,
                'bags' => 4,
                'ac_type' => 'Multi-Zone Climate Control',
                'fuel_type' => 'Diesel CRDi',
                'price_per_km' => '19.00',
                'price_per_km_one_way' => '25.00',
                'price_per_hour' => '450.00',
                'base_fare' => '600.00',
                'description' => 'Flagship comfort with captain seats, unmatched highway stability, and premium audio for long-distance highway travel.',
                'is_featured' => 1,
                'status' => 1,
                'sort_order' => 3,
            ],
            [
                'car_name' => 'Force Urbania Executive',
                'slug' => 'force-urbania-executive',
                'car_model' => 'Luxury Minivan (2025)',
                'transmission_type' => 'Manual',
                'passengers' => 12,
                'bags' => 8,
                'ac_type' => 'Panoramic Roof AC',
                'fuel_type' => 'Diesel',
                'price_per_km' => '26.00',
                'price_per_km_one_way' => '32.00',
                'price_per_hour' => '700.00',
                'base_fare' => '1000.00',
                'description' => 'Ultra-spacious executive van with reclining pushback seats, individual USB charging, and ample luggage space for corporate and pilgrimage groups.',
                'is_featured' => 0,
                'status' => 1,
                'sort_order' => 4,
            ],
        ];

        foreach ($cars as $car) {
            Car::query()->firstOrCreate(['slug' => $car['slug']], $car);
        }
    }
}

<?php

namespace Database\Seeders;

use App\Models\VehicleType;
use Illuminate\Database\Seeder;

class VehicleTypeSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $vehicles = [
            [
                'name' => 'Hatchback',
                'slug' => 'hatchback',
                'capacity' => 4,
                'luggage_capacity' => 2,
                'base_fare' => 199.00,
                'per_km_rate' => 11.00,
                'description' => 'Budget-friendly city rides and quick airport transfers for solo travelers or couples.',
                'features' => ['Air Conditioned', '2 Bags', 'GPS Tracked', 'Compact & Nimble'],
                'is_active' => true,
                'sort_order' => 1,
            ],
            [
                'name' => 'Sedan',
                'slug' => 'sedan',
                'capacity' => 4,
                'luggage_capacity' => 3,
                'base_fare' => 299.00,
                'per_km_rate' => 14.00,
                'description' => 'Comfortable Dzire / Etios class sedans ideal for business commutes and highway trips.',
                'features' => ['Air Conditioned', '3 Bags', 'Extra Legroom', 'USB Charging'],
                'is_active' => true,
                'sort_order' => 2,
            ],
            [
                'name' => 'SUV',
                'slug' => 'suv',
                'capacity' => 6,
                'luggage_capacity' => 5,
                'base_fare' => 499.00,
                'per_km_rate' => 19.00,
                'description' => 'Spacious Innova / Ertiga class SUVs built for family vacations and outstation travel.',
                'features' => ['Dual AC', '5 Bags', 'Captain Seats', 'Roof Carrier'],
                'is_active' => true,
                'sort_order' => 3,
            ],
            [
                'name' => 'Executive Luxury',
                'slug' => 'executive-luxury',
                'capacity' => 4,
                'luggage_capacity' => 3,
                'base_fare' => 899.00,
                'per_km_rate' => 32.00,
                'description' => 'Premium chauffeur-driven sedans for corporate guests, weddings, and VIP airport pickups.',
                'features' => ['Chauffeur Suit', 'Bottled Water', 'Wi-Fi Ready', 'Meet & Greet'],
                'is_active' => true,
                'sort_order' => 4,
            ],
        ];

        foreach ($vehicles as $vehicle) {
            VehicleType::query()->updateOrCreate(
                ['slug' => $vehicle['slug']],
                $vehicle,
            );
        }
    }
}

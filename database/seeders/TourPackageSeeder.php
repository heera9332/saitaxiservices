<?php

namespace Database\Seeders;

use App\Models\TourPackage;
use Illuminate\Database\Seeder;

class TourPackageSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $package = TourPackage::query()->firstOrCreate(
            ['title' => 'Mathura Vrindavan Same Day Tour'],
            [
                'duration' => '1 Day',
                'location' => 'Mathura & Vrindavan',
            ],
        );

        if ($package->itineraries()->count() === 0) {
            $package->itineraries()->createMany([
                [
                    'day_number' => 1,
                    'title' => 'Temple Darshan & Evening Aarti',
                    'description' => 'Visit Shri Krishna Janmabhoomi, Dwarkadhish Temple, Banke Bihari Temple, ISKCON, and Prem Mandir light show.',
                ],
            ]);
        }

        if ($package->inclusions()->count() === 0) {
            $package->inclusions()->createMany([
                ['item' => 'Private AC cab with experienced chauffeur'],
                ['item' => 'Pickup & drop from railway station or hotel'],
                ['item' => 'Fuel & driver allowance'],
            ]);
        }

        if ($package->exclusions()->count() === 0) {
            $package->exclusions()->createMany([
                ['item' => 'Monument entry tickets & guide charges'],
                ['item' => 'Meals and personal expenses'],
            ]);
        }
    }
}

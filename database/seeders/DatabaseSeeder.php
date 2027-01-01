<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use App\Support\ThemeSettings;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        User::query()->updateOrCreate(
            ['email' => 'admin@saitaxiservices.local'],
            [
                'name' => 'Sai Taxi Admin',
                'password' => 'password',
                'role' => UserRole::Admin,
                'phone' => '+91 98000 00000',
            ],
        );

        ThemeSettings::save('admin', ThemeSettings::defaultFor('admin'));
        ThemeSettings::save('website', ThemeSettings::defaultFor('website'));

        $this->call([
            CarSeeder::class,
            BossTaxiCarSeeder::class,
            BookingSeeder::class,
            TourPackageSeeder::class,
            CategorySeeder::class,
            PostSeeder::class,
        ]);
    }
}

<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Booking;
use App\Models\Car;
use App\Models\TourManagement;
use App\Models\User;
use Database\Seeders\BossTaxiCarSeeder;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class AdminListingsTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_importing_the_boss_taxi_fleet_preserves_existing_cars_and_local_edits(): void
    {
        $existing = Car::factory()->create(['car_name' => 'Local taxi', 'slug' => 'local-taxi']);
        $this->seed(BossTaxiCarSeeder::class);
        $dzire = Car::query()->where('slug', 'maruti-suzuki-dzire')->sole();
        $this->assertSame(18.0, $dzire->oneWayRate());
        $dzire->update(['price_per_km_one_way' => 24]);

        $this->seed(BossTaxiCarSeeder::class);

        $this->assertDatabaseCount('cars', 5);
        $this->assertSame('Local taxi', $existing->refresh()->car_name);
        $this->assertSame(24.0, $dzire->refresh()->oneWayRate());
        $this->withoutVite()->get(route('home'))->assertOk()
            ->assertSee('Maruti Suzuki Ertiga')->assertSee('Toyota Innova Crysta')
            ->assertSee('Force Urbania Executive')->assertSee('One-way ₹24/km')
            ->assertSee('data-select-car="'.$dzire->id.'"', false);
    }

    public function test_car_search_filters_before_paginating_in_fleet_order(): void
    {
        Car::factory()->create(['car_name' => 'Sedan', 'sort_order' => 1]);
        Car::factory()->create(['car_name' => 'Van A', 'sort_order' => 2]);
        Car::factory()->create(['car_name' => 'Van B', 'sort_order' => 3]);

        $this->assertSecondMatch('cars', 'Van', 'car_name', 'Van B');
    }

    public function test_booking_search_paginates_newest_first_even_for_identical_timestamps(): void
    {
        $this->freezeTime();
        Booking::factory()->create(['name' => 'Patel A']);
        Booking::factory()->create(['name' => 'Patel B']);
        Booking::factory()->create(['name' => 'Singh']);

        $this->assertSecondMatch('bookings', 'Patel', 'name', 'Patel A');
    }

    public function test_enquiry_search_paginates_matching_packages(): void
    {
        $this->freezeTime();
        TourManagement::factory()->create(['package_details' => 'Coastal weekend']);
        TourManagement::factory()->create(['package_details' => 'Coastal day trip']);
        TourManagement::factory()->create(['package_details' => 'Mountain trip']);

        $this->assertSecondMatch('tour-management', 'Coastal', 'package_details', 'Coastal weekend');
    }

    private function assertSecondMatch(string $listing, string $search, string $field, string $expected): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);

        $this->actingAs($admin)->getJson(route("api.admin.{$listing}.index", [
            'search' => $search,
            'per_page' => 1,
            'page' => 2,
        ]))->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath("data.0.{$field}", $expected)
            ->assertJsonPath('meta.current_page', 2)
            ->assertJsonPath('meta.total', 2)
            ->assertJsonPath('meta.last_page', 2);
    }
}

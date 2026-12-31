<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Car;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class TaxiWorkflowTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_guest_dashboard_returns_401(): void
    {
        $this->getJson(route('api.admin.dashboard'))->assertUnauthorized();
    }

    public function test_customer_theme_change_returns_403(): void
    {
        $customer = User::factory()->create(['role' => UserRole::Customer]);

        $this->actingAs($customer)->putJson(route('api.admin.theme.update', 'website'), ['mode' => 'dark'])
            ->assertForbidden();

        $this->assertDatabaseCount('settings', 0);
    }

    public function test_staff_can_save_independent_palettes_for_each_page(): void
    {
        $this->withoutVite();
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $token = $this->postJson(route('api.admin.login'), ['email' => $admin->email, 'password' => 'password'])
            ->assertOk()->json('token');

        foreach (['admin' => '#123abc', 'website' => '#456def'] as $scope => $color) {
            $this->withToken($token)->putJson(route('api.admin.theme.update', $scope), [
                'light' => ['--primary' => $color],
            ])->assertOk()->assertJsonPath('theme.light.--primary', $color);
        }

        $this->get(route('admin'))->assertOk()->assertSee('--primary: #123abc')->assertDontSee('#456def');
        $this->get(route('home'))->assertOk()->assertSee('--primary: #456def')->assertDontSee('#123abc');
    }

    public function test_public_booking_tracks_dispatcher_assignment_and_server_calculated_fare(): void
    {
        $car = Car::factory()->create(['base_fare' => 100, 'price_per_km_one_way' => 22]);
        $dispatcher = User::factory()->create(['role' => UserRole::Dispatcher]);

        $booking = $this->postJson(route('api.public.bookings.store'), [
            'name' => 'Asha',
            'phone' => '9876543210',
            'pickup_location' => 'Station',
            'drop_location' => 'Airport',
            'ride_date' => now()->addDay()->toDateString(),
            'trip_type' => 'one_way',
            'car_id' => $car->id,
            'payment_method' => 'cod',
            'distance_km' => 10,
            'fare' => 1,
        ])->assertCreated()->assertJsonPath('data.fare', 220)
            ->assertJsonPath('data.status', 'pending')->json('data');

        $this->actingAs($dispatcher)->patchJson(route('api.admin.bookings.update', $booking['id']), [
            'driver_name' => 'Dev', 'driver_phone' => '9876543211', 'status' => 'confirmed',
        ])->assertOk()->assertJsonPath('data.status', 'confirmed');

        $this->getJson(route('api.public.bookings.track', $booking['booking_no']))
            ->assertOk()->assertJsonPath('data.driver_name', 'Dev')
            ->assertJsonMissingPath('data.phone');
    }
}

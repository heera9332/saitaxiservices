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

    public function test_booking_form_lists_three_trip_tabs_with_round_trip_selected(): void
    {
        $html = $this->withoutVite()->get(route('home'))->assertOk()->getContent();
        $document = new \DOMDocument;
        $document->loadHTML($html, LIBXML_NOERROR | LIBXML_NOWARNING);
        $xpath = new \DOMXPath($document);
        $tabs = $xpath->query('//form[@id="booking-form"]//*[@role="tablist"]/*[@role="tab"]');

        $this->assertSame(['Local', 'One Way', 'Round Trip'], array_map(
            static fn (\DOMElement $tab): string => trim($tab->textContent),
            iterator_to_array($tabs),
        ));
        $this->assertSame('true', $tabs->item(2)->getAttribute('aria-selected'));
    }

    public function test_booking_form_uses_the_configured_maps_browser_key(): void
    {
        config(['services.google_maps.browser_key' => 'test-maps-key']);

        $this->withoutVite()->get(route('home'))->assertOk()
            ->assertSee('data-maps-key="test-maps-key"', false);
    }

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

    public function test_admin_can_manually_confirm_a_booking_with_a_server_calculated_fare(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $car = Car::factory()->create(['status' => true, 'base_fare' => 300, 'price_per_km' => 12]);
        $day = now('Asia/Kolkata')->addDay()->toDateString();

        $booking = $this->actingAs($admin)->postJson(route('api.admin.bookings.store'), [
            'name' => 'Anita', 'phone' => '9876543210',
            'pickup_location' => 'Airport', 'drop_location' => 'Station',
            'ride_date' => $day, 'ride_time' => '09:00',
            'return_date' => $day, 'return_time' => '17:00',
            'trip_type' => 'round_trip', 'car_id' => $car->id, 'distance_km' => 50,
            'payment_method' => 'pay_now', 'payment_status' => 'paid', 'fare' => 1,
        ])->assertCreated()->assertJsonPath('data.fare', 1200)
            ->assertJsonPath('data.status', 'confirmed')->assertJsonPath('data.payment_status', 'pending')
            ->assertJsonPath('data.vehicle_type', $car->car_name)->json('data');

        $this->assertNotEmpty($booking['booking_no']);
        $this->assertDatabaseHas('bookings', [
            'booking_no' => $booking['booking_no'], 'car_id' => $car->id,
            'total_distance' => 100, 'payment_method' => 'pay_now', 'status' => 'confirmed',
        ]);
    }

    public function test_public_booking_tracks_dispatcher_assignment_and_server_calculated_fare(): void
    {
        $car = Car::factory()->create(['status' => true, 'base_fare' => 100, 'price_per_km_one_way' => 22]);
        $dispatcher = User::factory()->create(['role' => UserRole::Dispatcher]);

        $booking = $this->postJson(route('api.public.bookings.store'), [
            'name' => 'Asha',
            'phone' => '9876543210',
            'pickup_location' => 'Station',
            'drop_location' => 'Airport',
            'ride_date' => now('Asia/Kolkata')->addDay()->toDateString(),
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

    public function test_round_trip_returns_422_for_early_return_and_bills_both_legs_on_success(): void
    {
        $car = Car::factory()->create(['status' => true, 'base_fare' => 100, 'price_per_km' => 12]);
        $day = now('Asia/Kolkata')->addDay()->toDateString();
        $trip = [
            'name' => 'Mira', 'phone' => '9876543210', 'email' => 'mira@example.com',
            'pickup_location' => 'Mathura', 'drop_location' => 'Agra',
            'trip_type' => 'round_trip', 'car_id' => $car->id, 'distance_km' => 50,
            'ride_date' => $day, 'ride_time' => '08:00', 'return_date' => $day,
        ];

        $this->postJson(route('api.public.bookings.store'), $trip + ['return_time' => '07:30'])
            ->assertUnprocessable()->assertJsonValidationErrors(['return_time']);
        $this->assertDatabaseCount('bookings', 0);

        $this->postJson(route('api.public.bookings.store'), $trip + ['return_time' => '18:30'])
            ->assertCreated()->assertJsonPath('data.fare', 1200);
        $this->assertDatabaseHas('bookings', ['car_id' => $car->id, 'total_distance' => 100, 'fare' => 1200]);
    }

    public function test_local_booking_returns_422_without_hours_and_discards_unrelated_trip_fields(): void
    {
        $car = Car::factory()->create(['status' => true, 'price_per_hour' => 250, 'base_fare' => 300]);
        $trip = [
            'name' => 'Mira', 'phone' => '9876543210', 'email' => 'mira@example.com',
            'pickup_location' => 'Station', 'drop_location' => 'Hotel',
            'ride_date' => now('Asia/Kolkata')->addDay()->toDateString(), 'ride_time' => '09:00',
            'trip_type' => 'local', 'car_id' => $car->id, 'distance_km' => 100,
            'disability_status' => 'No', 'disability_note' => 'Discard this',
        ];

        $this->postJson(route('api.public.bookings.store'), $trip)
            ->assertUnprocessable()->assertJsonValidationErrors(['duration_hours']);

        $this->postJson(route('api.public.bookings.store'), $trip + ['duration_hours' => 4.5])
            ->assertCreated()->assertJsonPath('data.fare', 1125);
        $this->assertDatabaseHas('bookings', ['duration_hours' => 4.5, 'distance_km' => null, 'disability_note' => null]);
    }

    public function test_public_booking_returns_422_for_past_pickup_and_inactive_car(): void
    {
        $car = Car::factory()->create(['status' => false]);
        $this->postJson(route('api.public.bookings.store'), [
            'name' => 'Mira', 'phone' => '9876543210', 'email' => 'mira@example.com',
            'pickup_location' => 'Station', 'drop_location' => 'Hotel',
            'ride_date' => now('Asia/Kolkata')->subDay()->toDateString(), 'ride_time' => '09:00',
            'trip_type' => 'one_way', 'car_id' => $car->id, 'distance_km' => 25,
        ])->assertUnprocessable()->assertJsonValidationErrors(['ride_date', 'car_id']);

        $this->assertDatabaseCount('bookings', 0);
    }

    public function test_admin_booking_options_and_assignment_use_customer_and_driver_users(): void
    {
        $dispatcher = User::factory()->create(['role' => UserRole::Dispatcher]);
        $customer = User::factory()->create(['role' => UserRole::Customer, 'name' => 'Karan Mehta', 'phone' => '9999911111']);
        $driver = User::factory()->create(['role' => UserRole::Driver, 'name' => 'Suresh Yadav', 'phone' => '8888822222']);
        $car = Car::factory()->create(['status' => true, 'base_fare' => 500, 'price_per_km_one_way' => 20]);

        $this->getJson(route('api.admin.bookings.options'))->assertUnauthorized();
        $this->actingAs($customer)->getJson(route('api.admin.bookings.options'))->assertForbidden();

        $this->actingAs($dispatcher)
            ->getJson(route('api.admin.bookings.options'))
            ->assertOk()
            ->assertJsonCount(1, 'customers')
            ->assertJsonPath('customers.0.id', $customer->id)
            ->assertJsonCount(1, 'drivers')
            ->assertJsonPath('drivers.0.id', $driver->id);

        // Wrong role IDs are rejected
        $this->postJson(route('api.admin.bookings.store'), [
            'customer_id' => $driver->id,
            'driver_id' => $customer->id,
            'pickup_location' => 'Station',
            'drop_location' => 'Hotel',
            'ride_date' => now('Asia/Kolkata')->addDay()->toDateString(),
            'trip_type' => 'one_way',
            'car_id' => $car->id,
            'distance_km' => 20,
        ])->assertUnprocessable()->assertJsonValidationErrors(['customer_id', 'driver_id']);

        $booking = $this->postJson(route('api.admin.bookings.store'), [
            'customer_id' => $customer->id,
            'pickup_location' => 'Station',
            'drop_location' => 'Hotel',
            'ride_date' => now('Asia/Kolkata')->addDay()->toDateString(),
            'trip_type' => 'one_way',
            'car_id' => $car->id,
            'distance_km' => 20,
        ])->assertCreated()
            ->assertJsonPath('data.customer_id', $customer->id)
            ->assertJsonPath('data.name', 'Karan Mehta')
            ->assertJsonPath('data.phone', '9999911111')
            ->assertJsonPath('data.driver_id', null)
            ->json('data');

        $this->patchJson(route('api.admin.bookings.update', $booking['id']), [
            'driver_id' => $driver->id,
        ])->assertOk()
            ->assertJsonPath('data.driver_id', $driver->id)
            ->assertJsonPath('data.driver_name', 'Suresh Yadav')
            ->assertJsonPath('data.driver_phone', '8888822222');

        $this->patchJson(route('api.admin.bookings.update', $booking['id']), [
            'driver_id' => null,
        ])->assertOk()
            ->assertJsonPath('data.driver_id', null)
            ->assertJsonPath('data.driver_name', null)
            ->assertJsonPath('data.driver_phone', null);
    }
}

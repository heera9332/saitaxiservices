<?php

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Enums\OrderPaymentStatus;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\UserRole;
use App\Models\Booking;
use App\Models\Car;
use App\Models\Order;
use App\Models\User;
use App\Support\PaymentSettings;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class CheckoutAndOrdersTest extends TestCase
{
    use LazilyRefreshDatabase;

    /**
     * @return array<string, mixed>
     */
    private function billingPayload(array $overrides = []): array
    {
        return [
            'first_name' => 'Rahul',
            'last_name' => 'Sharma',
            'email' => 'rahul@example.com',
            'phone' => '+91 98765 43210',
            'address_1' => '12 MG Road',
            'city' => 'Mathura',
            'state' => 'UP',
            'postcode' => '281001',
            'country' => 'IN',
            ...$overrides,
        ];
    }

    public function test_cod_checkout_creates_woocommerce_style_order_records_and_ignores_client_amount(): void
    {
        $this->withoutVite();
        $booking = Booking::factory()->create([
            'fare' => 2450.00,
            'vehicle_type' => 'Innova Crysta',
            'status' => BookingStatus::Pending,
        ]);

        $this->get(route('checkout.show', ['booking' => $booking->booking_no]))
            ->assertOk()
            ->assertSee($booking->booking_no)
            ->assertSee('Cash on Delivery');

        $response = $this->postJson(route('api.public.checkout.store'), [
            'booking_no' => $booking->booking_no,
            'payment_method' => 'cod',
            'total_amount' => 1.00,
            'customer_note' => 'Please call on arrival.',
            'billing' => $this->billingPayload(),
        ])->assertCreated();

        $orderNumber = $response->json('data.order_number');
        $orderKey = $response->json('data.order_key');
        $this->assertSame('on-hold', $response->json('data.status'));
        $this->assertSame('pending', $response->json('data.payment_status'));
        $this->assertSame(2450.0, (float) $response->json('data.total_amount'));

        $order = Order::query()->where('order_number', $orderNumber)->firstOrFail();
        $this->assertDatabaseHas('order_addresses', [
            'order_id' => $order->id,
            'address_type' => 'billing',
            'email' => 'rahul@example.com',
            'city' => 'Mathura',
        ]);
        $this->assertDatabaseHas('order_items', [
            'order_id' => $order->id,
            'item_type' => 'line_item',
            'reference_type' => 'booking',
            'reference_id' => $booking->id,
            'total' => 2450.00,
        ]);
        $this->assertDatabaseHas('order_item_meta', [
            'meta_key' => '_booking_no',
            'meta_value' => $booking->booking_no,
        ]);
        $this->assertDatabaseHas('order_meta', [
            'order_id' => $order->id,
            'meta_key' => '_booking_no',
            'meta_value' => $booking->booking_no,
        ]);
        $this->assertDatabaseHas('order_notes', [
            'order_id' => $order->id,
            'is_customer_note' => true,
        ]);

        // Order received page requires matching order_key
        $this->get(route('checkout.received', ['orderNumber' => $orderNumber]))->assertNotFound();
        $this->get(route('checkout.received', ['orderNumber' => $orderNumber, 'key' => 'wrong']))->assertNotFound();
        $this->get(route('checkout.received', ['orderNumber' => $orderNumber, 'key' => $orderKey]))
            ->assertOk()
            ->assertSee($orderNumber)
            ->assertSee('On hold');
    }

    public function test_razorpay_checkout_verifies_signature_and_marks_order_and_booking_paid(): void
    {
        Http::preventStrayRequests();
        PaymentSettings::save([
            'currency' => 'INR',
            'cod' => ['enabled' => true, 'title' => 'Cash on Delivery', 'description' => 'Pay driver.'],
            'razorpay' => [
                'enabled' => true,
                'title' => 'Razorpay',
                'description' => 'Pay online.',
                'key_id' => 'rzp_test_12345',
                'key_secret' => 'test_secret_67890',
                'webhook_secret' => 'whsec_test',
                'sandbox' => true,
            ],
        ]);

        Http::fake([
            'https://api.razorpay.com/v1/orders' => Http::response([
                'id' => 'order_RzpTest001',
                'amount' => 150000,
                'currency' => 'INR',
            ]),
        ]);

        $booking = Booking::factory()->create(['fare' => 1500.00, 'status' => BookingStatus::Pending]);

        $create = $this->postJson(route('api.public.checkout.store'), [
            'booking_no' => $booking->booking_no,
            'payment_method' => 'razorpay',
            'billing' => $this->billingPayload(),
        ])->assertCreated()
            ->assertJsonPath('data.status', 'pending')
            ->assertJsonPath('razorpay.order_id', 'order_RzpTest001')
            ->assertJsonPath('razorpay.amount', 150000);

        $orderNumber = $create->json('data.order_number');
        $orderKey = $create->json('data.order_key');

        // Tampered signature must fail
        $this->postJson(route('api.public.checkout.razorpay.verify'), [
            'order_number' => $orderNumber,
            'order_key' => $orderKey,
            'razorpay_order_id' => 'order_RzpTest001',
            'razorpay_payment_id' => 'pay_Fake001',
            'razorpay_signature' => 'invalid_signature',
        ])->assertUnprocessable();

        $this->assertDatabaseHas('orders', [
            'order_number' => $orderNumber,
            'payment_status' => OrderPaymentStatus::Failed->value,
        ]);

        // Valid HMAC signature marks order processing/paid and confirms booking
        $paymentId = 'pay_Valid001';
        $validSignature = hash_hmac('sha256', 'order_RzpTest001|'.$paymentId, 'test_secret_67890');

        $this->postJson(route('api.public.checkout.razorpay.verify'), [
            'order_number' => $orderNumber,
            'order_key' => $orderKey,
            'razorpay_order_id' => 'order_RzpTest001',
            'razorpay_payment_id' => $paymentId,
            'razorpay_signature' => $validSignature,
        ])->assertOk()
            ->assertJsonPath('data.status', 'processing')
            ->assertJsonPath('data.payment_status', 'paid')
            ->assertJsonPath('data.transaction_id', $paymentId);

        $booking->refresh();
        $this->assertSame('paid', $booking->payment_status);
        $this->assertSame(BookingStatus::Confirmed, $booking->status);

        // Cannot place another order for an already-paid booking
        $this->postJson(route('api.public.checkout.store'), [
            'booking_no' => $booking->booking_no,
            'payment_method' => 'cod',
            'billing' => $this->billingPayload(),
        ])->assertStatus(409);
    }

    public function test_razorpay_webhook_verifies_signature_and_captures_payment_idempotently(): void
    {
        PaymentSettings::save([
            'currency' => 'INR',
            'cod' => ['enabled' => true, 'title' => 'COD', 'description' => ''],
            'razorpay' => [
                'enabled' => true,
                'title' => 'Razorpay',
                'description' => '',
                'key_id' => 'rzp_test_key',
                'key_secret' => 'rzp_test_secret',
                'webhook_secret' => 'whsec_secret_123',
                'sandbox' => true,
            ],
        ]);

        $booking = Booking::factory()->create(['fare' => 900.00, 'status' => BookingStatus::Pending]);
        $order = Order::factory()->create([
            'booking_id' => $booking->id,
            'payment_method' => PaymentMethod::Razorpay,
            'payment_method_title' => 'Razorpay',
            'status' => OrderStatus::Pending,
            'payment_status' => OrderPaymentStatus::Pending,
            'total_amount' => 900.00,
        ]);
        $order->setMeta('_razorpay_order_id', 'order_Webhook01');

        $payload = json_encode([
            'event' => 'payment.captured',
            'payload' => [
                'payment' => [
                    'entity' => [
                        'id' => 'pay_Webhook01',
                        'order_id' => 'order_Webhook01',
                    ],
                ],
            ],
        ], JSON_THROW_ON_ERROR);

        $this->call('POST', route('api.public.webhooks.razorpay'), [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_RAZORPAY_SIGNATURE' => 'bad-sig',
        ], $payload)->assertForbidden();

        $signature = hash_hmac('sha256', $payload, 'whsec_secret_123');
        $this->call('POST', route('api.public.webhooks.razorpay'), [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_RAZORPAY_SIGNATURE' => $signature,
        ], $payload)->assertOk();

        // Replay must remain idempotent
        $this->call('POST', route('api.public.webhooks.razorpay'), [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_RAZORPAY_SIGNATURE' => $signature,
        ], $payload)->assertOk();

        $order->refresh();
        $booking->refresh();
        $this->assertSame(OrderStatus::Processing, $order->status);
        $this->assertSame(OrderPaymentStatus::Paid, $order->payment_status);
        $this->assertSame('pay_Webhook01', $order->transaction_id);
        $this->assertSame(BookingStatus::Confirmed, $booking->status);
    }

    public function test_disabled_payment_method_is_rejected_on_checkout(): void
    {
        PaymentSettings::save([
            'currency' => 'INR',
            'cod' => ['enabled' => false, 'title' => 'COD', 'description' => ''],
            'razorpay' => [
                'enabled' => false,
                'title' => 'Razorpay',
                'description' => '',
                'key_id' => '',
                'key_secret' => '',
                'webhook_secret' => '',
                'sandbox' => true,
            ],
        ]);

        $booking = Booking::factory()->create(['fare' => 750.00]);

        $this->postJson(route('api.public.checkout.store'), [
            'booking_no' => $booking->booking_no,
            'payment_method' => 'cod',
            'billing' => $this->billingPayload(),
        ])->assertUnprocessable()->assertJsonValidationErrors('payment_method');

        $this->postJson(route('api.public.checkout.store'), [
            'booking_no' => $booking->booking_no,
            'payment_method' => 'razorpay',
            'billing' => $this->billingPayload(),
        ])->assertUnprocessable()->assertJsonValidationErrors('payment_method');
    }

    public function test_admin_can_manage_orders_notes_and_masked_payment_settings(): void
    {
        $this->getJson(route('api.admin.orders.index'))->assertUnauthorized();
        $this->getJson(route('api.admin.payments.show'))->assertUnauthorized();

        $customer = User::factory()->create(['role' => UserRole::Customer]);
        $this->actingAs($customer)->getJson(route('api.admin.orders.index'))->assertForbidden();
        $this->actingAs($customer)->putJson(route('api.admin.payments.update'), [])->assertForbidden();

        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $this->actingAs($admin)
            ->putJson(route('api.admin.payments.update'), [
                'currency' => 'INR',
                'cod' => ['enabled' => true, 'title' => 'Pay Driver', 'description' => 'Cash on pickup.'],
                'razorpay' => [
                    'enabled' => true,
                    'title' => 'Razorpay UPI/Card',
                    'description' => 'Instant payment.',
                    'key_id' => 'rzp_test_abc',
                    'key_secret' => 'super_secret_xyz',
                    'webhook_secret' => 'whsec_abc',
                    'sandbox' => true,
                ],
            ])
            ->assertOk()
            ->assertJsonPath('razorpay.key_id', 'rzp_test_abc')
            ->assertJsonPath('razorpay.has_key_secret', true)
            ->assertJsonPath('razorpay.has_webhook_secret', true)
            ->assertJsonMissing(['key_secret' => 'super_secret_xyz'])
            ->assertJsonMissing(['webhook_secret' => 'whsec_abc']);

        // Updating without re-entering secrets keeps existing secrets
        $this->putJson(route('api.admin.payments.update'), [
            'currency' => 'INR',
            'cod' => ['enabled' => true, 'title' => 'Pay Driver', 'description' => 'Cash on pickup.'],
            'razorpay' => [
                'enabled' => true,
                'title' => 'Razorpay Updated',
                'description' => 'Instant payment.',
                'key_id' => 'rzp_test_abc',
                'key_secret' => '',
                'webhook_secret' => '',
                'sandbox' => false,
            ],
        ])->assertOk()->assertJsonPath('razorpay.has_key_secret', true);

        $this->assertSame('super_secret_xyz', PaymentSettings::get()['razorpay']['key_secret']);

        $order = Order::factory()->create([
            'status' => OrderStatus::OnHold,
            'payment_status' => OrderPaymentStatus::Pending,
        ]);

        $this->getJson(route('api.admin.orders.index'))->assertOk()->assertJsonPath('meta.total', 1);
        $this->getJson(route('api.admin.orders.show', $order))->assertOk()->assertJsonPath('data.id', $order->id);

        $this->patchJson(route('api.admin.orders.update', $order), [
            'status' => 'completed',
            'payment_status' => 'paid',
        ])->assertOk()
            ->assertJsonPath('data.status', 'completed')
            ->assertJsonPath('data.payment_status', 'paid');

        $this->assertNotNull($order->fresh()->date_completed_at);
        $this->assertNotNull($order->fresh()->date_paid_at);

        $this->postJson(route('api.admin.orders.notes.store', $order), [
            'content' => 'Confirmed driver dispatch.',
            'is_customer_note' => true,
        ])->assertCreated()->assertJsonPath('data.is_customer_note', true);

        $this->deleteJson(route('api.admin.orders.destroy', $order))->assertNoContent();
        $this->assertDatabaseMissing('orders', ['id' => $order->id]);
    }

    public function test_home_keeps_only_step_one_and_direct_trip_checkout_creates_booking_and_order(): void
    {
        $this->withoutVite();
        $car = Car::factory()->create(['status' => true, 'base_fare' => 500, 'price_per_km_one_way' => 20]);

        $this->get(route('home'))
            ->assertOk()
            ->assertDontSee('id="trip-review"', false)
            ->assertDontSee('name="phone"', false)
            ->assertDontSee('name="email"', false)
            ->assertSee('Continue to Checkout');

        $rideDate = now('Asia/Kolkata')->addDay()->toDateString();

        $this->get(route('checkout.show', [
            'trip_type' => 'one_way',
            'pickup_location' => 'Delhi Airport',
            'drop_location' => 'Mathura',
            'pickup_at' => $rideDate.'T10:00',
            'distance_km' => 150,
            'car_id' => $car->id,
        ]))
            ->assertOk()
            ->assertSee('Delhi Airport')
            ->assertSee('Select Car *')
            ->assertSee('Full Name *')
            ->assertSee('Phone Number *')
            ->assertSee('Email *');

        $res = $this->postJson(route('api.public.checkout.store'), [
            'payment_method' => 'cod',
            'total_amount' => 1,
            'billing' => $this->billingPayload(),
            'trip' => [
                'trip_type' => 'one_way',
                'pickup_location' => 'Delhi Airport',
                'drop_location' => 'Mathura',
                'ride_date' => $rideDate,
                'ride_time' => '10:00',
                'distance_km' => 150,
                'car_id' => $car->id,
                'disability_status' => 'Yes',
                'disability_note' => 'Wheelchair assistance',
            ],
        ])->assertCreated()
            ->assertJsonPath('data.status', 'on-hold')
            ->assertJsonPath('data.total_amount', 3000);

        $this->assertDatabaseHas('bookings', [
            'name' => 'Rahul Sharma',
            'phone' => '+91 98765 43210',
            'email' => 'rahul@example.com',
            'car_id' => $car->id,
            'fare' => 3000.00,
            'disability_note' => 'Wheelchair assistance',
        ]);

        $this->assertDatabaseHas('orders', [
            'order_number' => $res->json('data.order_number'),
            'total_amount' => 3000.00,
        ]);
    }
}

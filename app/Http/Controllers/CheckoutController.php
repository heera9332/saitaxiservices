<?php

namespace App\Http\Controllers;

use App\Enums\OrderPaymentStatus;
use App\Enums\PaymentMethod;
use App\Enums\TripType;
use App\Models\Booking;
use App\Models\Car;
use App\Models\Order;
use App\Support\GlobalSettings;
use App\Support\PaymentSettings;
use App\Support\ThemeSettings;
use Illuminate\Contracts\View\View;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;

class CheckoutController extends Controller
{
    public function show(Request $request): View
    {
        $bookingNo = trim($request->string('booking')->toString());
        $booking = $bookingNo !== ''
            ? Booking::query()->with('car')->where('booking_no', strtoupper($bookingNo))->first()
            : null;

        $existingPaidOrder = $booking
            ? Order::query()
                ->where('booking_id', $booking->id)
                ->where('payment_status', OrderPaymentStatus::Paid)
                ->latest()
                ->first()
            : null;

        $trip = $booking ? null : $this->tripFromRequest($request);
        $cars = $trip ? Car::query()->active()->orderBy('sort_order')->get() : collect();
        $gateways = PaymentSettings::enabledGateways();

        return view('website.checkout', [
            ...$this->layout(),
            'booking' => $booking,
            'bookingNo' => $bookingNo,
            'trip' => $trip,
            'cars' => $cars,
            'existingPaidOrder' => $existingPaidOrder,
            'gateways' => $gateways,
            'currency' => PaymentSettings::get()['currency'],
        ]);
    }

    /**
     * @return array<string, mixed>|null
     */
    private function tripFromRequest(Request $request): ?array
    {
        $pickup = trim($request->string('pickup_location')->toString());
        $drop = trim($request->string('drop_location')->toString());
        $pickupAt = trim($request->string('pickup_at')->toString());

        if ($pickup === '' || $drop === '' || $pickupAt === '') {
            return null;
        }

        $tripType = TripType::tryFrom($request->string('trip_type', 'round_trip')->toString()) ?? TripType::RoundTrip;
        [$rideDate, $rideTime] = array_pad(explode('T', $pickupAt, 2), 2, '');

        $returnAt = trim($request->string('return_at')->toString());
        [$returnDate, $returnTime] = $returnAt !== ''
            ? array_pad(explode('T', $returnAt, 2), 2, '')
            : ['', ''];

        return [
            'trip_type' => $tripType->value,
            'pickup_location' => $pickup,
            'drop_location' => $drop,
            'pickup_at' => $pickupAt,
            'ride_date' => $rideDate,
            'ride_time' => substr($rideTime, 0, 5),
            'return_at' => $tripType === TripType::RoundTrip ? $returnAt : '',
            'return_date' => $tripType === TripType::RoundTrip ? $returnDate : '',
            'return_time' => $tripType === TripType::RoundTrip ? substr($returnTime, 0, 5) : '',
            'duration_hours' => $tripType === TripType::Local ? max(1.0, (float) $request->input('duration_hours', 4)) : null,
            'distance_km' => $tripType !== TripType::Local && $request->filled('distance_km') ? (float) $request->input('distance_km') : null,
            'car_id' => $request->integer('car_id') ?: null,
        ];
    }

    public function received(Request $request, string $orderNumber): View
    {
        $key = $request->string('key')->toString();
        $order = Order::query()
            ->with(['booking.car', 'billingAddress', 'items.meta', 'meta', 'notes'])
            ->where('order_number', strtoupper($orderNumber))
            ->firstOrFail();

        if ($key === '' || ! hash_equals($order->order_key, $key)) {
            abort(404);
        }

        $razorpay = null;
        if (
            $order->payment_method === PaymentMethod::Razorpay
            && $order->payment_status !== OrderPaymentStatus::Paid
            && PaymentSettings::isMethodEnabled('razorpay')
        ) {
            $razorpayOrderId = $order->getMeta('_razorpay_order_id');
            if ($razorpayOrderId) {
                $razorpay = [
                    'key_id' => PaymentSettings::get()['razorpay']['key_id'],
                    'order_id' => $razorpayOrderId,
                    'amount' => (int) round(((float) $order->total_amount) * 100),
                    'currency' => $order->currency,
                ];
            }
        }

        return view('website.order-received', [
            ...$this->layout(),
            'order' => $order,
            'razorpay' => $razorpay,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function layout(): array
    {
        try {
            $settings = GlobalSettings::get();
        } catch (QueryException) {
            $settings = ['pages' => collect(), 'home_page_id' => null, 'blog_page_id' => null];
        }

        $blog = $settings['pages']->firstWhere('id', $settings['blog_page_id']);
        $bookingUrl = route('home');

        return [
            'pages' => $settings['pages'],
            'homePageId' => $settings['home_page_id'],
            'bookingUrl' => $bookingUrl,
            'blogUrl' => $blog ? route('content.show', $blog->slug) : $bookingUrl.'#guides',
            'websiteThemeCss' => ThemeSettings::toCss('website'),
            'websiteTheme' => ThemeSettings::get('website'),
        ];
    }
}

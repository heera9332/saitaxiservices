<?php

namespace App\Http\Controllers;

use App\Enums\OrderPaymentStatus;
use App\Enums\PaymentMethod;
use App\Models\Booking;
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

        $gateways = PaymentSettings::enabledGateways();

        return view('website.checkout', [
            ...$this->layout(),
            'booking' => $booking,
            'bookingNo' => $bookingNo,
            'existingPaidOrder' => $existingPaidOrder,
            'gateways' => $gateways,
            'currency' => PaymentSettings::get()['currency'],
        ]);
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

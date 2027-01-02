<?php

namespace App\Http\Controllers\Api;

use App\Enums\OrderPaymentStatus;
use App\Enums\PaymentMethod;
use App\Http\Controllers\Controller;
use App\Http\Requests\CheckoutRequest;
use App\Http\Resources\OrderResource;
use App\Models\Booking;
use App\Models\Car;
use App\Models\Order;
use App\Services\OrderService;
use App\Services\RazorpayService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Throwable;

class CheckoutController extends Controller
{
    public function __construct(
        private readonly OrderService $orders,
        private readonly RazorpayService $razorpay,
    ) {}

    /**
     * Place an order from a booking using COD or Razorpay.
     */
    public function store(CheckoutRequest $request): JsonResponse
    {
        $validated = $request->validated();

        if (! empty($validated['booking_no'])) {
            $booking = Booking::query()
                ->where('booking_no', strtoupper((string) $validated['booking_no']))
                ->first();

            if (! $booking) {
                return response()->json(['message' => 'Booking not found.'], Response::HTTP_NOT_FOUND);
            }

            $paidOrder = Order::query()
                ->where('booking_id', $booking->id)
                ->where('payment_status', OrderPaymentStatus::Paid)
                ->first();

            if ($paidOrder) {
                return response()->json([
                    'message' => 'This booking has already been paid.',
                    'redirect_url' => route('checkout.received', [
                        'orderNumber' => $paidOrder->order_number,
                        'key' => $paidOrder->order_key,
                    ]),
                ], Response::HTTP_CONFLICT);
            }

            $order = $this->orders->createFromBooking(
                $booking,
                $validated,
                $request->user(),
                $request->ip(),
                $request->userAgent(),
            );
        } else {
            $trip = $validated['trip'];
            $car = Car::query()->active()->findOrFail($trip['car_id']);
            $distanceKm = (float) ($trip['distance_km'] ?? 0);
            $durationHours = (float) ($trip['duration_hours'] ?? 0);
            $estimate = $car->estimateTrip($trip['trip_type'], $distanceKm, $durationHours);
            $billing = $validated['billing'];
            $fullName = trim($billing['first_name'].' '.($billing['last_name'] ?? ''));

            $order = DB::transaction(function () use ($trip, $car, $distanceKm, $durationHours, $estimate, $billing, $fullName, $validated, $request): Order {
                $booking = Booking::query()->create([
                    'name' => $fullName,
                    'phone' => $billing['phone'],
                    'email' => $billing['email'],
                    'pickup_location' => $trip['pickup_location'],
                    'drop_location' => $trip['drop_location'],
                    'ride_date' => $trip['ride_date'],
                    'ride_time' => $trip['ride_time'] ?? null,
                    'return_date' => $trip['return_date'] ?? null,
                    'return_time' => $trip['return_time'] ?? null,
                    'car_id' => $car->id,
                    'vehicle_type' => $car->car_name,
                    'trip_type' => $trip['trip_type'],
                    'note' => $trip['note'] ?? ($validated['customer_note'] ?? null),
                    'disability_status' => $trip['disability_status'] ?? 'No',
                    'disability_note' => $trip['disability_note'] ?? null,
                    'distance_km' => $distanceKm > 0 ? $distanceKm : null,
                    'duration_hours' => $durationHours > 0 ? $durationHours : null,
                    'total_distance' => $estimate['total_distance'] ?: null,
                    'fare' => $estimate['fare'],
                    'status' => 'pending',
                    'payment_method' => $validated['payment_method'],
                    'payment_status' => OrderPaymentStatus::Pending->value,
                ]);

                return $this->orders->createFromBooking(
                    $booking,
                    $validated,
                    $request->user(),
                    $request->ip(),
                    $request->userAgent(),
                );
            });
        }

        $redirectUrl = route('checkout.received', [
            'orderNumber' => $order->order_number,
            'key' => $order->order_key,
        ]);

        if ($order->payment_method === PaymentMethod::Razorpay) {
            try {
                $gatewayOrder = $this->razorpay->createOrder($order);
            } catch (Throwable $exception) {
                $this->orders->markFailed($order, 'Unable to initialize Razorpay payment.');

                return response()->json([
                    'message' => 'Unable to start Razorpay checkout right now. Please try again or choose Cash on Delivery.',
                ], Response::HTTP_BAD_GATEWAY);
            }

            $order->setMeta('_razorpay_order_id', $gatewayOrder['id']);
            $order->addNote("Razorpay order created ({$gatewayOrder['id']}).");
            $order->load('meta', 'notes');

            return (new OrderResource($order))
                ->additional([
                    'redirect_url' => $redirectUrl,
                    'razorpay' => [
                        'key_id' => $this->razorpay->publicKeyId(),
                        'order_id' => $gatewayOrder['id'],
                        'amount' => $gatewayOrder['amount'],
                        'currency' => $gatewayOrder['currency'],
                        'name' => config('app.name', 'Sai Taxi Services'),
                        'description' => 'Order '.$order->order_number,
                        'prefill' => [
                            'name' => $order->billingAddress?->fullName() ?? '',
                            'email' => $order->billing_email ?? '',
                            'contact' => $order->billingAddress?->phone ?? '',
                        ],
                    ],
                ])
                ->response()
                ->setStatusCode(Response::HTTP_CREATED);
        }

        return (new OrderResource($order))
            ->additional(['redirect_url' => $redirectUrl])
            ->response()
            ->setStatusCode(Response::HTTP_CREATED);
    }

    /**
     * Verify a Razorpay checkout signature and mark the order paid.
     */
    public function verifyRazorpay(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'order_number' => ['required', 'string', 'max:40'],
            'order_key' => ['required', 'string', 'max:64'],
            'razorpay_order_id' => ['required', 'string', 'max:100'],
            'razorpay_payment_id' => ['required', 'string', 'max:100'],
            'razorpay_signature' => ['required', 'string', 'max:255'],
        ]);

        $order = Order::query()
            ->with(['meta', 'booking'])
            ->where('order_number', strtoupper($validated['order_number']))
            ->first();

        if (! $order || ! hash_equals($order->order_key, $validated['order_key'])) {
            return response()->json(['message' => 'Order not found.'], Response::HTTP_NOT_FOUND);
        }

        $expectedOrderId = $order->getMeta('_razorpay_order_id');
        if (! $expectedOrderId || ! hash_equals($expectedOrderId, $validated['razorpay_order_id'])) {
            return response()->json(['message' => 'Razorpay order ID mismatch.'], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        if (! $this->razorpay->verifyPaymentSignature(
            $validated['razorpay_order_id'],
            $validated['razorpay_payment_id'],
            $validated['razorpay_signature'],
        )) {
            $this->orders->markFailed($order, 'Razorpay signature verification failed.', [
                '_razorpay_payment_id' => $validated['razorpay_payment_id'],
            ]);

            return response()->json(['message' => 'Invalid payment signature.'], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $order = $this->orders->markPaid(
            $order,
            $validated['razorpay_payment_id'],
            [
                '_razorpay_payment_id' => $validated['razorpay_payment_id'],
                '_razorpay_signature' => $validated['razorpay_signature'],
            ],
            "Razorpay payment verified (Payment ID: {$validated['razorpay_payment_id']}).",
        );

        return (new OrderResource($order))
            ->additional([
                'redirect_url' => route('checkout.received', [
                    'orderNumber' => $order->order_number,
                    'key' => $order->order_key,
                ]),
            ])
            ->response();
    }

    /**
     * Record a client-reported Razorpay payment failure for an unpaid order.
     */
    public function failRazorpay(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'order_number' => ['required', 'string', 'max:40'],
            'order_key' => ['required', 'string', 'max:64'],
            'reason' => ['nullable', 'string', 'max:500'],
        ]);

        $order = Order::query()
            ->where('order_number', strtoupper($validated['order_number']))
            ->first();

        if (! $order || ! hash_equals($order->order_key, $validated['order_key'])) {
            return response()->json(['message' => 'Order not found.'], Response::HTTP_NOT_FOUND);
        }

        $order = $this->orders->markFailed(
            $order,
            $validated['reason'] ?? 'Customer cancelled or payment failed.',
        );

        return (new OrderResource($order))
            ->additional([
                'redirect_url' => route('checkout.received', [
                    'orderNumber' => $order->order_number,
                    'key' => $order->order_key,
                ]),
            ])
            ->response();
    }

    /**
     * Handle Razorpay webhook events authenticated with X-Razorpay-Signature.
     */
    public function razorpayWebhook(Request $request): JsonResponse
    {
        $rawBody = $request->getContent();
        $signature = (string) $request->header('X-Razorpay-Signature', '');

        if (! $this->razorpay->verifyWebhookSignature($rawBody, $signature)) {
            return response()->json(['message' => 'Invalid webhook signature.'], Response::HTTP_FORBIDDEN);
        }

        $event = (string) $request->input('event', '');
        $entity = $request->input('payload.payment.entity', []);
        $razorpayOrderId = is_array($entity) ? (string) ($entity['order_id'] ?? '') : '';
        $razorpayPaymentId = is_array($entity) ? (string) ($entity['id'] ?? '') : '';

        if ($razorpayOrderId === '') {
            return response()->json(['received' => true]);
        }

        $order = Order::query()
            ->whereHas('meta', function ($query) use ($razorpayOrderId): void {
                $query->where('meta_key', '_razorpay_order_id')
                    ->where('meta_value', $razorpayOrderId);
            })
            ->first();

        if (! $order) {
            return response()->json(['received' => true]);
        }

        if ($event === 'payment.captured' && $razorpayPaymentId !== '') {
            $this->orders->markPaid(
                $order,
                $razorpayPaymentId,
                ['_razorpay_payment_id' => $razorpayPaymentId],
                "Razorpay webhook confirmed payment captured (Payment ID: {$razorpayPaymentId}).",
            );
        } elseif ($event === 'payment.failed') {
            $description = is_array($entity) ? (string) ($entity['error_description'] ?? 'Payment failed.') : 'Payment failed.';
            $this->orders->markFailed($order, $description, array_filter([
                '_razorpay_payment_id' => $razorpayPaymentId ?: null,
            ]));
        }

        return response()->json(['received' => true]);
    }
}

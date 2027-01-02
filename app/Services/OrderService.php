<?php

namespace App\Services;

use App\Enums\BookingStatus;
use App\Enums\OrderPaymentStatus;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Models\Booking;
use App\Models\Order;
use App\Models\User;
use App\Support\PaymentSettings;
use Illuminate\Support\Facades\DB;

class OrderService
{
    /**
     * Create a WooCommerce-style order from a server-verified booking record.
     *
     * @param  array<string, mixed>  $data
     */
    public function createFromBooking(
        Booking $booking,
        array $data,
        ?User $customer = null,
        ?string $ipAddress = null,
        ?string $userAgent = null,
    ): Order {
        $paymentMethod = PaymentMethod::from((string) $data['payment_method']);
        $paymentSettings = PaymentSettings::get();
        $methodTitle = $paymentMethod === PaymentMethod::Razorpay
            ? $paymentSettings['razorpay']['title']
            : $paymentSettings['cod']['title'];
        $initialStatus = $paymentMethod === PaymentMethod::Cod
            ? OrderStatus::OnHold
            : OrderStatus::Pending;

        $amount = round((float) $booking->fare, 2);

        return DB::transaction(function () use (
            $booking,
            $data,
            $paymentMethod,
            $paymentSettings,
            $methodTitle,
            $initialStatus,
            $amount,
            $customer,
            $ipAddress,
            $userAgent,
        ): Order {
            $order = Order::query()->create([
                'type' => 'shop_order',
                'status' => $initialStatus,
                'currency' => $paymentSettings['currency'],
                'subtotal_amount' => $amount,
                'discount_amount' => 0,
                'tax_amount' => 0,
                'shipping_amount' => 0,
                'total_amount' => $amount,
                'customer_id' => $customer?->id,
                'booking_id' => $booking->id,
                'billing_email' => $data['billing']['email'],
                'payment_method' => $paymentMethod,
                'payment_method_title' => $methodTitle,
                'payment_status' => OrderPaymentStatus::Pending,
                'customer_note' => $data['customer_note'] ?? null,
                'ip_address' => $ipAddress,
                'user_agent' => $userAgent ? mb_substr($userAgent, 0, 1000) : null,
                'created_via' => 'checkout',
            ]);

            $billing = $data['billing'];
            $order->addresses()->create([
                'address_type' => 'billing',
                'first_name' => $billing['first_name'],
                'last_name' => $billing['last_name'] ?? null,
                'company' => $billing['company'] ?? null,
                'address_1' => $billing['address_1'] ?? null,
                'address_2' => $billing['address_2'] ?? null,
                'city' => $billing['city'] ?? null,
                'state' => $billing['state'] ?? null,
                'postcode' => $billing['postcode'] ?? null,
                'country' => strtoupper((string) ($billing['country'] ?? 'IN')),
                'email' => $billing['email'],
                'phone' => $billing['phone'],
            ]);

            $itemName = trim(sprintf(
                '%s (%s → %s)',
                $booking->vehicle_type ?: 'Taxi Ride',
                $booking->pickup_location,
                $booking->drop_location,
            ));

            $item = $order->items()->create([
                'item_name' => $itemName,
                'item_type' => 'line_item',
                'reference_type' => 'booking',
                'reference_id' => $booking->id,
                'quantity' => 1,
                'subtotal' => $amount,
                'total' => $amount,
                'subtotal_tax' => 0,
                'total_tax' => 0,
            ]);

            $itemMeta = array_filter([
                '_booking_no' => $booking->booking_no,
                '_trip_type' => $booking->trip_type?->value,
                '_pickup_location' => $booking->pickup_location,
                '_drop_location' => $booking->drop_location,
                '_ride_date' => $booking->ride_date?->format('Y-m-d'),
                '_ride_time' => $booking->ride_time,
                '_return_date' => $booking->return_date?->format('Y-m-d'),
                '_return_time' => $booking->return_time,
                '_vehicle_type' => $booking->vehicle_type,
                '_distance_km' => $booking->distance_km !== null ? (string) $booking->distance_km : null,
                '_duration_hours' => $booking->duration_hours !== null ? (string) $booking->duration_hours : null,
            ], static fn (?string $value): bool => $value !== null && $value !== '');

            foreach ($itemMeta as $key => $value) {
                $item->meta()->create([
                    'meta_key' => $key,
                    'meta_value' => $value,
                ]);
            }

            $order->setMeta('_booking_no', $booking->booking_no);
            $order->setMeta('_payment_method', $paymentMethod->value);

            $order->addNote(
                $paymentMethod === PaymentMethod::Cod
                    ? 'Order placed with Cash on Delivery. Awaiting confirmation.'
                    : 'Order created. Awaiting Razorpay payment.',
                isCustomerNote: true,
            );

            $fullName = trim($billing['first_name'].' '.($billing['last_name'] ?? ''));

            $booking->update([
                'name' => $fullName ?: $booking->name,
                'phone' => $billing['phone'] ?: $booking->phone,
                'email' => $billing['email'] ?: $booking->email,
                'payment_method' => $paymentMethod,
                'payment_status' => OrderPaymentStatus::Pending->value,
            ]);

            return $order->load(['booking', 'billingAddress', 'items.meta', 'meta', 'notes']);
        });
    }

    /**
     * Mark an order paid idempotently and confirm its linked booking when still pending.
     *
     * @param  array<string, string>  $meta
     */
    public function markPaid(Order $order, string $transactionId, array $meta = [], ?string $note = null): Order
    {
        return DB::transaction(function () use ($order, $transactionId, $meta, $note): Order {
            $locked = Order::query()->lockForUpdate()->with('booking')->findOrFail($order->id);

            if ($locked->payment_status === OrderPaymentStatus::Paid && $locked->transaction_id === $transactionId) {
                return $locked->load(['billingAddress', 'items.meta', 'meta', 'notes']);
            }

            $locked->update([
                'status' => in_array($locked->status, [OrderStatus::Pending, OrderStatus::Failed, OrderStatus::OnHold], true)
                    ? OrderStatus::Processing
                    : $locked->status,
                'payment_status' => OrderPaymentStatus::Paid,
                'transaction_id' => $transactionId,
                'date_paid_at' => $locked->date_paid_at ?? now(),
            ]);

            foreach ($meta as $key => $value) {
                $locked->setMeta($key, $value);
            }

            $locked->addNote(
                $note ?? "Payment received via {$locked->payment_method_title} (Transaction ID: {$transactionId}).",
                isCustomerNote: true,
            );

            if ($locked->booking) {
                $locked->booking->update([
                    'payment_status' => OrderPaymentStatus::Paid->value,
                    'status' => $locked->booking->status === BookingStatus::Pending
                        ? BookingStatus::Confirmed
                        : $locked->booking->status,
                ]);
            }

            return $locked->fresh(['booking', 'billingAddress', 'items.meta', 'meta', 'notes']);
        });
    }

    /**
     * Record a failed payment attempt without overwriting already-paid orders.
     *
     * @param  array<string, string>  $meta
     */
    public function markFailed(Order $order, string $reason, array $meta = []): Order
    {
        return DB::transaction(function () use ($order, $reason, $meta): Order {
            $locked = Order::query()->lockForUpdate()->with('booking')->findOrFail($order->id);

            if ($locked->payment_status === OrderPaymentStatus::Paid) {
                return $locked->load(['billingAddress', 'items.meta', 'meta', 'notes']);
            }

            $locked->update([
                'status' => OrderStatus::Failed,
                'payment_status' => OrderPaymentStatus::Failed,
            ]);

            foreach ($meta as $key => $value) {
                $locked->setMeta($key, $value);
            }

            $locked->addNote("Payment failed: {$reason}", isCustomerNote: true);

            if ($locked->booking && $locked->booking->payment_status !== OrderPaymentStatus::Paid->value) {
                $locked->booking->update([
                    'payment_status' => OrderPaymentStatus::Failed->value,
                ]);
            }

            return $locked->fresh(['booking', 'billingAddress', 'items.meta', 'meta', 'notes']);
        });
    }

    /**
     * Update an order's status (and optionally payment status) from admin, logging an order note.
     */
    public function updateStatus(
        Order $order,
        OrderStatus $newStatus,
        ?User $author = null,
        ?OrderPaymentStatus $paymentStatus = null,
    ): Order {
        return DB::transaction(function () use ($order, $newStatus, $author, $paymentStatus): Order {
            $previousStatus = $order->status;
            $previousPayment = $order->payment_status;

            $attributes = ['status' => $newStatus];
            if ($paymentStatus !== null) {
                $attributes['payment_status'] = $paymentStatus;
            }

            if ($newStatus === OrderStatus::Completed && $order->date_completed_at === null) {
                $attributes['date_completed_at'] = now();
            }

            if ($paymentStatus === OrderPaymentStatus::Paid && $order->date_paid_at === null) {
                $attributes['date_paid_at'] = now();
            }

            $order->update($attributes);

            $changes = [];
            if ($previousStatus !== $newStatus) {
                $changes[] = sprintf(
                    'Order status changed from %s to %s.',
                    $previousStatus?->label() ?? 'Unknown',
                    $newStatus->label(),
                );
            }

            if ($paymentStatus !== null && $previousPayment !== $paymentStatus) {
                $changes[] = sprintf(
                    'Payment status changed from %s to %s.',
                    $previousPayment?->value ?? 'unknown',
                    $paymentStatus->value,
                );
            }

            if ($changes !== []) {
                $order->addNote(implode(' ', $changes), $author);
            }

            if ($order->booking && $paymentStatus !== null) {
                $bookingUpdates = ['payment_status' => $paymentStatus->value];
                if ($newStatus === OrderStatus::Completed) {
                    $bookingUpdates['status'] = BookingStatus::Completed;
                } elseif ($newStatus === OrderStatus::Cancelled) {
                    $bookingUpdates['status'] = BookingStatus::Cancelled;
                } elseif ($paymentStatus === OrderPaymentStatus::Paid && $order->booking->status === BookingStatus::Pending) {
                    $bookingUpdates['status'] = BookingStatus::Confirmed;
                }
                $order->booking->update($bookingUpdates);
            }

            return $order->fresh(['booking', 'billingAddress', 'shippingAddress', 'items.meta', 'meta', 'notes']);
        });
    }
}

<?php

namespace App\Services;

use App\Models\Order;
use App\Support\PaymentSettings;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class RazorpayService
{
    private const API_BASE = 'https://api.razorpay.com/v1';

    /**
     * Create a Razorpay order for the given local Order.
     *
     * @return array{id: string, amount: int, currency: string}
     *
     * @throws ConnectionException
     * @throws RequestException
     */
    public function createOrder(Order $order): array
    {
        $razorpay = PaymentSettings::get()['razorpay'];

        if ($razorpay['key_id'] === '' || $razorpay['key_secret'] === '') {
            throw new RuntimeException('Razorpay API credentials are not configured.');
        }

        $amountInSubunits = (int) round(((float) $order->total_amount) * 100);
        if ($amountInSubunits < 100) {
            throw new RuntimeException('Order amount must be at least 1.00 to initiate Razorpay payment.');
        }

        $response = Http::withBasicAuth($razorpay['key_id'], $razorpay['key_secret'])
            ->connectTimeout(5)
            ->timeout(15)
            ->acceptJson()
            ->post(self::API_BASE.'/orders', [
                'amount' => $amountInSubunits,
                'currency' => $order->currency ?: 'INR',
                'receipt' => $order->order_number,
                'notes' => [
                    'order_number' => $order->order_number,
                    'booking_no' => $order->booking?->booking_no ?? '',
                ],
            ])
            ->throw()
            ->json();

        return [
            'id' => (string) $response['id'],
            'amount' => (int) $response['amount'],
            'currency' => (string) $response['currency'],
        ];
    }

    public function verifyPaymentSignature(string $razorpayOrderId, string $razorpayPaymentId, string $signature): bool
    {
        $secret = PaymentSettings::get()['razorpay']['key_secret'];
        if ($secret === '' || $signature === '') {
            return false;
        }

        $expected = hash_hmac('sha256', $razorpayOrderId.'|'.$razorpayPaymentId, $secret);

        return hash_equals($expected, $signature);
    }

    public function verifyWebhookSignature(string $rawBody, string $signature): bool
    {
        $secret = PaymentSettings::get()['razorpay']['webhook_secret'];
        if ($secret === '' || $signature === '') {
            return false;
        }

        $expected = hash_hmac('sha256', $rawBody, $secret);

        return hash_equals($expected, $signature);
    }

    public function publicKeyId(): string
    {
        return PaymentSettings::get()['razorpay']['key_id'];
    }
}

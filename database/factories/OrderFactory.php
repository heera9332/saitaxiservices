<?php

namespace Database\Factories;

use App\Enums\OrderPaymentStatus;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Models\Order;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Order>
 */
class OrderFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $amount = fake()->numberBetween(500, 12000);

        return [
            'type' => 'shop_order',
            'status' => OrderStatus::Pending,
            'currency' => 'INR',
            'subtotal_amount' => $amount,
            'discount_amount' => 0,
            'tax_amount' => 0,
            'shipping_amount' => 0,
            'total_amount' => $amount,
            'billing_email' => fake()->safeEmail(),
            'payment_method' => PaymentMethod::Cod,
            'payment_method_title' => 'Cash on Delivery',
            'payment_status' => OrderPaymentStatus::Pending,
            'created_via' => 'checkout',
        ];
    }

    public function paid(): static
    {
        return $this->state(fn (): array => [
            'status' => OrderStatus::Processing,
            'payment_method' => PaymentMethod::Razorpay,
            'payment_method_title' => 'Razorpay',
            'payment_status' => OrderPaymentStatus::Paid,
            'transaction_id' => 'pay_'.fake()->bothify('????????######'),
            'date_paid_at' => now(),
        ]);
    }
}

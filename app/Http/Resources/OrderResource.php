<?php

namespace App\Http\Resources;

use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Order
 */
class OrderResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'order_number' => $this->order_number,
            'order_key' => $this->order_key,
            'type' => $this->type,
            'status' => $this->status?->value,
            'status_label' => $this->status?->label(),
            'currency' => $this->currency,
            'subtotal_amount' => (float) $this->subtotal_amount,
            'discount_amount' => (float) $this->discount_amount,
            'tax_amount' => (float) $this->tax_amount,
            'shipping_amount' => (float) $this->shipping_amount,
            'total_amount' => (float) $this->total_amount,
            'booking_id' => $this->booking_id,
            'booking' => $this->whenLoaded('booking', fn () => $this->booking ? [
                'id' => $this->booking->id,
                'booking_no' => $this->booking->booking_no,
                'status' => $this->booking->status?->value,
                'pickup_location' => $this->booking->pickup_location,
                'drop_location' => $this->booking->drop_location,
                'ride_date' => $this->booking->ride_date?->format('Y-m-d'),
                'ride_time' => $this->booking->ride_time,
                'trip_type' => $this->booking->trip_type?->value,
                'vehicle_type' => $this->booking->vehicle_type,
            ] : null),
            'billing_email' => $this->billing_email,
            'billing_address' => $this->whenLoaded('billingAddress', fn () => $this->billingAddress ? [
                'first_name' => $this->billingAddress->first_name,
                'last_name' => $this->billingAddress->last_name,
                'company' => $this->billingAddress->company,
                'address_1' => $this->billingAddress->address_1,
                'address_2' => $this->billingAddress->address_2,
                'city' => $this->billingAddress->city,
                'state' => $this->billingAddress->state,
                'postcode' => $this->billingAddress->postcode,
                'country' => $this->billingAddress->country,
                'email' => $this->billingAddress->email,
                'phone' => $this->billingAddress->phone,
            ] : null),
            'shipping_address' => $this->whenLoaded('shippingAddress', fn () => $this->shippingAddress ? [
                'first_name' => $this->shippingAddress->first_name,
                'last_name' => $this->shippingAddress->last_name,
                'company' => $this->shippingAddress->company,
                'address_1' => $this->shippingAddress->address_1,
                'address_2' => $this->shippingAddress->address_2,
                'city' => $this->shippingAddress->city,
                'state' => $this->shippingAddress->state,
                'postcode' => $this->shippingAddress->postcode,
                'country' => $this->shippingAddress->country,
                'email' => $this->shippingAddress->email,
                'phone' => $this->shippingAddress->phone,
            ] : null),
            'payment_method' => $this->payment_method?->value,
            'payment_method_title' => $this->payment_method_title,
            'payment_status' => $this->payment_status?->value,
            'transaction_id' => $this->transaction_id,
            'customer_note' => $this->customer_note,
            'created_via' => $this->created_via,
            'date_paid_at' => $this->date_paid_at?->toIso8601String(),
            'date_completed_at' => $this->date_completed_at?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
            'items' => OrderItemResource::collection($this->whenLoaded('items')),
            'meta' => $this->whenLoaded('meta', fn () => $this->meta->map(fn ($meta) => [
                'meta_key' => $meta->meta_key,
                'meta_value' => $meta->meta_value,
            ])->values()),
            'notes' => $this->whenLoaded('notes', fn () => $this->notes->map(fn ($note) => [
                'id' => $note->id,
                'author_name' => $note->author_name,
                'content' => $note->content,
                'is_customer_note' => $note->is_customer_note,
                'created_at' => $note->created_at?->toIso8601String(),
            ])->values()),
        ];
    }
}

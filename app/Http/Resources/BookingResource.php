<?php

namespace App\Http\Resources;

use App\Models\Booking;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Booking
 */
class BookingResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'booking_no' => $this->booking_no,
            'customer_id' => $this->customer_id,
            'name' => $this->name,
            'phone' => $this->phone,
            'email' => $this->email,
            'pickup_location' => $this->pickup_location,
            'drop_location' => $this->drop_location,
            'ride_date' => $this->ride_date?->format('Y-m-d'),
            'ride_time' => $this->ride_time,
            'return_date' => $this->return_date?->format('Y-m-d'),
            'return_time' => $this->return_time,
            'car_id' => $this->car_id,
            'car' => $this->whenLoaded('car', fn () => $this->car ? [
                'id' => $this->car->id,
                'car_name' => $this->car->car_name,
            ] : null),
            'vehicle_type' => $this->vehicle_type,
            'driver_id' => $this->driver_id,
            'driver_name' => $this->driver_name,
            'driver_phone' => $this->driver_phone,
            'trip_type' => $this->trip_type?->value,
            'note' => $this->note,
            'disability_status' => $this->disability_status,
            'disability_note' => $this->disability_note,
            'distance_km' => $this->distance_km !== null ? (float) $this->distance_km : null,
            'duration_hours' => $this->duration_hours !== null ? (float) $this->duration_hours : null,
            'total_distance' => $this->total_distance !== null ? (float) $this->total_distance : null,
            'fare' => (float) $this->fare,
            'status' => $this->status?->value,
            'payment_method' => $this->payment_method?->value,
            'payment_status' => $this->payment_status,
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}

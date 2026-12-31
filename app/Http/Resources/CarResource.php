<?php

namespace App\Http\Resources;

use App\Models\Car;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Car
 */
class CarResource extends JsonResource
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
            'car_name' => $this->car_name,
            'slug' => $this->slug,
            'car_image' => $this->car_image,
            'passengers' => $this->passengers,
            'bags' => $this->bags,
            'ac_type' => $this->ac_type,
            'fuel_type' => $this->fuel_type,
            'price_per_km' => $this->price_per_km !== null ? (float) $this->price_per_km : null,
            'price_per_km_one_way' => $this->price_per_km_one_way !== null ? (float) $this->price_per_km_one_way : null,
            'price_per_hour' => $this->price_per_hour !== null ? (float) $this->price_per_hour : null,
            'base_fare' => $this->base_fare !== null ? (float) $this->base_fare : null,
            'one_way_rate' => $this->oneWayRate(),
            'round_trip_rate' => $this->roundTripRate(),
            'hourly_rate' => $this->hourlyRate(),
            'car_model' => $this->car_model,
            'transmission_type' => $this->transmission_type,
            'description' => $this->description,
            'is_featured' => $this->is_featured,
            'status' => $this->status,
            'sort_order' => $this->sort_order,
            'bookings_count' => $this->whenCounted('bookings'),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}

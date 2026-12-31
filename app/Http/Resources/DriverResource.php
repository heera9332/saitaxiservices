<?php

namespace App\Http\Resources;

use App\Models\Driver;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Driver
 */
class DriverResource extends JsonResource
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
            'name' => $this->name,
            'phone' => $this->phone,
            'email' => $this->email,
            'license_number' => $this->license_number,
            'vehicle_type_id' => $this->vehicle_type_id,
            'vehicle_type' => $this->whenLoaded('vehicleType', fn () => $this->vehicleType ? [
                'id' => $this->vehicleType->id,
                'name' => $this->vehicleType->name,
            ] : null),
            'vehicle_number' => $this->vehicle_number,
            'vehicle_model' => $this->vehicle_model,
            'status' => $this->status?->value,
            'rating' => (float) $this->rating,
            'total_trips' => $this->total_trips,
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}

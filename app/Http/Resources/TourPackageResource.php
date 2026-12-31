<?php

namespace App\Http\Resources;

use App\Models\TourPackage;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin TourPackage
 */
class TourPackageResource extends JsonResource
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
            'title' => $this->title,
            'duration' => $this->duration,
            'location' => $this->location,
            'banner_image' => $this->banner_image,
            'featured_image' => $this->featured_image,
            'itineraries' => $this->whenLoaded('itineraries', fn () => $this->itineraries->map(fn ($item): array => [
                'id' => $item->id,
                'day_number' => $item->day_number,
                'title' => $item->title,
                'description' => $item->description,
            ])->values()),
            'inclusions' => $this->whenLoaded('inclusions', fn () => $this->inclusions->pluck('item')->values()),
            'exclusions' => $this->whenLoaded('exclusions', fn () => $this->exclusions->pluck('item')->values()),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}

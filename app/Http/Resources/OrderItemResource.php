<?php

namespace App\Http\Resources;

use App\Models\OrderItem;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin OrderItem
 */
class OrderItemResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'item_name' => $this->item_name,
            'item_type' => $this->item_type,
            'reference_type' => $this->reference_type,
            'reference_id' => $this->reference_id,
            'quantity' => $this->quantity,
            'subtotal' => (float) $this->subtotal,
            'total' => (float) $this->total,
            'subtotal_tax' => (float) $this->subtotal_tax,
            'total_tax' => (float) $this->total_tax,
            'meta' => $this->whenLoaded('meta', fn () => $this->meta->map(fn ($meta) => [
                'meta_key' => $meta->meta_key,
                'meta_value' => $meta->meta_value,
            ])->values()),
        ];
    }
}

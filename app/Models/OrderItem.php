<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'order_id',
    'item_name',
    'item_type',
    'reference_type',
    'reference_id',
    'quantity',
    'subtotal',
    'total',
    'subtotal_tax',
    'total_tax',
])]
class OrderItem extends Model
{
    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'subtotal' => 'decimal:2',
            'total' => 'decimal:2',
            'subtotal_tax' => 'decimal:2',
            'total_tax' => 'decimal:2',
        ];
    }

    /** @return BelongsTo<Order, $this> */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /** @return HasMany<OrderItemMeta, $this> */
    public function meta(): HasMany
    {
        return $this->hasMany(OrderItemMeta::class);
    }
}

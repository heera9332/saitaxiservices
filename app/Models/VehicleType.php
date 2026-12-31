<?php

namespace App\Models;

use Database\Factories\VehicleTypeFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'name',
    'slug',
    'capacity',
    'luggage_capacity',
    'base_fare',
    'per_km_rate',
    'description',
    'features',
    'is_active',
    'sort_order',
])]
class VehicleType extends Model
{
    /** @use HasFactory<VehicleTypeFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'capacity' => 'integer',
            'luggage_capacity' => 'integer',
            'base_fare' => 'decimal:2',
            'per_km_rate' => 'decimal:2',
            'features' => 'array',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    /**
     * Drivers operating this vehicle type.
     *
     * @return HasMany<Driver, $this>
     */
    public function drivers(): HasMany
    {
        return $this->hasMany(Driver::class);
    }

    /**
     * Bookings requesting this vehicle type.
     *
     * @return HasMany<Booking, $this>
     */
    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    /**
     * Calculate estimated fare for a distance in kilometers.
     */
    public function estimateFare(float $distanceKm): float
    {
        return round((float) $this->base_fare + (max($distanceKm, 0) * (float) $this->per_km_rate), 2);
    }
}

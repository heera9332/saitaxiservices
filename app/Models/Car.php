<?php

namespace App\Models;

use Database\Factories\CarFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'car_name',
    'slug',
    'car_image',
    'passengers',
    'bags',
    'ac_type',
    'fuel_type',
    'price_per_km',
    'price_per_km_one_way',
    'price_per_hour',
    'base_fare',
    'car_model',
    'transmission_type',
    'description',
    'is_featured',
    'status',
    'sort_order',
])]
class Car extends Model
{
    /** @use HasFactory<CarFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'passengers' => 'integer',
            'bags' => 'integer',
            'price_per_km' => 'decimal:2',
            'price_per_km_one_way' => 'decimal:2',
            'price_per_hour' => 'decimal:2',
            'base_fare' => 'decimal:2',
            'is_featured' => 'boolean',
            'status' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    /**
     * Bookings linked to this car.
     *
     * @return HasMany<Booking, $this>
     */
    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    /**
     * Scope query to active cars.
     *
     * @param  Builder<Car>  $query
     * @return Builder<Car>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', true);
    }

    /**
     * Effective round-trip rate per KM.
     */
    public function roundTripRate(): float
    {
        return ($this->price_per_km !== null && (float) $this->price_per_km > 0)
            ? (float) $this->price_per_km
            : 10.0;
    }

    /**
     * Effective one-way rate per KM (falls back to round-trip rate + 6, or 16).
     */
    public function oneWayRate(): float
    {
        if ($this->price_per_km_one_way !== null && (float) $this->price_per_km_one_way > 0) {
            return (float) $this->price_per_km_one_way;
        }

        return ($this->price_per_km !== null && (float) $this->price_per_km > 0)
            ? (float) $this->price_per_km + 6.0
            : 16.0;
    }

    /**
     * Effective hourly rate for local trips.
     */
    public function hourlyRate(): float
    {
        return ($this->price_per_hour !== null && (float) $this->price_per_hour > 0)
            ? (float) $this->price_per_hour
            : 250.0;
    }

    /**
     * Estimate fare and total billable distance based on trip type (mirrors bosstaxitravels).
     *
     * @return array{total_distance: float, fare: float}
     */
    public function estimateTrip(string $tripType, float $distanceKm = 0, float $durationHours = 0): array
    {
        $minFare = ($this->base_fare !== null && (float) $this->base_fare > 0)
            ? (float) $this->base_fare
            : 300.0;

        $distance = max($distanceKm, 0);
        $hours = max($durationHours, 0);

        if ($tripType === 'round_trip') {
            $totalDistance = $distance * 2;
            $fare = max($minFare, round($totalDistance * $this->roundTripRate()));
        } elseif ($tripType === 'local') {
            $totalDistance = $distance;
            $fare = max($minFare, round(($hours > 0 ? $hours : 1) * $this->hourlyRate()));
        } else {
            $totalDistance = $distance;
            $fare = max($minFare, round($totalDistance * $this->oneWayRate()));
        }

        return [
            'total_distance' => round($totalDistance, 2),
            'fare' => round($fare, 2),
        ];
    }
}

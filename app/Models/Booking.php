<?php

namespace App\Models;

use App\Enums\BookingStatus;
use App\Enums\TripType;
use Database\Factories\BookingFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

#[Fillable([
    'booking_code',
    'customer_name',
    'customer_phone',
    'customer_email',
    'pickup_location',
    'dropoff_location',
    'pickup_at',
    'trip_type',
    'vehicle_type_id',
    'driver_id',
    'passengers',
    'distance_km',
    'estimated_fare',
    'status',
    'notes',
])]
class Booking extends Model
{
    /** @use HasFactory<BookingFactory> */
    use HasFactory;

    /**
     * Boot model events.
     */
    protected static function booted(): void
    {
        static::creating(function (Booking $booking): void {
            if (empty($booking->booking_code)) {
                $booking->booking_code = self::generateBookingCode();
            }
        });
    }

    /**
     * Generate a unique human-readable booking reference.
     */
    public static function generateBookingCode(): string
    {
        do {
            $code = 'SAI-'.Str::upper(Str::random(6));
        } while (self::query()->where('booking_code', $code)->exists());

        return $code;
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'pickup_at' => 'datetime',
            'trip_type' => TripType::class,
            'status' => BookingStatus::class,
            'passengers' => 'integer',
            'distance_km' => 'decimal:2',
            'estimated_fare' => 'decimal:2',
        ];
    }

    /**
     * Requested vehicle type.
     *
     * @return BelongsTo<VehicleType, $this>
     */
    public function vehicleType(): BelongsTo
    {
        return $this->belongsTo(VehicleType::class);
    }

    /**
     * Assigned driver.
     *
     * @return BelongsTo<Driver, $this>
     */
    public function driver(): BelongsTo
    {
        return $this->belongsTo(Driver::class);
    }
}

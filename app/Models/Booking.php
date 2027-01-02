<?php

namespace App\Models;

use App\Enums\BookingStatus;
use App\Enums\PaymentMethod;
use App\Enums\TripType;
use Database\Factories\BookingFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

#[Fillable([
    'booking_no',
    'customer_id',
    'name',
    'phone',
    'email',
    'pickup_location',
    'drop_location',
    'ride_date',
    'ride_time',
    'return_date',
    'return_time',
    'car_id',
    'vehicle_type',
    'driver_id',
    'driver_name',
    'driver_phone',
    'trip_type',
    'note',
    'disability_status',
    'disability_note',
    'distance_km',
    'duration_hours',
    'total_distance',
    'fare',
    'status',
    'payment_method',
    'payment_status',
])]
class Booking extends Model
{
    /** @use HasFactory<BookingFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'ride_date' => 'date:Y-m-d',
            'return_date' => 'date:Y-m-d',
            'distance_km' => 'decimal:2',
            'duration_hours' => 'decimal:1',
            'total_distance' => 'decimal:2',
            'fare' => 'decimal:2',
            'trip_type' => TripType::class,
            'status' => BookingStatus::class,
            'payment_method' => PaymentMethod::class,
        ];
    }

    /**
     * Generate a unique booking number when creating a booking.
     */
    protected static function booted(): void
    {
        static::creating(function (Booking $booking): void {
            if (empty($booking->booking_no)) {
                do {
                    $code = 'SAI-'.strtoupper(Str::random(6));
                } while (static::query()->where('booking_no', $code)->exists());

                $booking->booking_no = $code;
            }
        });
    }

    /**
     * Selected car record if linked.
     *
     * @return BelongsTo<Car, $this>
     */
    public function car(): BelongsTo
    {
        return $this->belongsTo(Car::class);
    }

    /**
     * Customer user linked to this booking.
     *
     * @return BelongsTo<User, $this>
     */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'customer_id');
    }

    /**
     * Assigned driver user for this booking.
     *
     * @return BelongsTo<User, $this>
     */
    public function driver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'driver_id');
    }

    /**
     * Orders associated with this booking.
     *
     * @return HasMany<Order, $this>
     */
    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }
}

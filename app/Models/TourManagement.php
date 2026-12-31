<?php

namespace App\Models;

use App\Enums\TourBookingStatus;
use Database\Factories\TourManagementFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'enquiry_date',
    'client_name',
    'contact_number',
    'client_city',
    'package_details',
    'trip_start_date',
    'trip_end_date',
    'pickup_location',
    'pickup_time',
    'drop_location',
    'drop_time',
    'no_of_adults',
    'car_type',
    'car_charges_per_day',
    'car_number',
    'driver_name',
    'driver_contact',
    'hotel_room_type',
    'hotel_charges',
    'guide_service',
    'guide_charges',
    'advance_payment_received',
    'total_balance_amount',
    'first_followup_date',
    'second_followup_date',
    'last_followup_date',
    'review',
    'total_amount',
    'booking_status',
    'remarks',
])]
class TourManagement extends Model
{
    /** @use HasFactory<TourManagementFactory> */
    use HasFactory;

    protected $table = 'tour_management';

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'enquiry_date' => 'date:Y-m-d',
            'trip_start_date' => 'date:Y-m-d',
            'trip_end_date' => 'date:Y-m-d',
            'first_followup_date' => 'date:Y-m-d',
            'second_followup_date' => 'date:Y-m-d',
            'last_followup_date' => 'date:Y-m-d',
            'no_of_adults' => 'integer',
            'car_charges_per_day' => 'decimal:2',
            'hotel_charges' => 'decimal:2',
            'guide_charges' => 'decimal:2',
            'total_amount' => 'decimal:2',
            'advance_payment_received' => 'decimal:2',
            'total_balance_amount' => 'decimal:2',
            'booking_status' => TourBookingStatus::class,
        ];
    }
}

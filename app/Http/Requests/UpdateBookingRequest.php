<?php

namespace App\Http\Requests;

use App\Enums\BookingStatus;
use App\Enums\PaymentMethod;
use App\Enums\TripType;
use App\Enums\UserRole;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateBookingRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'customer_id' => ['sometimes', 'nullable', 'integer', Rule::exists('users', 'id')->where('role', UserRole::Customer->value)],
            'name' => ['sometimes', 'nullable', 'string', 'max:120'],
            'phone' => ['sometimes', 'nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:150'],
            'pickup_location' => ['sometimes', 'string', 'max:255'],
            'drop_location' => ['sometimes', 'string', 'max:255'],
            'ride_date' => ['sometimes', 'nullable', 'date'],
            'ride_time' => ['sometimes', 'nullable', 'string', 'max:20'],
            'return_date' => ['sometimes', 'nullable', 'date'],
            'return_time' => ['sometimes', 'nullable', 'string', 'max:20'],
            'car_id' => ['sometimes', 'nullable', 'exists:cars,id'],
            'vehicle_type' => ['sometimes', 'nullable', 'string', 'max:120'],
            'driver_id' => ['sometimes', 'nullable', 'integer', Rule::exists('users', 'id')->where('role', UserRole::Driver->value)],
            'driver_name' => ['sometimes', 'nullable', 'string', 'max:120'],
            'driver_phone' => ['sometimes', 'nullable', 'string', 'max:30'],
            'trip_type' => ['sometimes', Rule::enum(TripType::class)],
            'distance_km' => ['sometimes', 'nullable', 'numeric', 'min:0', 'max:5000'],
            'duration_hours' => ['sometimes', 'nullable', 'numeric', 'min:0', 'max:240'],
            'total_distance' => ['sometimes', 'nullable', 'numeric', 'min:0', 'max:10000'],
            'fare' => ['sometimes', 'numeric', 'min:0'],
            'status' => ['sometimes', Rule::enum(BookingStatus::class)],
            'payment_method' => ['sometimes', 'nullable', Rule::enum(PaymentMethod::class)],
            'payment_status' => ['sometimes', 'nullable', Rule::in(['pending', 'paid', 'failed', 'refunded'])],
            'disability_status' => ['sometimes', 'nullable', Rule::in(['Yes', 'No'])],
            'disability_note' => ['sometimes', 'nullable', 'string', 'max:500'],
            'note' => ['sometimes', 'nullable', 'string', 'max:1000'],
        ];
    }
}
